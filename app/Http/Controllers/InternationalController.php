<?php

namespace App\Http\Controllers;

use App\Domain\Governance\AuditLogger;
use App\Domain\Governance\PrivateVaultService;
use App\Domain\Identity\PatientIdentityService;
use App\Domain\International\QuotationService;
use App\Models\ClinicSetting;
use App\Models\Faq;
use App\Models\InternationalCase;
use App\Models\Quotation;
use App\Models\Service;
use App\Models\Specialist;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class InternationalController extends Controller
{
    public function __construct(
        private readonly PatientIdentityService $patientIdentity,
        private readonly PrivateVaultService $vault,
        private readonly QuotationService $quotationService,
    ) {}

    public function index()
    {
        $services = Service::with('category')
            ->publicVisible()
            ->where(function ($q) {
                $q->where('is_international_eligible', true)->orWhere('is_featured', true);
            })
            ->orderBy('display_order')
            ->get();

        $specialists = Specialist::where('is_active', true)
            ->where('accepts_international', true)
            ->orderBy('display_order')
            ->get();

        $faqs = Faq::published()->where('scope', 'international')->get();

        $rates = [
            'USD' => (float) ClinicSetting::getValue('usd_to_pkr_rate', '278'),
            'GBP' => (float) ClinicSetting::getValue('gbp_to_pkr_rate', '352'),
            'AED' => (float) ClinicSetting::getValue('aed_to_pkr_rate', '75.7'),
        ];

        return view('international.index', compact('services', 'specialists', 'faqs', 'rates'));
    }

    public function createEnquiry()
    {
        $services = Service::with('category')->publicVisible()->orderBy('title')->get();
        return view('international.enquire', compact('services'));
    }

    public function storeEnquiry(Request $request)
    {
        if ($request->filled('website_hp')) {
            return back()->withErrors(['full_name' => 'Invalid submission.']);
        }

        $validated = $request->validate([
            'full_name' => 'required|string|max:150',
            'phone' => 'required|string|max:30',
            'email' => 'required|email|max:191',
            'origin_country_code' => 'required|string|size:2',
            'city' => 'nullable|string|max:100',
            'preferred_currency' => 'required|in:USD,GBP,EUR,AED,SAR,PKR',
            'primary_service_id' => 'nullable|exists:services,id',
            'preferred_arrival_date' => 'nullable|date|after_or_equal:today',
            'estimated_stay_days' => 'nullable|integer|min:1|max:90',
            'needs_airport_pickup' => 'nullable|boolean',
            'needs_hotel_assistance' => 'nullable|boolean',
            'needs_visa_letter' => 'nullable|boolean',
            'clinical_summary' => 'required|string|max:3000',
            'attachments' => 'nullable|array|max:5',
            'attachments.*' => 'file|mimes:jpg,jpeg,png,webp,pdf|max:10240',
            'consent_accepted' => 'accepted',
        ]);

        $country = strtoupper($validated['origin_country_code']);
        $patient = $this->patientIdentity->resolveOrCreate([
            'full_name' => $validated['full_name'],
            'phone' => $validated['phone'],
            'email' => $validated['email'],
            'country_code' => $country,
            'city' => $validated['city'] ?? null,
            'patient_type' => 'international',
        ]);

        $caseNo = 'INT-' . now()->format('Y') . '-' . strtoupper(Str::random(5));
        $case = InternationalCase::create([
            'case_no' => $caseNo,
            'patient_id' => $patient->id,
            'primary_service_id' => $validated['primary_service_id'] ?? null,
            'origin_country_code' => $country,
            'preferred_currency' => $validated['preferred_currency'],
            'preferred_arrival_date' => $validated['preferred_arrival_date'] ?? null,
            'estimated_stay_days' => $validated['estimated_stay_days'] ?? null,
            'needs_airport_pickup' => $request->boolean('needs_airport_pickup'),
            'needs_hotel_assistance' => $request->boolean('needs_hotel_assistance'),
            'needs_visa_letter' => $request->boolean('needs_visa_letter'),
            'clinical_summary_enc' => $validated['clinical_summary'],
            'status' => 'intake',
        ]);

        $this->patientIdentity->recordConsent($patient, 'international_data_transfer', '2026.1', InternationalCase::class, $case->id);

        if ($request->hasFile('attachments')) {
            foreach ($request->file('attachments') as $file) {
                $this->vault->store($file, $patient, 'clinical_photo', InternationalCase::class, $case->id, null, true);
            }
        }

        AuditLogger::record('international_case_created', $case, null, ['case_no' => $case->case_no, 'country' => $country]);

        return redirect()->route('international.enquire')
            ->with('success', "Your MAXCARE INTERNATIONAL case ({$case->case_no}) has been received securely. Our International Patient Coordinator will respond within 4 business hours.");
    }

    public function showQuotation(string $token)
    {
        $quotation = Quotation::with(['internationalCase.patient', 'internationalCase.specialist', 'items', 'clinicalVerifier'])
            ->where('access_token_hash', hash('sha256', $token))
            ->firstOrFail();

        if ($quotation->status === 'sent') {
            $quotation->update(['status' => 'viewed']);
        }

        return view('international.quotation', compact('quotation', 'token'));
    }

    public function respondQuotation(Request $request, string $token)
    {
        $quotation = Quotation::where('access_token_hash', hash('sha256', $token))->firstOrFail();

        $validated = $request->validate([
            'decision' => 'required|in:accepted,revision_requested,rejected',
            'notes' => 'nullable|string|max:1000',
        ]);

        try {
            $this->quotationService->recordPatientResponse($quotation, $validated['decision'], $validated['notes'] ?? null);
            return back()->with('success', 'Thank you! Your quotation response (' . str_replace('_', ' ', $validated['decision']) . ') has been recorded.');
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['decision' => $e->getMessage()]);
        }
    }
}
