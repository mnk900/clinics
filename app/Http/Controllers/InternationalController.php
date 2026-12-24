<?php

namespace App\Http\Controllers;

use App\Domain\Governance\AuditLogger;
use App\Domain\Governance\PrivateVaultService;
use App\Domain\Identity\PatientIdentityService;
use App\Domain\International\QuotationPdfService;
use App\Domain\International\QuotationService;
use App\Domain\Notifications\NotificationDispatchService;
use App\Models\Appointment;
use App\Models\Branch;
use App\Models\ClinicSetting;
use App\Models\Faq;
use App\Models\InternationalCase;
use App\Models\InternationalTravelResource;
use App\Models\Quotation;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\Specialist;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

class InternationalController extends Controller
{
    public function __construct(
        private readonly PatientIdentityService $patientIdentity,
        private readonly PrivateVaultService $vault,
        private readonly QuotationService $quotationService,
        private readonly QuotationPdfService $pdfService,
        private readonly NotificationDispatchService $notifications,
    ) {}

    private function fxRates(): array
    {
        return [
            'USD' => (float) ClinicSetting::getValue('usd_to_pkr_rate', '278'),
            'GBP' => (float) ClinicSetting::getValue('gbp_to_pkr_rate', '352'),
            'AED' => (float) ClinicSetting::getValue('aed_to_pkr_rate', '75.7'),
            'SAR' => (float) ClinicSetting::getValue('sar_to_pkr_rate', '74.1'),
            'EUR' => (float) ClinicSetting::getValue('eur_to_pkr_rate', '300'),
        ];
    }

    /** 1. International Homepage */
    public function index()
    {
        $services = Service::with('category')
            ->publicVisible()
            ->where(function ($q) {
                $q->where('is_international_eligible', true)->orWhere('is_featured', true);
            })
            ->orderBy('display_order')
            ->take(6)
            ->get();

        $specialists = Specialist::publicVisible()
            ->where('accepts_international', true)
            ->orderBy('display_order')
            ->take(4)
            ->get();

        $faqs = Faq::published()->where('scope', 'international')->take(4)->get();
        $rates = $this->fxRates();

        return view('international.index', compact('services', 'specialists', 'faqs', 'rates'));
    }

    /** 2. International Treatment Directory */
    public function treatments(Request $request)
    {
        $search = trim((string) $request->input('q', ''));
        $selectedCategory = trim((string) $request->input('category', ''));

        $categories = ServiceCategory::where('is_active', true)->orderBy('display_order')->get();

        $query = Service::with('category')
            ->publicVisible()
            ->orderBy('display_order');

        if ($selectedCategory !== '') {
            $query->whereHas('category', fn ($q) => $q->where('slug', $selectedCategory));
        }
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('short_description', 'like', "%{$search}%");
            });
        }

        $services = $query->get();
        $rates = $this->fxRates();

        return view('international.treatments', compact('services', 'categories', 'search', 'selectedCategory', 'rates'));
    }

    /** 3. How It Works (10-Step Patient Journey) */
    public function howItWorks()
    {
        $steps = __('international.journey_steps');

        return view('international.how_it_works', compact('steps'));
    }

    /** 4. Request a Treatment Quotation (Full 12-Field Form + Secure Document Upload) */
    public function createEnquiry()
    {
        $categories = ServiceCategory::where('is_active', true)->orderBy('display_order')->get();
        $services = Service::with('category')->publicVisible()->orderBy('title')->get();

        return view('international.enquire', compact('categories', 'services'));
    }

    public function storeEnquiry(Request $request)
    {
        if ($request->filled('website_hp')) {
            return back()->withErrors(['full_name' => 'Invalid submission.']);
        }

        $validated = $request->validate([
            'full_name' => 'required|string|max:150',
            'patient_age' => 'nullable|integer|min:1|max:120',
            'patient_dob' => 'nullable|date|before:today',
            'origin_country_code' => 'required|string|size:2',
            'city' => 'nullable|string|max:100',
            'email' => 'required|email|max:191',
            'phone' => 'required|string|max:30',
            'preferred_currency' => 'required|in:USD,GBP,EUR,AED,SAR,PKR',
            'service_category_id' => 'nullable|exists:service_categories,id',
            'primary_service_id' => 'nullable|exists:services,id',
            'clinical_summary' => 'required|string|max:3000',
            'preferred_arrival_date' => 'nullable|date|after_or_equal:today',
            'flexible_travel_dates' => 'nullable|boolean',
            'estimated_stay_days' => 'nullable|integer|min:1|max:90',
            'consultation_preference' => 'required|in:initial_enquiry_call,video_consultation,phone_consultation,records_review,in_person_consultation,procedure_appointment',
            'additional_info' => 'nullable|string|max:2000',
            'visitor_timezone' => 'nullable|string|max:64',
            'needs_airport_pickup' => 'nullable|boolean',
            'needs_hotel_assistance' => 'nullable|boolean',
            'needs_visa_letter' => 'nullable|boolean',
            'document_category' => 'nullable|in:opg_xray,cbct,clinical_photo,medical_report,other_approved',
            'attachments' => 'nullable|array|max:5',
            'attachments.*' => 'file|mimes:jpg,jpeg,png,webp,pdf|max:10240',
            'consent_accepted' => 'accepted',
            'marketing_consent' => 'nullable|boolean',
            'whatsapp_ack_opt_in' => 'nullable|boolean',
        ]);

        $country = strtoupper($validated['origin_country_code']);
        $patient = $this->patientIdentity->resolveOrCreate([
            'full_name' => $validated['full_name'],
            'phone' => $validated['phone'],
            'email' => $validated['email'],
            'country_code' => $country,
            'city' => $validated['city'] ?? null,
            'date_of_birth' => $validated['patient_dob'] ?? null,
            'patient_type' => 'international',
        ]);

        $categoryId = $validated['service_category_id'] ?? null;
        if (! $categoryId && ! empty($validated['primary_service_id'])) {
            $categoryId = Service::where('id', $validated['primary_service_id'])->value('category_id');
        }

        $hasFiles = $request->hasFile('attachments');
        $initialStatus = $hasFiles ? 'records_received' : 'new';
        $caseNo = 'INT-' . now()->format('Y') . '-' . strtoupper(Str::random(6));
        $recordsToken = Str::random(40);

        $case = InternationalCase::create([
            'case_no' => $caseNo,
            'patient_id' => $patient->id,
            'service_category_id' => $categoryId,
            'primary_service_id' => $validated['primary_service_id'] ?? null,
            'patient_age' => $validated['patient_age'] ?? null,
            'patient_dob' => $validated['patient_dob'] ?? null,
            'origin_country_code' => $country,
            'preferred_currency' => $validated['preferred_currency'],
            'preferred_arrival_date' => $validated['preferred_arrival_date'] ?? null,
            'flexible_travel_dates' => $request->boolean('flexible_travel_dates'),
            'estimated_stay_days' => $validated['estimated_stay_days'] ?? null,
            'consultation_preference' => $validated['consultation_preference'],
            'visitor_timezone' => ($validated['visitor_timezone'] ?? null) ?: 'UTC',
            'preferred_locale' => app()->getLocale() ?: 'en',
            'needs_airport_pickup' => $request->boolean('needs_airport_pickup'),
            'needs_hotel_assistance' => $request->boolean('needs_hotel_assistance'),
            'needs_visa_letter' => $request->boolean('needs_visa_letter'),
            'marketing_consent' => $request->boolean('marketing_consent'),
            'whatsapp_ack_opt_in' => $request->boolean('whatsapp_ack_opt_in'),
            'clinical_summary_enc' => $validated['clinical_summary'],
            'additional_info_enc' => $validated['additional_info'] ?? null,
            'records_token_hash' => hash('sha256', $recordsToken),
            'status' => $initialStatus,
        ]);

        // Initial status history entry
        $case->statusHistories()->create([
            'from_status' => null,
            'to_status' => $initialStatus,
            'note' => $hasFiles ? 'Enquiry submitted with initial clinical records.' : 'International enquiry submitted.',
            'created_at' => now(),
        ]);

        // Record mandatory privacy & review consent
        $this->patientIdentity->recordConsent($patient, 'international_enquiry_review', '2026.1', InternationalCase::class, $case->id);

        // Record separate, optional marketing consent ONLY if explicitly opted in
        if ($request->boolean('marketing_consent')) {
            $this->patientIdentity->recordConsent($patient, 'marketing_communications', '2026.1', InternationalCase::class, $case->id);
        }

        // Encrypted Private Vault uploads
        if ($hasFiles) {
            $docCategory = $validated['document_category'] ?? 'medical_report';
            foreach ($request->file('attachments') as $file) {
                $this->vault->store($file, $patient, $docCategory, InternationalCase::class, $case->id, null, true);
            }
        }

        // Send acknowledgement email (and optional WhatsApp telemetry)
        $disclaimer = __('international.confirmation_disclaimer');
        $this->notifications->send('international_enquiry_ack', $patient->email, [
            'patient_name' => $patient->full_name,
            'case_no' => $case->case_no,
            'disclaimer' => $disclaimer,
            'fallback_body' => "Dear {$patient->full_name}, Reference: {$case->case_no}. {$disclaimer}",
        ], $patient, $case);

        AuditLogger::record('international_case_created', $case, null, [
            'case_no' => $case->case_no,
            'country' => $country,
            'status' => $initialStatus,
            'marketing_consent' => $case->marketing_consent,
        ]);

        $confirmationUrl = URL::temporarySignedRoute('international.confirmation', now()->addDays(14), ['caseNo' => $case->case_no]);

        return redirect($confirmationUrl)->with('mc_analytics_event', [
            'name' => 'international_quote_request',
            'params' => [
                'pathway' => 'international',
                'currency' => $validated['preferred_currency'],
            ],
        ]);
    }

    /** Step 2 & Step 3: Signed Confirmation Page + Secure Medical Records Upload */
    public function confirmation(string $caseNo)
    {
        $case = InternationalCase::with(['patient', 'primaryService', 'serviceCategory', 'documents'])
            ->where('case_no', $caseNo)
            ->firstOrFail();

        $uploadAction = URL::temporarySignedRoute('international.records.upload', now()->addDays(14), ['caseNo' => $case->case_no]);
        $waDigits = ClinicSetting::whatsappDigits();
        $waAckUrl = 'https://wa.me/' . $waDigits . '?text=' . rawurlencode("Hello MAXCARE INTERNATIONAL! My enquiry reference is {$case->case_no}.");

        return view('international.confirmation', compact('case', 'uploadAction', 'waAckUrl'));
    }

    public function uploadAdditionalRecords(Request $request, string $caseNo)
    {
        $case = InternationalCase::with('patient')->where('case_no', $caseNo)->firstOrFail();

        $validated = $request->validate([
            'document_category' => 'required|in:opg_xray,cbct,clinical_photo,medical_report,other_approved',
            'attachments' => 'required|array|min:1|max:5',
            'attachments.*' => 'file|mimes:jpg,jpeg,png,webp,pdf|max:10240',
        ]);

        foreach ($request->file('attachments') as $file) {
            $this->vault->store($file, $case->patient, $validated['document_category'], InternationalCase::class, $case->id, null, true);
        }

        if (in_array($case->status, ['new', 'awaiting_information'], true)) {
            $case->recordStatusChange('records_received', null, 'Patient uploaded clinical records to encrypted vault.');
        }

        return back()->with('success', 'Your medical records have been encrypted and uploaded securely to your private clinical file.');
    }

    /** 5. Book an International Consultation (6 Consultation Types + Dual PKT / Visitor Timezone) */
    public function consultation()
    {
        $specialists = Specialist::publicVisible()
            ->where('accepts_international', true)
            ->orderBy('display_order')
            ->get();

        $services = Service::with('category')->publicVisible()->orderBy('title')->get();
        $consultationTypes = InternationalCase::CONSULTATION_TYPES;

        return view('international.consultation', compact('specialists', 'services', 'consultationTypes'));
    }

    public function storeConsultation(Request $request)
    {
        if ($request->filled('website_hp')) {
            return back()->withErrors(['full_name' => 'Invalid submission.']);
        }

        $validated = $request->validate([
            'case_no' => 'nullable|string|max:40',
            'full_name' => 'required|string|max:150',
            'email' => 'required|email|max:191',
            'phone' => 'required|string|max:30',
            'origin_country_code' => 'required|string|size:2',
            'appointment_type' => 'required|in:initial_enquiry_call,video_consultation,phone_consultation,records_review,in_person_consultation,procedure_appointment',
            'specialist_id' => 'nullable|exists:specialists,id',
            'service_id' => 'nullable|exists:services,id',
            'appointment_date' => 'required|date|after_or_equal:today',
            'appointment_time_slot' => 'required|date_format:H:i',
            'duration_minutes' => 'nullable|integer|in:15,30,45,60,90',
            'visitor_timezone' => 'nullable|string|max:64',
            'notes' => 'nullable|string|max:1500',
            'consent_accepted' => 'accepted',
        ]);

        $country = strtoupper($validated['origin_country_code']);
        $patient = $this->patientIdentity->resolveOrCreate([
            'full_name' => $validated['full_name'],
            'phone' => $validated['phone'],
            'email' => $validated['email'],
            'country_code' => $country,
            'patient_type' => 'international',
        ]);

        // Link to existing case if case_no matches, otherwise create one cleanly
        $case = null;
        if (! empty($validated['case_no'])) {
            $case = InternationalCase::where('case_no', trim($validated['case_no']))->first();
        }
        if (! $case) {
            $case = InternationalCase::create([
                'case_no' => 'INT-' . now()->format('Y') . '-' . strtoupper(Str::random(6)),
                'patient_id' => $patient->id,
                'primary_service_id' => $validated['service_id'] ?? null,
                'assigned_specialist_id' => $validated['specialist_id'] ?? null,
                'origin_country_code' => $country,
                'preferred_currency' => 'USD',
                'consultation_preference' => $validated['appointment_type'],
                'visitor_timezone' => ($validated['visitor_timezone'] ?? null) ?: 'UTC',
                'clinical_summary_enc' => ($validated['notes'] ?? null) ?: 'International consultation booking request.',
                'status' => 'consultation_requested',
            ]);
            $case->statusHistories()->create([
                'from_status' => null,
                'to_status' => 'consultation_requested',
                'note' => 'Consultation requested (' . (InternationalCase::CONSULTATION_TYPES[$validated['appointment_type']] ?? $validated['appointment_type']) . ').',
                'created_at' => now(),
            ]);
        } else {
            $case->recordStatusChange('consultation_requested', null, 'Patient requested ' . (InternationalCase::CONSULTATION_TYPES[$validated['appointment_type']] ?? $validated['appointment_type']));
        }

        $duration = (int) ($validated['duration_minutes'] ?? 30);
        $startTime = $validated['appointment_time_slot'] . ':00';
        $endTime = Carbon::createFromFormat('H:i', $validated['appointment_time_slot'])->addMinutes($duration)->format('H:i:s');

        $appointment = Appointment::create([
            'reference_no' => 'MINT-' . strtoupper(Str::random(6)),
            'branch_id' => Branch::defaultBranch()?->id,
            'patient_id' => $patient->id,
            'specialist_id' => $validated['specialist_id'] ?? null,
            'service_id' => $validated['service_id'] ?? Service::publicVisible()->value('id'),
            'international_case_id' => $case->id,
            'patient_name' => $patient->full_name,
            'patient_phone' => $patient->phone_e164,
            'patient_email' => $patient->email,
            'appointment_date' => $validated['appointment_date'],
            'appointment_time_slot' => $validated['appointment_time_slot'],
            'start_time' => $startTime,
            'end_time' => $endTime,
            'duration_minutes' => $duration,
            'visit_type' => 'international',
            'appointment_type' => $validated['appointment_type'],
            'visitor_timezone' => ($validated['visitor_timezone'] ?? null) ?: 'UTC',
            'booking_source' => 'international_portal',
            'patient_notes_enc' => $validated['notes'] ?? null,
            'status' => 'pending',
        ]);

        $this->patientIdentity->recordConsent($patient, 'international_consultation', '2026.1', Appointment::class, $appointment->id);
        AuditLogger::record('international_consultation_requested', $appointment, null, [
            'case_no' => $case->case_no,
            'appointment_type' => $validated['appointment_type'],
            'pkt_slot' => $validated['appointment_date'] . ' ' . $validated['appointment_time_slot'],
        ]);

        return back()->with('success', "Reference {$case->case_no} / {$appointment->reference_no}: " . __('international.confirmation_disclaimer'));
    }

    /** 6. Travel and Accommodation (Admin-Managed, Strictly No Unverified Partner Claims) */
    public function travel()
    {
        $hotels = InternationalTravelResource::published()->where('resource_type', 'hotel')->orderBy('display_order')->get();
        $transports = InternationalTravelResource::published()->where('resource_type', 'transport')->orderBy('display_order')->get();
        $visaNotes = InternationalTravelResource::published()->where('resource_type', 'visa_guidance')->orderBy('display_order')->get();

        return view('international.travel', compact('hotels', 'transports', 'visaNotes'));
    }

    /** 7. International Patient FAQs */
    public function faqs()
    {
        $faqs = Faq::published()->where('scope', 'international')->get();

        return view('international.faqs', compact('faqs'));
    }

    /** 8. International Contact */
    public function contact()
    {
        return view('international.contact');
    }

    /** Tokenized Quotation Viewer & PDF */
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

    public function downloadQuotationPdf(string $token)
    {
        $quotation = Quotation::where('access_token_hash', hash('sha256', $token))->firstOrFail();
        $pdfBytes = $this->pdfService->renderPdfBytes($quotation);

        return response($pdfBytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $quotation->quote_no . '.pdf"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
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
