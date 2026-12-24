<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Camps\CampExportService;
use App\Domain\Camps\CampPosterPdfService;
use App\Domain\Governance\AuditLogger;
use App\Domain\Governance\MediaUploadService;
use App\Http\Controllers\Controller;
use App\Models\Camp;
use App\Models\CampRegistration;
use App\Models\CampScreening;
use App\Models\CampStaffAssignment;
use App\Models\Inquiry;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\Specialist;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CampAdminController extends Controller
{
    public function __construct(
        private readonly MediaUploadService $media,
        private readonly CampPosterPdfService $posterPdf,
        private readonly CampExportService $exporter,
    ) {}

    public function index()
    {
        $camps = Camp::withCount([
            'registrations' => fn ($q) => $q->where('status', '!=', 'cancelled'),
            'registrations as qr_count' => fn ($q) => $q->where('registration_source', 'qr_self'),
            'registrations as walkin_count' => fn ($q) => $q->where('registration_source', 'walk_in_staff'),
            'registrations as checked_in_count' => fn ($q) => $q->whereNotNull('checked_in_at'),
            'registrations as referred_count' => fn ($q) => $q->whereNotNull('referral_enquiry_id'),
        ])->latest('start_date')->get();

        $managers = User::where('is_active', true)->orderBy('name')->get(['id', 'name']);
        $specialties = ServiceCategory::where('is_active', true)->orderBy('display_order')->get();
        $doctors = Specialist::publicVisible()->orderBy('name')->get(['id', 'name', 'title']);

        return view('admin.camps.index', compact('camps', 'managers', 'specialties', 'doctors'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:191',
            'camp_type' => 'required|in:dental,medical,aesthetic,combined',
            'partner_organization' => 'nullable|string|max:191',
            'description' => 'nullable|string|max:2000',
            'visitor_instructions' => 'nullable|string|max:2000',
            'contact_details' => 'nullable|string|max:255',
            'venue_name' => 'required|string|max:191',
            'venue_address' => 'required|string|max:500',
            'city' => 'required|string|max:80',
            'google_maps_url' => 'nullable|url|max:500',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i|after:start_time',
            'registration_starts_at' => 'nullable|date',
            'registration_ends_at' => 'nullable|date|after_or_equal:registration_starts_at',
            'max_capacity' => 'nullable|integer|min:1',
            'participating_specialty_ids' => 'nullable|array',
            'participating_specialty_ids.*' => 'exists:service_categories,id',
            'participating_doctor_ids' => 'nullable|array',
            'participating_doctor_ids.*' => 'exists:specialists,id',
            'campaign_tracking_code' => 'nullable|string|max:64',
            'slots_enabled' => 'nullable|boolean',
            'retention_days' => 'nullable|integer|min:30|max:3650',
            'banner_image' => 'nullable|image|mimes:jpeg,jpg,png,webp|max:4096',
            'status' => 'required|in:draft,published,registration_open,active,registration_closed,completed,cancelled,archived',
            'camp_manager_id' => 'nullable|exists:users,id',
        ]);

        $baseSlug = Str::slug($validated['title']);
        $slug = $baseSlug;
        $c = 2;
        while (Camp::withTrashed()->where('slug', $slug)->exists()) {
            $slug = $baseSlug . '-' . $c++;
        }

        $bannerPath = null;
        if ($request->hasFile('banner_image')) {
            $bannerPath = $this->media->storePublicImage($request->file('banner_image'), 'camps');
        }

        $camp = Camp::create([
            'code' => 'CMP-' . now()->format('Y') . '-' . strtoupper(Str::random(4)),
            'slug' => $slug,
            'title' => $validated['title'],
            'camp_type' => $validated['camp_type'],
            'partner_organization' => $validated['partner_organization'] ?? null,
            'description' => $validated['description'] ?? null,
            'visitor_instructions' => $validated['visitor_instructions'] ?? null,
            'contact_details' => $validated['contact_details'] ?? null,
            'banner_image_path' => $bannerPath,
            'venue_name' => $validated['venue_name'],
            'venue_address' => $validated['venue_address'],
            'city' => $validated['city'],
            'google_maps_url' => $validated['google_maps_url'] ?? null,
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
            'start_time' => $validated['start_time'] . ':00',
            'end_time' => $validated['end_time'] . ':00',
            'registration_starts_at' => $validated['registration_starts_at'] ?? null,
            'registration_ends_at' => $validated['registration_ends_at'] ?? null,
            'max_capacity' => $validated['max_capacity'] ?? null,
            'participating_specialty_ids' => $validated['participating_specialty_ids'] ?? null,
            'participating_doctor_ids' => $validated['participating_doctor_ids'] ?? null,
            'public_qr_token' => Str::uuid()->toString(),
            'campaign_tracking_code' => $validated['campaign_tracking_code'] ?? null,
            'slots_enabled' => $request->boolean('slots_enabled'),
            'retention_days' => $validated['retention_days'] ?? 2555,
            'status' => $validated['status'],
            'camp_manager_id' => $validated['camp_manager_id'] ?? $request->user()->id,
            'created_by' => $request->user()->id,
        ]);

        AuditLogger::record('camp_created', $camp, null, ['code' => $camp->code, 'status' => $camp->status]);

        return back()->with('success', "Medical/Dental camp '{$camp->title}' created ({$camp->code}). Unique QR registration code ready.");
    }

    public function show(Camp $camp)
    {
        $camp->load([
            'staffAssignments.user',
            'registrations' => fn ($q) => $q->with(['patient', 'serviceCategory', 'service', 'checkedInByUser', 'screening.recommendedService', 'screening.specialist', 'referralEnquiry'])->latest(),
        ]);
        $staffUsers = User::where('is_active', true)->orderBy('name')->get(['id', 'name', 'email']);
        $services = Service::publicVisible()->orderBy('title')->get();
        $doctors = Specialist::publicVisible()->orderBy('name')->get(['id', 'name']);

        return view('admin.camps.show', compact('camp', 'staffUsers', 'services', 'doctors'));
    }

    public function downloadPosterPdf(Request $request, Camp $camp)
    {
        $campaign = $request->input('campaign') ?: $camp->campaign_tracking_code;
        AuditLogger::record('camp_poster_generated', $camp, null, ['campaign' => $campaign]);
        $pdfBytes = $this->posterPdf->renderPosterPdf($camp, $campaign);

        return response($pdfBytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $camp->code . '-poster.pdf"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function update(Request $request, Camp $camp)
    {
        $validated = $request->validate([
            'status' => 'required|in:draft,published,registration_open,active,registration_closed,completed,cancelled,archived',
            'max_capacity' => 'nullable|integer|min:1',
            'campaign_tracking_code' => 'nullable|string|max:64',
            'visitor_instructions' => 'nullable|string|max:2000',
            'contact_details' => 'nullable|string|max:255',
            'retention_days' => 'nullable|integer|min:30|max:3650',
        ]);

        $camp->update(array_merge($validated, ['updated_by' => $request->user()->id]));
        AuditLogger::record('camp_updated', $camp, null, $validated);

        return back()->with('success', "Camp '{$camp->title}' configuration updated.");
    }

    public function updateStatus(Request $request, Camp $camp)
    {
        $validated = $request->validate([
            'status' => 'required|in:draft,published,registration_open,active,registration_closed,completed,cancelled,archived',
        ]);
        $camp->update(['status' => $validated['status'], 'updated_by' => $request->user()->id]);
        AuditLogger::record('camp_status_updated', $camp, null, $validated);

        return back()->with('success', "Camp status updated to {$camp->statusLabel()}.");
    }

    public function assignStaff(Request $request, Camp $camp)
    {
        $validated = $request->validate([
            'user_id' => 'required|exists:users,id',
            'assignment_role' => 'required|in:manager,registration_staff,clinician,triage',
        ]);

        CampStaffAssignment::updateOrCreate(
            ['camp_id' => $camp->id, 'user_id' => $validated['user_id']],
            [
                'assignment_role' => $validated['assignment_role'],
                'assigned_by' => $request->user()->id,
                'assigned_at' => now(),
            ]
        );

        AuditLogger::record('camp_staff_assigned', $camp, null, $validated);

        return back()->with('success', 'Staff member assigned to camp.');
    }

    public function cancelRegistration(Request $request, CampRegistration $registration)
    {
        $registration->update(['status' => 'cancelled']);
        if ($registration->qrToken) {
            $registration->qrToken->update(['status' => 'revoked']);
        }
        AuditLogger::record('camp_registration_cancelled', $registration, null, ['registration_no' => $registration->registration_no]);

        return back()->with('success', "Registration {$registration->registration_no} cancelled and QR pass revoked.");
    }

    /** Module F: Searchable & 8-Filter Camp Visitor Management */
    public function visitors(Request $request)
    {
        $query = $this->filteredVisitorsQuery($request);
        $registrations = $query->latest()->paginate(20)->withQueryString();

        $camps = Camp::orderBy('start_date', 'desc')->get(['id', 'code', 'title', 'city']);
        $cities = Camp::query()->distinct()->pluck('city')->filter()->sort()->values();
        $specialties = ServiceCategory::where('is_active', true)->orderBy('title')->get(['id', 'title']);
        $doctors = Specialist::where('is_active', true)->orderBy('name')->get(['id', 'name']);

        return view('admin.camps.visitors', compact('registrations', 'camps', 'cities', 'specialties', 'doctors'));
    }

    /** Module G: Clinical Consultation & Follow-Up Outcomes (6 Outcomes) */
    public function storeScreening(Request $request, CampRegistration $registration)
    {
        $outcomes = implode(',', array_keys(CampRegistration::FOLLOW_UP_OUTCOMES));
        $validated = $request->validate([
            'screening_notes' => 'required|string|max:2000',
            'follow_up_notes' => 'nullable|string|max:1500',
            'urgency_level' => 'required|in:routine,priority,urgent',
            'outcome_status' => "nullable|in:{$outcomes}",
            'specialist_id' => 'nullable|exists:specialists,id',
            'recommended_service_id' => 'nullable|exists:services,id',
            'clinic_referral_recommended' => 'nullable|boolean',
        ]);

        $outcome = $validated['outcome_status'] ?? ($request->boolean('clinic_referral_recommended') ? 'referral_recommended' : 'consultation_completed');

        $screening = CampScreening::updateOrCreate(
            ['camp_registration_id' => $registration->id],
            [
                'clinician_id' => $request->user()->id,
                'specialist_id' => $validated['specialist_id'] ?? $request->user()->specialist?->id,
                'screening_notes_enc' => $validated['screening_notes'],
                'follow_up_notes_enc' => $validated['follow_up_notes'] ?? null,
                'outcome_status' => $outcome,
                'urgency_level' => $validated['urgency_level'],
                'recommended_service_id' => $validated['recommended_service_id'] ?? null,
                'clinic_referral_recommended' => $request->boolean('clinic_referral_recommended') || in_array($outcome, ['referral_recommended', 'referred_to_clinic'], true),
                'screened_at' => now(),
            ]
        );

        $registration->update([
            'status' => 'screened',
            'follow_up_status' => $outcome,
        ]);

        AuditLogger::record('screening_recorded', $screening, null, [
            'registration_no' => $registration->registration_no,
            'outcome_status' => $outcome,
        ]);

        return back()->with('success', "Clinical outcome saved for {$registration->registration_no}.");
    }

    public function referToClinic(Request $request, CampRegistration $registration)
    {
        if ($registration->referral_enquiry_id) {
            return back()->with('success', 'Visitor was already referred to the Main Clinic CRM.');
        }

        $registration->load(['camp', 'patient', 'screening']);

        $enquiry = Inquiry::create([
            'reference_no' => 'ENQ-' . now()->format('Ymd') . '-' . strtoupper(Str::random(4)),
            'patient_id' => $registration->patient_id,
            'patient_name' => $registration->patient?->full_name ?? 'Camp Visitor',
            'patient_phone' => $registration->patient?->phone_e164 ?? '',
            'email' => $registration->patient?->email,
            'service_id' => $registration->screening?->recommended_service_id,
            'source_channel' => 'camp_referral',
            'enquiry_type' => 'clinical',
            'priority' => $registration->screening?->urgency_level === 'urgent' ? 'urgent' : 'high',
            'message_enc' => "Referred from camp: {$registration->camp->title} ({$registration->registration_no}).",
            'status' => 'new',
            'sla_due_at' => now()->addHours(2),
            'created_by' => $request->user()->id,
        ]);

        $registration->update([
            'referral_enquiry_id' => $enquiry->id,
            'status' => 'referred',
            'follow_up_status' => 'referred_to_clinic',
        ]);

        AuditLogger::record('camp_referred_to_clinic', $registration, null, ['enquiry_ref' => $enquiry->reference_no]);

        return back()->with('success', "Visitor referred to Main Clinic CRM ({$enquiry->reference_no}) using the same canonical patient record.");
    }

    /** Module H: Camp-Wise & Consolidated Analytics */
    public function analytics(Request $request)
    {
        $campId = $request->integer('camp_id') ?: null;

        $baseRegs = CampRegistration::query()
            ->when($campId, fn ($q) => $q->where('camp_id', $campId))
            ->where('status', '!=', 'cancelled');

        $totalRegistrations = (clone $baseRegs)->count();
        $qrRegistrations = (clone $baseRegs)->where('registration_source', 'qr_self')->count();
        $walkInRegistrations = (clone $baseRegs)->where('registration_source', 'walk_in_staff')->count();
        $totalCheckedIn = (clone $baseRegs)->whereNotNull('checked_in_at')->count();
        $pendingVisitors = max(0, $totalRegistrations - $totalCheckedIn);
        $attendanceRate = $totalRegistrations > 0 ? round(($totalCheckedIn / $totalRegistrations) * 100, 1) : 0.0;

        $specialtyDistribution = CampRegistration::query()
            ->when($campId, fn ($q) => $q->where('camp_registrations.camp_id', $campId))
            ->leftJoin('service_categories', 'service_categories.id', '=', 'camp_registrations.service_category_id')
            ->selectRaw("COALESCE(service_categories.title, 'General Screening') as label, count(*) as total")
            ->groupBy('label')
            ->pluck('total', 'label')
            ->all();

        $cityDistribution = CampRegistration::query()
            ->when($campId, fn ($q) => $q->where('camp_registrations.camp_id', $campId))
            ->join('camps', 'camps.id', '=', 'camp_registrations.camp_id')
            ->selectRaw('camps.city as label, count(*) as total')
            ->groupBy('camps.city')
            ->pluck('total', 'label')
            ->all();

        $doctorConsultations = CampScreening::query()
            ->when($campId, fn ($q) => $q->whereHas('registration', fn ($r) => $r->where('camp_id', $campId)))
            ->leftJoin('specialists', 'specialists.id', '=', 'camp_screenings.specialist_id')
            ->leftJoin('users', 'users.id', '=', 'camp_screenings.clinician_id')
            ->selectRaw("COALESCE(specialists.name, users.name, 'Clinician') as label, count(*) as total")
            ->groupBy('label')
            ->pluck('total', 'label')
            ->all();

        $followUpStats = (clone $baseRegs)
            ->selectRaw('follow_up_status, count(*) as total')
            ->groupBy('follow_up_status')
            ->pluck('total', 'follow_up_status')
            ->all();

        $campBreakdown = Camp::withCount([
            'registrations' => fn ($q) => $q->where('status', '!=', 'cancelled'),
            'registrations as qr_count' => fn ($q) => $q->where('registration_source', 'qr_self'),
            'registrations as walkin_count' => fn ($q) => $q->where('registration_source', 'walk_in_staff'),
            'registrations as checked_in_count' => fn ($q) => $q->whereNotNull('checked_in_at'),
            'registrations as referred_count' => fn ($q) => $q->whereNotNull('referral_enquiry_id'),
        ])->latest('start_date')->get();

        $kpis = compact('totalRegistrations', 'qrRegistrations', 'walkInRegistrations', 'totalCheckedIn', 'pendingVisitors', 'attendanceRate');

        return view('admin.camps.analytics', compact(
            'kpis',
            'specialtyDistribution',
            'cityDistribution',
            'doctorConsultations',
            'followUpStats',
            'campBreakdown',
            'campId'
        ));
    }

    /** Module H: Authorized CSV and Microsoft Excel (.xls) Exports */
    public function export(Request $request)
    {
        $format = strtolower((string) $request->input('format', 'csv'));
        $rows = $this->filteredVisitorsQuery($request)->latest()->get();

        AuditLogger::record('camp_visitors_exported', null, null, ['format' => $format, 'count' => $rows->count()]);

        if ($format === 'excel' || $format === 'xls') {
            $xml = $this->exporter->renderExcelXml($rows);

            return response($xml, 200, [
                'Content-Type' => 'application/vnd.ms-excel; charset=utf-8',
                'Content-Disposition' => 'attachment; filename="maxcare-camp-visitors-' . now()->format('Ymd-His') . '.xls"',
                'X-Content-Type-Options' => 'nosniff',
            ]);
        }

        $filename = 'maxcare-camp-visitors-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, $this->exporter->headers(), ',', '"', '');
            foreach ($rows as $reg) {
                fputcsv($out, $this->exporter->mapRow($reg), ',', '"', '');
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=utf-8']);
    }

    private function filteredVisitorsQuery(Request $request)
    {
        $query = CampRegistration::with([
            'camp',
            'patient',
            'serviceCategory',
            'service',
            'checkedInByUser',
            'screening.specialist',
            'screening.clinician',
        ]);

        if ($request->filled('camp_id')) {
            $query->where('camp_id', $request->integer('camp_id'));
        }
        if ($request->filled('city')) {
            $query->whereHas('camp', fn ($c) => $c->where('city', $request->input('city')));
        }
        if ($request->filled('date')) {
            $query->whereDate('created_at', $request->input('date'));
        }
        if ($request->filled('service_category_id')) {
            $query->where('service_category_id', $request->integer('service_category_id'));
        }
        if ($request->filled('specialist_id')) {
            $query->whereHas('screening', fn ($s) => $s->where('specialist_id', $request->integer('specialist_id')));
        }
        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }
        if ($request->filled('registration_source')) {
            $query->where('registration_source', $request->input('registration_source'));
        }
        if ($request->filled('follow_up_status')) {
            $query->where('follow_up_status', $request->input('follow_up_status'));
        }
        if ($search = trim((string) $request->input('search', ''))) {
            $query->where(function ($sub) use ($search) {
                $sub->where('registration_no', 'like', "%{$search}%")
                    ->orWhereHas('patient', fn ($p) => $p->where('full_name', 'like', "%{$search}%")
                        ->orWhere('phone_e164', 'like', "%{$search}%")
                        ->orWhere('mrn', 'like', "%{$search}%"));
            });
        }

        return $query;
    }
}
