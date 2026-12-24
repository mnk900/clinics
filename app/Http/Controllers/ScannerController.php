<?php

namespace App\Http\Controllers;

use App\Domain\CheckIn\QrTokenService;
use App\Domain\Governance\AuditLogger;
use App\Domain\Identity\PatientIdentityService;
use App\Models\Camp;
use App\Models\CampRegistration;
use App\Models\CampStaffAssignment;
use App\Models\ServiceCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

class ScannerController extends Controller
{
    public function __construct(
        private readonly QrTokenService $qrTokens,
        private readonly PatientIdentityService $patientIdentity,
    ) {}

    public function index(Request $request)
    {
        $user = $request->user();
        $isPrivileged = $user->hasAnyRole(['Super Administrator', 'Super Admin', 'Camp Manager']);

        $camps = Camp::whereIn('status', ['published', 'registration_open', 'active'])
            ->when(! $isPrivileged, function ($q) use ($user) {
                $assignedIds = CampStaffAssignment::where('user_id', $user->id)->pluck('camp_id');
                $q->whereIn('id', $assignedIds);
            })
            ->orderBy('start_date')
            ->get();

        $specialties = ServiceCategory::where('is_active', true)->orderBy('display_order')->get();

        return view('scanner.index', compact('camps', 'specialties'));
    }

    /**
     * Step 1 of 2-step check-in: inspect token & return visitor info WITHOUT checking in yet.
     */
    public function inspect(Request $request)
    {
        $validated = $request->validate([
            'qr_payload' => 'required|string|max:255',
            'expected_camp_id' => 'nullable|integer|exists:camps,id',
        ]);

        $result = $this->qrTokens->inspectToken(
            $validated['qr_payload'],
            $request->user(),
            isset($validated['expected_camp_id']) ? (int) $validated['expected_camp_id'] : null
        );

        return response()->json([
            'success' => in_array($result['status'], ['ready', 'duplicate'], true),
            'scan_result' => $result['status'],
            'message' => $result['message'],
            'data' => $result['data'] ?? null,
        ], $result['http_code']);
    }

    /**
     * Direct verify + atomic check-in (also used by 1-click verify and API callers).
     */
    public function verify(Request $request)
    {
        $validated = $request->validate([
            'qr_payload' => 'required|string|max:255',
            'expected_camp_id' => 'nullable|integer|exists:camps,id',
            'device_fingerprint' => 'nullable|string|max:128',
            'idempotency_key' => 'nullable|string|max:80',
        ]);

        $result = $this->qrTokens->verifyAndCheckIn(
            $validated['qr_payload'],
            $request->user(),
            $validated['device_fingerprint'] ?? null,
            isset($validated['expected_camp_id']) ? (int) $validated['expected_camp_id'] : null,
            $validated['idempotency_key'] ?? null
        );

        return response()->json([
            'success' => in_array($result['status'], ['success', 'duplicate', 'already_synced'], true),
            'scan_result' => $result['status'],
            'message' => $result['message'],
            'data' => $result['data'] ?? null,
        ], $result['http_code']);
    }

    /**
     * Step 2 confirm check-in by CampRegistration ID (for scanned preview or manual search).
     */
    public function confirmCheckIn(Request $request, CampRegistration $registration)
    {
        $validated = $request->validate([
            'expected_camp_id' => 'nullable|integer|exists:camps,id',
            'idempotency_key' => 'nullable|string|max:80',
        ]);

        $result = $this->qrTokens->confirmRegistrationCheckIn(
            $registration,
            $request->user(),
            null,
            isset($validated['expected_camp_id']) ? (int) $validated['expected_camp_id'] : null,
            $validated['idempotency_key'] ?? null,
            $registration->qrToken
        );

        if ($result['status'] === 'success') {
            $registration->loadMissing(['patient', 'camp']);
            $recipient = $registration->patient?->phone_e164 ?: $registration->patient?->email;
            if ($recipient) {
                app(\App\Domain\Notifications\NotificationDispatchService::class)->send(
                    'camp_checkin_ack',
                    $recipient,
                    [
                        'patient_name' => $registration->patient?->full_name ?? 'Visitor',
                        'registration_no' => $registration->registration_no,
                        'camp_title' => $registration->camp?->title ?? 'Maxcare Camp',
                    ],
                    $registration->patient,
                    $registration
                );
            }
        }

        return response()->json([
            'success' => in_array($result['status'], ['success', 'duplicate', 'already_synced'], true),
            'scan_result' => $result['status'],
            'message' => $result['message'],
            'data' => $result['data'] ?? null,
        ], $result['http_code']);
    }

    /**
     * Manual fallback search by Registration Number or Mobile Number (scoped to authorized camps).
     */
    public function manualSearch(Request $request)
    {
        $q = trim((string) $request->input('q', ''));
        $campId = $request->integer('camp_id') ?: null;

        if (strlen($q) < 3) {
            return response()->json(['results' => []]);
        }

        $user = $request->user();
        $isPrivileged = $user->hasAnyRole(['Super Administrator', 'Super Admin', 'Camp Manager']);
        $assignedIds = $isPrivileged ? null : CampStaffAssignment::where('user_id', $user->id)->pluck('camp_id')->all();

        $digits = preg_replace('/\D+/', '', $q);

        $rows = CampRegistration::with(['camp', 'patient', 'serviceCategory'])
            ->when($campId, fn ($b) => $b->where('camp_id', $campId))
            ->when($assignedIds !== null, fn ($b) => $b->whereIn('camp_id', $assignedIds ?: [-1]))
            ->where(function ($sub) use ($q, $digits) {
                $sub->where('registration_no', 'like', "%{$q}%")
                    ->orWhereHas('patient', function ($p) use ($q, $digits) {
                        $p->where('full_name', 'like', "%{$q}%")
                            ->orWhere('phone_e164', 'like', "%{$q}%");
                        if (strlen($digits) >= 4) {
                            $p->orWhere('phone_e164', 'like', "%{$digits}%");
                        }
                    });
            })
            ->latest()
            ->take(10)
            ->get();

        return response()->json([
            'results' => $rows->map(fn ($r) => [
                'registration_id' => $r->id,
                'registration_no' => $r->registration_no,
                'visitor_name' => $r->patient?->full_name,
                'phone' => $r->patient?->phone_e164,
                'mrn' => $r->patient?->mrn,
                'camp_title' => $r->camp?->title,
                'specialty' => $r->serviceCategory?->title,
                'status' => $r->status,
                'queue_number' => $r->queue_number,
                'checked_in_at' => $r->checked_in_at?->format('M d, h:i A'),
            ])->values(),
        ]);
    }

    /**
     * Module I: Idempotent batch synchronization for offline-queued check-ins.
     */
    public function syncOffline(Request $request)
    {
        $validated = $request->validate([
            'items' => 'required|array|min:1|max:50',
            'items.*.idempotency_key' => 'required|string|max:80',
            'items.*.qr_payload' => 'required|string|max:255',
            'items.*.expected_camp_id' => 'nullable|integer|exists:camps,id',
        ]);

        $results = [];
        foreach ($validated['items'] as $item) {
            $res = $this->qrTokens->verifyAndCheckIn(
                $item['qr_payload'],
                $request->user(),
                'offline-sync',
                isset($item['expected_camp_id']) ? (int) $item['expected_camp_id'] : null,
                $item['idempotency_key']
            );

            $results[] = [
                'idempotency_key' => $item['idempotency_key'],
                'scan_result' => $res['status'],
                'message' => $res['message'],
                'registration_no' => $res['data']['registration_no'] ?? null,
                'queue_number' => $res['data']['queue_number'] ?? null,
            ];
        }

        AuditLogger::record('offline_checkins_synced', null, null, ['count' => count($results)], $request->user()->id);

        return response()->json([
            'synced_count' => count($results),
            'results' => $results,
        ]);
    }

    /**
     * Module E: Walk-In Registration (generates same registration ref & QR pass + immediate check-in).
     */
    public function walkIn(Request $request)
    {
        $validated = $request->validate([
            'camp_id' => 'required|exists:camps,id',
            'full_name' => 'required|string|max:150',
            'phone' => 'required|string|max:30',
            'email' => 'nullable|email|max:191',
            'visitor_age' => 'nullable|integer|min:1|max:120',
            'gender' => 'nullable|in:male,female,other,prefer_not_to_say',
            'service_category_id' => 'nullable|exists:service_categories,id',
            'is_minor' => 'nullable|boolean',
            'guardian_name' => 'nullable|string|max:150',
            'guardian_phone' => 'nullable|string|max:30',
        ]);

        $user = $request->user();
        $camp = Camp::findOrFail($validated['camp_id']);

        if (! $user->hasAnyRole(['Super Administrator', 'Super Admin', 'Camp Manager'])) {
            $assigned = CampStaffAssignment::where('camp_id', $camp->id)->where('user_id', $user->id)->exists();
            if (! $assigned) {
                abort(403, 'You are not assigned to this camp.');
            }
        }

        $patient = $this->patientIdentity->resolveOrCreate([
            'full_name' => $validated['full_name'],
            'phone' => $validated['phone'],
            'email' => $validated['email'] ?? null,
            'gender' => $validated['gender'] ?? null,
            'city' => $camp->city,
            'patient_type' => 'camp',
        ], $user->id);

        $tx = DB::transaction(function () use ($camp, $patient, $validated, $request, $user) {
            $lockedCamp = Camp::where('id', $camp->id)->lockForUpdate()->firstOrFail();

            $existing = CampRegistration::where('camp_id', $lockedCamp->id)
                ->where('patient_id', $patient->id)
                ->where('status', '!=', 'cancelled')
                ->first();

            if ($existing) {
                return ['existing' => true, 'reg' => $existing];
            }

            if ($lockedCamp->max_capacity !== null && $lockedCamp->registrations()->where('status', '!=', 'cancelled')->count() >= $lockedCamp->max_capacity) {
                return ['full' => true];
            }

            $consent = $this->patientIdentity->recordConsent($patient, 'camp_screening', '2026.1', Camp::class, $lockedCamp->id);
            $nextQueue = ((int) CampRegistration::where('camp_id', $lockedCamp->id)->lockForUpdate()->max('queue_number')) + 1;
            $isMinor = $request->boolean('is_minor') || (isset($validated['visitor_age']) && (int) $validated['visitor_age'] < 18);

            $reg = CampRegistration::create([
                'registration_no' => 'CR-' . now()->format('Ym') . '-' . strtoupper(Str::random(5)),
                'camp_id' => $lockedCamp->id,
                'patient_id' => $patient->id,
                'patient_consent_id' => $consent->id,
                'service_category_id' => $validated['service_category_id'] ?? null,
                'visitor_age' => $validated['visitor_age'] ?? null,
                'is_minor' => $isMinor,
                'guardian_name' => $isMinor ? ($validated['guardian_name'] ?? null) : null,
                'guardian_phone' => $isMinor ? ($validated['guardian_phone'] ?? null) : null,
                'guardian_consent_accepted' => $isMinor && ! empty($validated['guardian_name']),
                'registration_source' => 'walk_in_staff',
                'status' => 'checked_in',
                'checked_in_at' => now(),
                'checked_in_by' => $user->id,
                'queue_number' => $nextQueue,
                'created_by' => $user->id,
            ]);

            return ['existing' => false, 'reg' => $reg];
        });

        if (! empty($tx['full'])) {
            return back()->withErrors(['camp_id' => 'Camp has reached its maximum configured registration capacity.']);
        }

        /** @var CampRegistration $reg */
        $reg = $tx['reg'];
        if (! empty($tx['existing'])) {
            return back()->with('success', "Visitor already registered ({$reg->registration_no}, Queue #{$reg->queue_number}).");
        }

        // Issue the exact same QR pass for walk-in visitors
        $qr = $this->qrTokens->issue('camp_registration', $reg->id, $camp->end_date->copy()->endOfDay()->addDay());
        $passUrl = URL::temporarySignedRoute('camps.pass', $camp->end_date->copy()->endOfDay()->addDays(2), [
            'registration' => $reg->id,
            'qr' => $qr['payload'],
        ]);

        AuditLogger::record('camp_walkin_registered', $reg, null, ['camp_id' => $camp->id, 'queue_number' => $reg->queue_number]);

        return back()
            ->with('success', "Walk-in visitor {$patient->full_name} checked in immediately (Queue #{$reg->queue_number}, {$reg->registration_no}).")
            ->with('walkin_pass_url', $passUrl);
    }
}
