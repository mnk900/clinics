<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\AuditLog;
use App\Models\Camp;
use App\Models\CampRegistration;
use App\Models\CampStaffAssignment;
use App\Models\CmsPage;
use App\Models\Inquiry;
use App\Models\InternationalCase;
use App\Models\Quotation;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\Specialist;
use App\Models\Testimonial;
use Carbon\Carbon;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $today = Carbon::today()->toDateString();

        // Real backend date range filter
        $range = (string) $request->input('range', 'all');
        $since = match ($range) {
            '7d' => now()->subDays(7),
            '30d' => now()->subDays(30),
            '90d' => now()->subDays(90),
            default => null,
        };
        $campFilter = $request->integer('camp_id') ?: null;
        $specialistFilter = $request->integer('specialist_id') ?: null;

        // Determine tailored role-specific dashboard mode
        $isSuper = $user->hasAnyRole(['Super Administrator', 'Super Admin']);
        $roleMode = 'operations';
        if (! $isSuper) {
            if ($user->hasAnyRole(['Doctor/Clinician', 'Doctor']) && ! $user->hasAnyRole(['Receptionist', 'Appointment Coordinator'])) {
                $roleMode = 'doctor';
            } elseif ($user->hasRole('Camp Registration Staff') && ! $user->hasRole('Camp Manager')) {
                $roleMode = 'camp_operator';
            } elseif ($user->hasRole('Marketing Manager')) {
                $roleMode = 'marketing';
            }
        }

        $canViewAppointments = $user->can('appointments.view') && $roleMode !== 'marketing';
        $canViewCrm = $user->can('crm.enquiries.view_followup') && $roleMode !== 'marketing';
        $canViewIntl = $user->can('international.cases.view_manage') && $roleMode !== 'marketing';
        $canViewCamps = $user->canAny(['camps.registrations.view', 'camps.manage']) && $roleMode !== 'marketing';
        $canViewPhi = $user->can('patients.clinical_phi.view_edit');

        // Scoped queries per role & active filters
        $aptScope = Appointment::query()
            ->when($since, fn ($q) => $q->where('created_at', '>=', $since))
            ->when($specialistFilter && $roleMode !== 'doctor', fn ($q) => $q->where('specialist_id', $specialistFilter));

        $inqScope = Inquiry::query()
            ->when($since, fn ($q) => $q->where('created_at', '>=', $since));

        $intlScope = InternationalCase::query()
            ->when($since, fn ($q) => $q->where('created_at', '>=', $since))
            ->when($specialistFilter && $roleMode !== 'doctor', fn ($q) => $q->where('assigned_specialist_id', $specialistFilter));

        $campRegScope = CampRegistration::query()
            ->where('status', '!=', 'cancelled')
            ->when($since, fn ($q) => $q->where('created_at', '>=', $since))
            ->when($campFilter, fn ($q) => $q->where('camp_id', $campFilter));

        // Enforce strict least-privilege scoping for Doctor and Camp Operator dashboards
        $assignedCampIds = null;
        if ($roleMode === 'doctor') {
            $specId = $user->specialist?->id ?? -1;
            $aptScope->where('specialist_id', $specId);
            $intlScope->where('assigned_specialist_id', $specId);
            $inqScope->where(fn ($q) => $q->where('assigned_clinician_id', $specId)->orWhere('assigned_to', $user->id));
        } elseif ($roleMode === 'camp_operator') {
            $assignedCampIds = CampStaffAssignment::where('user_id', $user->id)->pluck('camp_id')->all();
            $campRegScope->whereIn('camp_id', $assignedCampIds ?: [-1]);
        }

        // Real DB KPIs (all 11 required main metrics + attendance %)
        $campTotalRegs = ($canViewCamps || $roleMode === 'marketing') ? (clone $campRegScope)->count() : 0;
        $campAttended = ($canViewCamps || $roleMode === 'marketing') ? (clone $campRegScope)->whereNotNull('checked_in_at')->count() : 0;
        $campAttendanceRate = $campTotalRegs > 0 ? round(($campAttended / $campTotalRegs) * 100, 1) : 0.0;

        $crmFollowupsDue = $canViewCrm
            ? (clone $inqScope)->whereNotIn('status', ['converted', 'closed_lost'])->whereNotNull('next_followup_at')->where('next_followup_at', '<=', now()->endOfDay())->count()
            : 0;
        $intlFollowupsDue = $canViewIntl ? (clone $intlScope)->where('status', 'follow_up_due')->count() : 0;
        $campFollowupsDue = $canViewCamps ? (clone $campRegScope)->where('follow_up_status', 'follow_up_required')->count() : 0;

        $stats = [
            // 11 Core Main Dashboard Metrics (Real DB)
            'total_enquiries' => ($canViewCrm || $roleMode === 'marketing') ? (clone $inqScope)->count() : 0,
            'new_enquiries' => ($canViewCrm || $roleMode === 'marketing') ? (clone $inqScope)->where('status', 'new')->count() : 0,
            'pending_enquiries' => ($canViewCrm || $roleMode === 'marketing') ? (clone $inqScope)->whereIn('status', ['new', 'assigned', 'in_progress', 'awaiting_patient'])->count() : 0,
            'appointments_requested' => $canViewAppointments ? (clone $aptScope)->where('status', 'pending')->count() : 0,
            'confirmed_appointments' => $canViewAppointments ? (clone $aptScope)->whereIn('status', ['confirmed', 'checked_in'])->count() : 0,
            'today_appointments' => $canViewAppointments ? (clone $aptScope)->whereDate('appointment_date', $today)->count() : 0,
            'international_enquiries' => $canViewIntl ? (clone $intlScope)->count() : 0,
            'camp_registrations' => $campTotalRegs,
            'camp_attendance' => $campAttended,
            'camp_attendance_rate' => $campAttendanceRate,
            'followups_due' => $crmFollowupsDue + $intlFollowupsDue + $campFollowupsDue,

            // Auxiliary role metrics (Real DB)
            'pending_quotations' => $canViewIntl ? Quotation::whereIn('status', ['draft', 'pending_clinical_review', 'pending_approval'])->count() : 0,
            'published_services' => Service::publicVisible()->count(),
            'published_testimonials' => Testimonial::published()->count(),
            'published_pages' => CmsPage::published()->count(),
            'active_camps' => Camp::whereIn('status', ['published', 'registration_open', 'active'])
                ->when($assignedCampIds !== null, fn ($q) => $q->whereIn('id', $assignedCampIds ?: [-1]))
                ->count(),
        ];

        // Queues (Strictly Role-Scoped — Marketing NEVER gets patient rows!)
        $todayAppointments = $canViewAppointments
            ? (clone $aptScope)->with(['service', 'specialist', 'patient'])
                ->whereDate('appointment_date', $today)
                ->orderBy('appointment_time_slot')
                ->take(12)
                ->get()
            : collect();

        $recentInquiries = $canViewCrm
            ? (clone $inqScope)->with(['service', 'patient', 'assignee', 'assignedClinician'])
                ->latest()
                ->take(6)
                ->get()
            : collect();

        $assignedInternationalCases = $canViewIntl
            ? (clone $intlScope)->with(['patient', 'primaryService'])
                ->whereNotIn('status', ['closed'])
                ->latest()
                ->take(5)
                ->get()
            : collect();

        $assignedCamps = $canViewCamps
            ? Camp::withCount([
                'registrations' => fn ($q) => $q->where('status', '!=', 'cancelled'),
                'registrations as checked_in_count' => fn ($q) => $q->whereNotNull('checked_in_at'),
            ])
                ->when($assignedCampIds !== null, fn ($q) => $q->whereIn('id', $assignedCampIds ?: [-1]))
                ->latest('start_date')
                ->take(6)
                ->get()
            : collect();

        // Recent Activities (Real Audit Logs — strictly filtered for non-PHI safety on Marketing/Camp)
        $recentActivities = AuditLog::with('actor:id,name')
            ->when($since, fn ($q) => $q->where('created_at', '>=', $since))
            ->when($roleMode === 'marketing', fn ($q) => $q->whereIn('action', ['cms_page_updated', 'service_created', 'service_updated', 'category_created', 'camp_created', 'camp_poster_generated']))
            ->when($roleMode === 'camp_operator', fn ($q) => $q->whereIn('action', ['qr_scanned', 'camp_registered', 'camp_walkin_registered', 'offline_checkins_synced']))
            ->when($roleMode === 'doctor', fn ($q) => $q->where(fn ($sub) => $sub->where('actor_id', $user->id)->orWhereIn('action', ['screening_recorded', 'quotation_verified', 'international_clinician_reviewed', 'content_verified'])))
            ->latest('created_at')
            ->take(10)
            ->get();

        // Real DB Chart Datasets
        $statusBreakdown = $canViewAppointments
            ? (clone $aptScope)->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status')->all()
            : [];

        $enquiryChannels = ($canViewCrm || $roleMode === 'marketing')
            ? (clone $inqScope)->selectRaw("COALESCE(source_channel, 'website') as ch, count(*) as total")->groupBy('ch')->pluck('total', 'ch')->all()
            : [];

        $utmCampaigns = $roleMode === 'marketing'
            ? (clone $inqScope)->whereNotNull('utm_campaign')->where('utm_campaign', '!=', '')
                ->selectRaw('utm_campaign, count(*) as total')->groupBy('utm_campaign')->pluck('total', 'utm_campaign')->all()
            : [];

        $campCityStats = ($canViewCamps || $roleMode === 'marketing')
            ? CampRegistration::query()
                ->join('camps', 'camps.id', '=', 'camp_registrations.camp_id')
                ->where('camp_registrations.status', '!=', 'cancelled')
                ->when($since, fn ($q) => $q->where('camp_registrations.created_at', '>=', $since))
                ->when($assignedCampIds !== null, fn ($q) => $q->whereIn('camp_registrations.camp_id', $assignedCampIds ?: [-1]))
                ->selectRaw('camps.city, count(*) as total')
                ->groupBy('camps.city')
                ->pluck('total', 'camps.city')
                ->all()
            : [];

        $categoryBreakdown = ServiceCategory::withCount(['services' => fn ($q) => $q->publicVisible()])
            ->where('is_active', true)
            ->orderBy('display_order')
            ->get()
            ->pluck('services_count', 'title')
            ->all();

        // Filter dropdown options
        $filterCamps = ($canViewCamps || $roleMode === 'marketing')
            ? Camp::when($assignedCampIds !== null, fn ($q) => $q->whereIn('id', $assignedCampIds ?: [-1]))
                ->orderBy('start_date', 'desc')->get(['id', 'code', 'title'])
            : collect();
        $filterSpecialists = $canViewAppointments && $roleMode !== 'doctor'
            ? Specialist::where('is_active', true)->orderBy('name')->get(['id', 'name'])
            : collect();

        return view('admin.dashboard', compact(
            'roleMode',
            'range',
            'campFilter',
            'specialistFilter',
            'stats',
            'todayAppointments',
            'recentInquiries',
            'assignedInternationalCases',
            'assignedCamps',
            'recentActivities',
            'statusBreakdown',
            'enquiryChannels',
            'utmCampaigns',
            'campCityStats',
            'categoryBreakdown',
            'filterCamps',
            'filterSpecialists',
            'canViewAppointments',
            'canViewPhi',
            'canViewCrm',
            'canViewIntl',
            'canViewCamps'
        ));
    }
}
