<?php

namespace App\Http\Controllers;

use App\Domain\Governance\AuditLogger;
use App\Domain\Identity\PatientIdentityService;
use App\Models\Inquiry;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class InquiryController extends Controller
{
    public function __construct(
        private readonly PatientIdentityService $patientIdentity
    ) {}

    public function store(Request $request)
    {
        if ($request->filled('website_hp')) {
            return $request->expectsJson()
                ? response()->json(['success' => false, 'message' => 'Invalid submission.'], 422)
                : back()->withErrors(['patient_name' => 'Invalid submission.']);
        }

        $validated = $request->validate([
            'patient_name' => 'required|string|max:150',
            'patient_phone' => 'required|string|max:30',
            'email' => 'nullable|email|max:191',
            'service_id' => 'nullable|exists:services,id',
            'enquiry_type' => 'nullable|in:general,clinical,pricing,international,camp',
            'message' => 'nullable|string|max:1500',
            'utm_source' => 'nullable|string|max:100',
            'utm_campaign' => 'nullable|string|max:100',
            'consent_accepted' => 'accepted',
        ]);

        $patient = $this->patientIdentity->resolveOrCreate([
            'full_name' => $validated['patient_name'],
            'phone' => $validated['patient_phone'],
            'email' => $validated['email'] ?? null,
        ]);

        $enquiryType = $validated['enquiry_type'] ?? 'general';
        $slaHours = match ($enquiryType) {
            'international' => 4,
            'clinical' => 2,
            default => 4,
        };

        $inquiry = Inquiry::create([
            'reference_no' => 'ENQ-' . now()->format('Ymd') . '-' . strtoupper(Str::random(4)),
            'patient_id' => $patient->id,
            'patient_name' => $patient->full_name,
            'patient_phone' => $patient->phone_e164 ?? $validated['patient_phone'],
            'email' => $patient->email,
            'service_id' => $validated['service_id'] ?? null,
            'source_channel' => 'website',
            'enquiry_type' => $enquiryType,
            'priority' => $enquiryType === 'clinical' ? 'high' : 'normal',
            'utm_source' => $validated['utm_source'] ?? null,
            'utm_campaign' => $validated['utm_campaign'] ?? null,
            'message_enc' => $validated['message'] ?? null,
            'status' => 'new',
            'sla_due_at' => now()->addHours($slaHours),
        ]);

        $this->patientIdentity->recordConsent($patient, 'privacy_policy', '2026.1', Inquiry::class, $inquiry->id);
        AuditLogger::record('enquiry_created', $inquiry, null, ['reference_no' => $inquiry->reference_no, 'type' => $enquiryType]);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'reference_no' => $inquiry->reference_no,
                'message' => 'Thank you! Your enquiry (' . $inquiry->reference_no . ') has been received. Our team will contact you shortly.',
            ], 201);
        }

        return back()
            ->with('mc_analytics_event', [
                'name' => 'enquiry_submitted',
                'params' => ['enquiry_type' => $enquiryType, 'channel' => 'website'],
            ])
            ->with('success', 'Thank you! Your enquiry (' . $inquiry->reference_no . ') has been received. Our team will contact you within ' . $slaHours . ' business hours.');
    }
}
