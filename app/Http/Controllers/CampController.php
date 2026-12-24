<?php

namespace App\Http\Controllers;

use App\Domain\CheckIn\QrTokenService;
use App\Domain\Governance\AuditLogger;
use App\Domain\Identity\PatientIdentityService;
use App\Domain\Notifications\NotificationDispatchService;
use App\Models\Camp;
use App\Models\CampRegistration;
use App\Models\QrToken;
use Illuminate\Http\Request;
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
            ->withCount('registrations')
            ->orderBy('start_date', 'desc')
            ->get();

        return view('camps.index', compact('camps'));
    }

    public function show(string $slug)
    {
        $camp = Camp::publicVisible()
            ->withCount('registrations')
            ->where('slug', $slug)
            ->firstOrFail();

        return view('camps.show', compact('camp'));
    }

    public function registerForm(string $slug)
    {
        $camp = Camp::publicVisible()
            ->withCount('registrations')
            ->where('slug', $slug)
            ->firstOrFail();

        return view('camps.register', compact('camp'));
    }

    public function registerStore(Request $request, string $slug)
    {
        if ($request->filled('website_hp')) {
            return back()->withErrors(['full_name' => 'Invalid submission.']);
        }

        $camp = Camp::publicVisible()->where('slug', $slug)->firstOrFail();

        if (! $camp->isRegistrationOpen()) {
            return back()->withErrors(['camp' => 'Registration for this medical camp is currently closed or at full capacity.']);
        }

        $validated = $request->validate([
            'full_name' => 'required|string|max:150',
            'phone' => 'required|string|max:30',
            'email' => 'nullable|email|max:191',
            'gender' => 'nullable|in:male,female,other,prefer_not_to_say',
            'city' => 'nullable|string|max:100',
            'consent_accepted' => 'accepted',
        ]);

        $patient = $this->patientIdentity->resolveOrCreate([
            'full_name' => $validated['full_name'],
            'phone' => $validated['phone'],
            'email' => $validated['email'] ?? null,
            'gender' => $validated['gender'] ?? null,
            'city' => $validated['city'] ?? $camp->city,
            'patient_type' => 'camp',
        ]);

        // Prevent duplicate registration for same visitor + same camp
        $existing = CampRegistration::where('camp_id', $camp->id)
            ->where('patient_id', $patient->id)
            ->first();

        if ($existing) {
            $qr = $this->qrTokens->issue('camp_registration', $existing->id, $camp->end_date->copy()->endOfDay()->addDay());
            $passUrl = URL::temporarySignedRoute('camps.pass', $camp->end_date->copy()->endOfDay()->addDays(2), [
                'registration' => $existing->id,
                'qr' => $qr['payload'],
            ]);
            return redirect($passUrl)->with('info', 'You were already registered for this camp—here is your personal QR check-in pass.');
        }

        $consent = $this->patientIdentity->recordConsent($patient, 'camp_screening', '2026.1', Camp::class, $camp->id);

        $registration = CampRegistration::create([
            'registration_no' => 'CR-' . now()->format('Ym') . '-' . strtoupper(Str::random(5)),
            'camp_id' => $camp->id,
            'patient_id' => $patient->id,
            'patient_consent_id' => $consent->id,
            'registration_source' => $request->boolean('via_qr') ? 'qr_self' : 'web_pre_reg',
            'status' => 'registered',
        ]);

        $qr = $this->qrTokens->issue('camp_registration', $registration->id, $camp->end_date->copy()->endOfDay()->addDay());
        $passUrl = URL::temporarySignedRoute('camps.pass', $camp->end_date->copy()->endOfDay()->addDays(2), [
            'registration' => $registration->id,
            'qr' => $qr['payload'],
        ]);

        if ($patient->email) {
            $this->notifications->send('camp_registration_pass', $patient->email, [
                'patient_name' => $patient->full_name,
                'camp_title' => $camp->title,
                'registration_no' => $registration->registration_no,
                'pass_url' => $passUrl,
            ], $patient, $registration);
        }

        AuditLogger::record('camp_registered', $registration, null, ['camp_id' => $camp->id, 'patient_mrn' => $patient->mrn]);

        return redirect($passUrl)->with('success', 'Registration confirmed! Present this QR code at the camp desk for instant check-in.');
    }

    public function showPass(Request $request, CampRegistration $registration)
    {
        $registration->load(['camp', 'patient']);
        $qrPayload = (string) $request->query('qr', '');
        return view('camps.pass', compact('registration', 'qrPayload'));
    }
}
