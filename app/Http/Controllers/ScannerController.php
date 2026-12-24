<?php

namespace App\Http\Controllers;

use App\Domain\CheckIn\QrTokenService;
use App\Domain\Governance\AuditLogger;
use App\Domain\Identity\PatientIdentityService;
use App\Models\Camp;
use App\Models\CampRegistration;
use App\Models\CampStaffAssignment;
use Illuminate\Http\Request;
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

        $camps = Camp::whereIn('status', ['registration_open', 'active'])
            ->when(! $isPrivileged, function ($q) use ($user) {
                $assignedIds = CampStaffAssignment::where('user_id', $user->id)->pluck('camp_id');
                $q->whereIn('id', $assignedIds);
            })
            ->orderBy('start_date')
            ->get();

        return view('scanner.index', compact('camps'));
    }

    public function verify(Request $request)
    {
        $validated = $request->validate([
            'qr_payload' => 'required|string|max:255',
            'device_fingerprint' => 'nullable|string|max:128',
        ]);

        $result = $this->qrTokens->verifyAndCheckIn(
            $validated['qr_payload'],
            $request->user(),
            $validated['device_fingerprint'] ?? null
        );

        return response()->json([
            'success' => in_array($result['status'], ['success', 'duplicate'], true),
            'scan_result' => $result['status'],
            'message' => $result['message'],
            'data' => $result['data'] ?? null,
        ], $result['http_code']);
    }

    public function walkIn(Request $request)
    {
        $validated = $request->validate([
            'camp_id' => 'required|exists:camps,id',
            'full_name' => 'required|string|max:150',
            'phone' => 'required|string|max:30',
            'email' => 'nullable|email|max:191',
            'gender' => 'nullable|in:male,female,other,prefer_not_to_say',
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

        $existing = CampRegistration::where('camp_id', $camp->id)->where('patient_id', $patient->id)->first();
        if ($existing) {
            return back()->with('success', "Visitor already registered ({$existing->registration_no}, Queue #{$existing->queue_number}).");
        }

        $consent = $this->patientIdentity->recordConsent($patient, 'camp_screening', '2026.1', Camp::class, $camp->id);
        $nextQueue = ((int) CampRegistration::where('camp_id', $camp->id)->max('queue_number')) + 1;

        $reg = CampRegistration::create([
            'registration_no' => 'CR-' . now()->format('Ym') . '-' . strtoupper(Str::random(5)),
            'camp_id' => $camp->id,
            'patient_id' => $patient->id,
            'patient_consent_id' => $consent->id,
            'registration_source' => 'walk_in_staff',
            'status' => 'checked_in',
            'checked_in_at' => now(),
            'checked_in_by' => $user->id,
            'queue_number' => $nextQueue,
            'created_by' => $user->id,
        ]);

        AuditLogger::record('camp_walkin_registered', $reg, null, ['camp_id' => $camp->id, 'queue_number' => $nextQueue]);

        return back()->with('success', "Walk-in visitor {$patient->full_name} checked in immediately (Queue #{$nextQueue}, {$reg->registration_no}).");
    }
}
