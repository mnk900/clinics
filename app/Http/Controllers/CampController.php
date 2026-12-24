<?php

namespace App\Http\Controllers;

use App\Domain\CheckIn\QrTokenService;
use App\Domain\Governance\AuditLogger;
use App\Domain\Identity\PatientIdentityService;
use App\Domain\Notifications\NotificationDispatchService;
use App\Models\Camp;
use App\Models\CampRegistration;
use App\Models\Service;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

class CampController extends Controller
{
    public function __construct(
        private readonly PatientIdentityService $patientIdentity,
        private readonly QrTokenService $qrTokens,
        private readonly NotificationDispatchService $notifications,
    ) {}

    public function index()
    {
        $camps = Camp::publicVisible()
            ->withCount(['registrations' => fn ($q) => $q->where('status', '!=', 'cancelled')])
            ->orderBy('start_date', 'desc')
            ->get();

        return view('camps.index', compact('camps'));
    }

    public function show(string $slug)
    {
        $camp = Camp::publicVisible()
            ->withCount(['registrations' => fn ($q) => $q->where('status', '!=', 'cancelled')])
            ->where('slug', $slug)
            ->firstOrFail();

        $specialties = $camp->participatingSpecialties();
        $doctors = $camp->participatingDoctors();

        return view('camps.show', compact('camp', 'specialties', 'doctors'));
    }

    public function registerForm(string $slug)
    {
        $camp = Camp::publicVisible()
            ->withCount(['registrations' => fn ($q) => $q->where('status', '!=', 'cancelled')])
            ->where('slug', $slug)
            ->firstOrFail();

        $specialties = $camp->participatingSpecialties();
        $doctors = $camp->participatingDoctors();
        $specialtyIds = $specialties->pluck('id')->all();

        $services = Service::with('category')
            ->publicVisible()
            ->when(! empty($specialtyIds), fn ($q) => $q->whereIn('category_id', $specialtyIds))
            ->orderBy('title')
            ->get();

        return view('camps.register', compact('camp', 'specialties', 'doctors', 'services'));
    }

    public function registerStore(Request $request, string $slug)
    {
        if ($request->filled('website_hp')) {
            return back()->withErrors(['full_name' => 'Invalid submission.']);
        }

        $camp = Camp::publicVisible()->where('slug', $slug)->firstOrFail();

        $validated = $request->validate([
            'full_name' => 'required|string|max:150',
            'phone' => 'required|string|max:30',
            'email' => 'nullable|email|max:191',
            'visitor_age' => 'nullable|integer|min:1|max:120',
            'visitor_dob' => 'nullable|date|before:today',
            'gender' => 'nullable|in:male,female,other,prefer_not_to_say',
            'city' => 'nullable|string|max:100',
            'service_category_id' => 'nullable|exists:service_categories,id',
            'service_id' => 'nullable|exists:services,id',
            'preferred_time_slot' => 'nullable|string|max:30',
            'additional_info' => 'nullable|string|max:1500',
            'is_minor' => 'nullable|boolean',
            'guardian_name' => 'nullable|string|max:150',
            'guardian_relation' => 'nullable|string|max:60',
            'guardian_phone' => 'nullable|string|max:30',
            'guardian_consent_accepted' => 'nullable|boolean',
            'campaign_code' => 'nullable|string|max:64',
            'consent_accepted' => 'accepted',
            'marketing_consent' => 'nullable|boolean',
        ]);

        // Determine if visitor is a minor (explicit checkbox, age < 18, or DOB < 18 years ago)
        $isMinor = $request->boolean('is_minor')
            || (isset($validated['visitor_age']) && (int) $validated['visitor_age'] < 18)
            || (! empty($validated['visitor_dob']) && Carbon::parse($validated['visitor_dob'])->age < 18);

        if ($isMinor) {
            if (empty($validated['guardian_name']) || empty($validated['guardian_phone']) || ! $request->boolean('guardian_consent_accepted')) {
                return back()->withInput()->withErrors([
                    'guardian_name' => 'For visitors under 18, parent/guardian name, phone number, and guardian consent acknowledgement are required.',
                ]);
            }
        }

        $patient = $this->patientIdentity->resolveOrCreate([
            'full_name' => $validated['full_name'],
            'phone' => $validated['phone'],
            'email' => $validated['email'] ?? null,
            'gender' => $validated['gender'] ?? null,
            'date_of_birth' => $validated['visitor_dob'] ?? null,
            'city' => $validated['city'] ?? $camp->city,
            'patient_type' => 'camp',
        ]);

        // Atomic capacity & duplicate registration guard inside DB transaction with lockForUpdate
        $txResult = DB::transaction(function () use ($camp, $patient, $validated, $request, $isMinor) {
            $lockedCamp = Camp::where('id', $camp->id)->lockForUpdate()->firstOrFail();

            // Check duplicate first so already-registered visitor always retrieves their pass even if camp just hit capacity
            $existing = CampRegistration::where('camp_id', $lockedCamp->id)
                ->where('patient_id', $patient->id)
                ->where('status', '!=', 'cancelled')
                ->first();

            if ($existing) {
                return ['duplicate' => true, 'registration' => $existing, 'camp' => $lockedCamp];
            }

            if (! $lockedCamp->isRegistrationOpen()) {
                return ['closed' => true];
            }

            $consent = $this->patientIdentity->recordConsent($patient, 'camp_screening', '2026.1', Camp::class, $lockedCamp->id);

            if ($isMinor) {
                $this->patientIdentity->recordConsent($patient, 'minor_guardian_camp_consent', '2026.1', Camp::class, $lockedCamp->id);
            }
            if ($request->boolean('marketing_consent')) {
                $this->patientIdentity->recordConsent($patient, 'marketing_communications', '2026.1', Camp::class, $lockedCamp->id);
            }

            $categoryId = $validated['service_category_id'] ?? null;
            if (! $categoryId && ! empty($validated['service_id'])) {
                $categoryId = Service::where('id', $validated['service_id'])->value('category_id');
            }

            $source = $request->boolean('via_qr') ? 'qr_self' : 'web_pre_reg';

            $registration = CampRegistration::create([
                'registration_no' => 'CR-' . now()->format('Ym') . '-' . strtoupper(Str::random(5)),
                'camp_id' => $lockedCamp->id,
                'patient_id' => $patient->id,
                'patient_consent_id' => $consent->id,
                'service_category_id' => $categoryId,
                'service_id' => $validated['service_id'] ?? null,
                'preferred_time_slot' => $lockedCamp->slots_enabled ? ($validated['preferred_time_slot'] ?? null) : null,
                'visitor_age' => $validated['visitor_age'] ?? null,
                'visitor_dob' => $validated['visitor_dob'] ?? null,
                'is_minor' => $isMinor,
                'guardian_name' => $isMinor ? ($validated['guardian_name'] ?? null) : null,
                'guardian_relation' => $isMinor ? ($validated['guardian_relation'] ?? 'Parent / Guardian') : null,
                'guardian_phone' => $isMinor ? ($validated['guardian_phone'] ?? null) : null,
                'guardian_consent_accepted' => $isMinor,
                'additional_info_enc' => $validated['additional_info'] ?? null,
                'marketing_consent' => $request->boolean('marketing_consent'),
                'campaign_code' => $validated['campaign_code'] ?? $lockedCamp->campaign_tracking_code,
                'registration_source' => $source,
                'status' => 'registered',
                'follow_up_status' => 'none',
            ]);

            return ['duplicate' => false, 'registration' => $registration, 'camp' => $lockedCamp];
        });

        if (! empty($txResult['closed'])) {
            return back()->withInput()->withErrors(['camp' => 'Registration for this medical camp is currently closed or at full capacity.']);
        }

        /** @var CampRegistration $registration */
        $registration = $txResult['registration'];
        $lockedCamp = $txResult['camp'];

        $expiresAt = $lockedCamp->end_date->copy()->endOfDay()->addDay();
        $qr = $this->qrTokens->issue('camp_registration', $registration->id, $expiresAt);
        $passUrl = URL::temporarySignedRoute('camps.pass', $lockedCamp->end_date->copy()->endOfDay()->addDays(2), [
            'registration' => $registration->id,
            'qr' => $qr['payload'],
        ]);

        if (! empty($txResult['duplicate'])) {
            return redirect($passUrl)->with('info', 'You were already registered for this camp — here is your personal QR check-in pass.');
        }

        if ($patient->email) {
            $this->notifications->send('camp_registration_pass', $patient->email, [
                'patient_name' => $patient->full_name,
                'camp_title' => $lockedCamp->title,
                'registration_no' => $registration->registration_no,
                'pass_url' => $passUrl,
                'fallback_body' => "Camp registration received ({$registration->registration_no}) for {$lockedCamp->title}. Please note: this pass confirms camp attendance registration only, not a confirmed clinic appointment. Pass: {$passUrl}",
            ], $patient, $registration);
        }

        AuditLogger::record('camp_registered', $registration, null, [
            'camp_id' => $lockedCamp->id,
            'patient_mrn' => $patient->mrn,
            'is_minor' => $isMinor,
            'source' => $registration->registration_source,
        ]);

        return redirect($passUrl)
            ->with('mc_analytics_event', [
                'name' => 'camp_registration',
                'params' => [
                    'camp_city' => $lockedCamp->city,
                    'camp_type' => $lockedCamp->camp_type,
                ],
            ])
            ->with('success', 'Camp attendance registration recorded! Present this QR pass at the camp desk for check-in. Please note this pass represents camp attendance, not a confirmed clinic appointment.');
    }

    public function showPass(Request $request, CampRegistration $registration)
    {
        $registration->load(['camp', 'patient', 'serviceCategory', 'service']);
        $qrPayload = (string) $request->query('qr', '');

        return view('camps.pass', compact('registration', 'qrPayload'));
    }
}
