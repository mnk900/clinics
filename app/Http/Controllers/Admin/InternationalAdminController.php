<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Governance\AuditLogger;
use App\Domain\Governance\CsvSanitizer;
use App\Domain\Governance\PrivateVaultService;
use App\Domain\International\QuotationPdfService;
use App\Domain\International\QuotationService;
use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Branch;
use App\Models\InternationalCase;
use App\Models\InternationalTravelResource;
use App\Models\PatientDocument;
use App\Models\Quotation;
use App\Models\Service;
use App\Models\Specialist;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class InternationalAdminController extends Controller
{
    public function __construct(
        private readonly QuotationService $quotationService,
        private readonly QuotationPdfService $pdfService,
        private readonly PrivateVaultService $vault,
    ) {}

    public function index(Request $request)
    {
        $query = $this->filteredQuery($request);

        $cases = (clone $query)->latest()->paginate(15)->withQueryString();

        $summary = [
            'total' => InternationalCase::count(),
            'new' => InternationalCase::where('status', 'new')->count(),
            'review_pending' => InternationalCase::whereIn('status', ['records_received', 'clinical_review_pending'])->count(),
            'proposal_sent' => InternationalCase::where('status', 'proposal_sent')->count(),
            'confirmed' => InternationalCase::whereIn('status', ['appointment_confirmed', 'arrived'])->count(),
        ];

        $specialists = Specialist::where('is_active', true)->orderBy('name')->get(['id', 'name']);
        $coordinators = User::where('is_active', true)->orderBy('name')->get(['id', 'name']);
        $statuses = InternationalCase::STATUSES;
        $countries = InternationalCase::query()->distinct()->pluck('origin_country_code')->filter()->sort()->values();

        return view('admin.international.index', compact('cases', 'summary', 'specialists', 'coordinators', 'statuses', 'countries'));
    }

    public function exportCsv(Request $request)
    {
        $rows = $this->filteredQuery($request)->latest()->get();
        AuditLogger::record('international_cases_exported', null, null, ['row_count' => $rows->count()]);

        $filename = 'maxcare-international-enquiries-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Case No', 'MRN', 'Patient', 'Country', 'Currency', 'Treatment', 'Consultation Pref', 'Status', 'Coordinator', 'Specialist', 'Created At'], ',', '"', '');
            foreach ($rows as $c) {
                fputcsv($out, CsvSanitizer::row([
                    $c->case_no,
                    $c->patient?->mrn,
                    $c->patient?->full_name,
                    $c->origin_country_code,
                    $c->preferred_currency,
                    $c->primaryService?->title ?? 'Custom',
                    $c->consultation_preference,
                    $c->statusLabel(),
                    $c->coordinator?->name ?? 'Unassigned',
                    $c->specialist?->name ?? 'Unassigned',
                    $c->created_at?->toDateTimeString(),
                ]), ',', '"', '');
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=utf-8']);
    }

    public function show(InternationalCase $internationalCase)
    {
        $internationalCase->load([
            'patient',
            'serviceCategory',
            'primaryService',
            'specialist',
            'coordinator',
            'clinicianReviewer',
            'quotations.items',
            'quotations.clinicalVerifier',
            'quotations.approver',
            'appointments.specialist',
            'documents',
            'statusHistories.actor',
            'notes.author',
        ]);

        $services = Service::publicVisible()->orderBy('title')->get();
        $specialists = Specialist::where('is_active', true)->orderBy('name')->get();
        $coordinators = User::where('is_active', true)->orderBy('name')->get(['id', 'name']);
        $statuses = InternationalCase::STATUSES;
        $consultationTypes = InternationalCase::CONSULTATION_TYPES;

        AuditLogger::record('phi_viewed', $internationalCase, null, ['case_no' => $internationalCase->case_no]);

        return view('admin.international.show', compact(
            'internationalCase',
            'services',
            'specialists',
            'coordinators',
            'statuses',
            'consultationTypes'
        ));
    }

    public function updateCase(Request $request, InternationalCase $internationalCase)
    {
        $allowedStatuses = implode(',', array_keys(InternationalCase::STATUSES));
        $validated = $request->validate([
            'assigned_specialist_id' => 'nullable|exists:specialists,id',
            'coordinator_id' => 'nullable|exists:users,id',
            'status' => "required|in:{$allowedStatuses}",
            'status_note' => 'nullable|string|max:500',
            'estimated_stay_days' => 'nullable|integer|min:1|max:90',
        ]);

        $newStatus = $validated['status'];
        $statusNote = $validated['status_note'] ?? null;
        unset($validated['status'], $validated['status_note']);

        $internationalCase->update(array_merge($validated, ['updated_by' => $request->user()->id]));

        if ($internationalCase->status !== $newStatus || $statusNote) {
            $internationalCase->recordStatusChange($newStatus, $request->user()->id, $statusNote ?: 'Status updated by staff');
        }

        AuditLogger::record('international_case_updated', $internationalCase, null, array_merge($validated, ['status' => $newStatus]));

        return back()->with('success', "Case {$internationalCase->case_no} updated ({$internationalCase->statusLabel()}).");
    }

    public function storeNote(Request $request, InternationalCase $internationalCase)
    {
        $validated = $request->validate([
            'body' => 'required|string|max:3000',
        ]);

        $internationalCase->notes()->create([
            'author_id' => $request->user()->id,
            'note_type' => 'internal',
            'body_enc' => $validated['body'],
        ]);

        AuditLogger::record('international_note_added', $internationalCase);

        return back()->with('success', 'Encrypted internal note recorded.');
    }

    public function submitClinicianReview(Request $request, InternationalCase $internationalCase)
    {
        $validated = $request->validate([
            'clinician_review_notes' => 'required|string|max:4000',
            'next_status' => 'nullable|in:awaiting_information,clinical_review_pending,consultation_requested,proposal_sent',
        ]);

        $internationalCase->update([
            'clinician_review_notes_enc' => $validated['clinician_review_notes'],
            'clinician_reviewed_by' => $request->user()->id,
            'clinician_reviewed_at' => now(),
            'updated_by' => $request->user()->id,
        ]);

        $internationalCase->notes()->create([
            'author_id' => $request->user()->id,
            'note_type' => 'clinician_review',
            'body_enc' => $validated['clinician_review_notes'],
        ]);

        if (! empty($validated['next_status'])) {
            $internationalCase->recordStatusChange($validated['next_status'], $request->user()->id, 'Clinician review submitted by ' . $request->user()->name);
        }

        AuditLogger::record('international_clinician_reviewed', $internationalCase, null, ['reviewer_id' => $request->user()->id]);

        return back()->with('success', 'Authorized clinician review recorded and encrypted.');
    }

    public function scheduleAppointment(Request $request, InternationalCase $internationalCase)
    {
        $types = implode(',', array_keys(InternationalCase::CONSULTATION_TYPES));
        $validated = $request->validate([
            'appointment_type' => "required|in:{$types}",
            'specialist_id' => 'nullable|exists:specialists,id',
            'service_id' => 'nullable|exists:services,id',
            'appointment_date' => 'required|date|after_or_equal:today',
            'appointment_time_slot' => 'required|date_format:H:i',
            'duration_minutes' => 'required|integer|in:15,30,45,60,90,120',
            'meeting_link' => 'nullable|url|max:500',
        ]);

        $startTime = $validated['appointment_time_slot'] . ':00';
        $endTime = Carbon::createFromFormat('H:i', $validated['appointment_time_slot'])
            ->addMinutes((int) $validated['duration_minutes'])
            ->format('H:i:s');

        $apt = Appointment::create([
            'reference_no' => 'MINT-' . strtoupper(Str::random(6)),
            'branch_id' => Branch::defaultBranch()?->id,
            'patient_id' => $internationalCase->patient_id,
            'specialist_id' => $validated['specialist_id'] ?? $internationalCase->assigned_specialist_id,
            'service_id' => $validated['service_id'] ?? $internationalCase->primary_service_id ?? Service::value('id'),
            'international_case_id' => $internationalCase->id,
            'patient_name' => $internationalCase->patient?->full_name,
            'patient_phone' => $internationalCase->patient?->phone_e164,
            'patient_email' => $internationalCase->patient?->email,
            'appointment_date' => $validated['appointment_date'],
            'appointment_time_slot' => $validated['appointment_time_slot'],
            'start_time' => $startTime,
            'end_time' => $endTime,
            'duration_minutes' => $validated['duration_minutes'],
            'visit_type' => 'international',
            'appointment_type' => $validated['appointment_type'],
            'visitor_timezone' => $internationalCase->visitor_timezone,
            'meeting_link_enc' => $validated['meeting_link'] ?? null,
            'booking_source' => 'international_admin',
            'status' => 'confirmed',
            'confirmed_at' => now(),
            'confirmed_by' => $request->user()->id,
            'created_by' => $request->user()->id,
        ]);

        $internationalCase->recordStatusChange('appointment_confirmed', $request->user()->id, 'Confirmed ' . (InternationalCase::CONSULTATION_TYPES[$validated['appointment_type']] ?? $validated['appointment_type']) . " ({$apt->reference_no})");
        AuditLogger::record('international_appointment_scheduled', $apt, null, ['case_no' => $internationalCase->case_no]);

        return back()->with('success', "International appointment {$apt->reference_no} confirmed.");
    }

    public function purgeDocument(PatientDocument $document)
    {
        $this->vault->purge($document, 'admin_retention_deletion');

        return back()->with('success', 'Medical document permanently purged from encrypted private storage.');
    }

    public function quotationsIndex(Request $request)
    {
        $query = Quotation::with(['internationalCase.patient', 'clinicalVerifier', 'approver']);
        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }
        if ($search = trim((string) $request->input('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('quote_no', 'like', "%{$search}%")
                    ->orWhereHas('internationalCase', fn ($c) => $c->where('case_no', 'like', "%{$search}%"));
            });
        }

        $quotations = $query->latest()->paginate(20)->withQueryString();

        return view('admin.international.quotations', compact('quotations'));
    }

    public function storeQuotation(Request $request, InternationalCase $internationalCase)
    {
        $validated = $request->validate([
            'currency_code' => 'required|in:USD,GBP,EUR,AED,SAR,PKR',
            'discount_amount' => 'nullable|numeric|min:0',
            'valid_until' => 'required|date|after:today',
            'clinical_assumptions' => 'nullable|string|max:2000',
            'inclusions_exclusions' => 'nullable|string|max:2000',
            'items' => 'required|array|min:1',
            'items.*.description' => 'required|string|max:255',
            'items.*.item_type' => 'nullable|in:procedure,diagnostic,medication,hotel,transfer,other',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.service_id' => 'nullable|exists:services,id',
        ]);

        $created = $this->quotationService->createDraft($internationalCase, $validated, $validated['items'], $request->user());

        return back()->with('success', "Preliminary quotation {$created['quotation']->quote_no} drafted (awaiting clinical verification & approval).");
    }

    public function downloadQuotationPdf(Quotation $quotation)
    {
        AuditLogger::record('quotation_pdf_generated', $quotation, null, ['quote_no' => $quotation->quote_no]);
        $bytes = $this->pdfService->renderPdfBytes($quotation);

        return response($bytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $quotation->quote_no . '.pdf"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function verifyQuotation(Request $request, Quotation $quotation)
    {
        try {
            $this->quotationService->verifyClinically($quotation, $request->user());

            return back()->with('success', "Quotation {$quotation->quote_no} clinically verified by {$request->user()->name}. Ready for commercial approval.");
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['quotation' => $e->getMessage()]);
        }
    }

    public function approveAndSendQuotation(Request $request, Quotation $quotation)
    {
        try {
            $issued = $this->quotationService->approveAndIssue($quotation, $request->user());

            return back()->with('success', "Quotation {$quotation->quote_no} approved & sent! Shareable patient link: {$issued['url']}");
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['quotation' => $e->getMessage()]);
        }
    }

    /** Travel & Accommodation CMS (Strictly Requires Formal Partner Verification) */
    public function travelIndex()
    {
        $resources = InternationalTravelResource::orderBy('resource_type')->orderBy('display_order')->get();

        return view('admin.international.travel', compact('resources'));
    }

    public function travelStore(Request $request)
    {
        $validated = $request->validate([
            'resource_type' => 'required|in:hotel,transport,visa_guidance',
            'name' => 'required|string|max:191',
            'category_label' => 'nullable|string|max:80',
            'distance_from_clinic' => 'nullable|string|max:120',
            'description' => 'nullable|string|max:1500',
            'contact_info' => 'nullable|string|max:255',
            'website_url' => 'nullable|url|max:500',
            'publish_status' => 'required|in:draft,published',
        ]);

        // Never allow new entries to self-claim official partner status without formal verification
        $res = InternationalTravelResource::create(array_merge($validated, [
            'is_verified_partner' => false,
            'partner_verified_by' => null,
            'partner_verified_at' => null,
        ]));

        AuditLogger::record('travel_resource_created', $res, null, ['name' => $res->name]);

        return back()->with('success', "Travel / Stay listing '{$res->name}' saved (shown as independent guidance unless formally verified as a partner).");
    }

    public function verifyPartner(Request $request, InternationalTravelResource $resource)
    {
        $next = ! $resource->is_verified_partner;
        $resource->update([
            'is_verified_partner' => $next,
            'partner_verified_by' => $next ? $request->user()->id : null,
            'partner_verified_at' => $next ? now() : null,
        ]);

        AuditLogger::record('travel_partner_verification_updated', $resource, null, ['is_verified_partner' => $next]);

        return back()->with('success', $next ? "'{$resource->name}' formally verified as an official MAXCARE partner." : "Official partner badge removed from '{$resource->name}'.");
    }

    public function travelDestroy(InternationalTravelResource $resource)
    {
        AuditLogger::record('travel_resource_deleted', $resource);
        $resource->delete();

        return back()->with('success', 'Travel / Stay listing archived.');
    }

    private function filteredQuery(Request $request)
    {
        $user = $request->user();
        $query = InternationalCase::with(['patient', 'primaryService', 'specialist', 'coordinator', 'quotations']);

        if ($user->hasAnyRole(['Doctor/Clinician', 'Doctor']) && ! $user->hasAnyRole(['Super Administrator', 'Super Admin', 'International Patient Coordinator'])) {
            $query->where('assigned_specialist_id', $user->specialist?->id ?? -1);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }
        if ($request->filled('country')) {
            $query->where('origin_country_code', strtoupper((string) $request->input('country')));
        }
        if ($request->filled('coordinator_id')) {
            $query->where('coordinator_id', $request->integer('coordinator_id'));
        }
        if ($request->filled('specialist_id')) {
            $query->where('assigned_specialist_id', $request->integer('specialist_id'));
        }
        if ($search = trim((string) $request->input('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('case_no', 'like', "%{$search}%")
                    ->orWhereHas('patient', function ($p) use ($search) {
                        $p->where('full_name', 'like', "%{$search}%")
                            ->orWhere('mrn', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    });
            });
        }

        return $query;
    }
}
