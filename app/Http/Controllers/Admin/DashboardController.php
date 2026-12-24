<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Camp;
use App\Models\CampRegistration;
use App\Models\Inquiry;
use App\Models\InternationalCase;
use App\Models\Patient;
use App\Models\Quotation;
use App\Models\Service;
use App\Models\Specialist;
use Carbon\Carbon;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $today = Carbon::today()->toDateString();

        $canViewAppointments = $user->can('appointments.view');
        $canViewPhi = $user->can('patients.clinical_phi.view_edit');
        $canViewCrm = $user->can('crm.enquiries.view_followup');
        $canViewIntl = $user->can('international.cases.view_manage');
        $canViewCamps = $user->can('camps.registrations.view') || $user->can('camps.manage');

        $isDoctorOnly = $user->hasAnyRole(['Doctor/Clinician', 'Doctor'])
            && ! $user->hasAnyRole(['Super Administrator', 'Super Admin', 'Receptionist', 'Clinic Staff / Receptionist', 'Appointment Coordinator']);

        $aptScope = Appointment::query();
        if ($isDoctorOnly && $user->specialist) {
            $aptScope->where('specialist_id', $user->specialist->id);
        }

        $stats = [
            'total_appointments' => $canViewAppointments ? (clone $aptScope)->count() : Appointment::count(),
            'today_queue' => $canViewAppointments ? (clone $aptScope)->whereDate('appointment_date', $today)->count() : 0,
            'pending_count' => $canViewAppointments ? (clone $aptScope)->where('status', 'pending')->count() : 0,
            'confirmed_count' => $canViewAppointments ? (clone $aptScope)->whereIn('status', ['confirmed', 'checked_in'])->count() : 0,
            'completed_count' => $canViewAppointments ? (clone $aptScope)->where('status', 'completed')->count() : 0,
            'open_enquiries' => $canViewCrm ? Inquiry::whereIn('status', ['new', 'assigned', 'in_progress'])->count() : 0,
            'international_cases' => $canViewIntl ? InternationalCase::whereNotIn('status', ['closed'])->count() : 0,
            'pending_quotations' => $canViewIntl ? Quotation::whereIn('status', ['draft', 'pending_clinical_review', 'pending_approval'])->count() : 0,
            'active_camps' => $canViewCamps ? Camp::whereIn('status', ['published', 'registration_open', 'active'])->count() : 0,
            'camp_registrations' => $canViewCamps ? CampRegistration::count() : 0,
            'total_patients' => $user->can('patients.identity.view') ? Patient::count() : 0,
            'total_services' => Service::publicVisible()->count(),
            'total_specialists' => Specialist::where('is_active', true)->count(),
        ];

        $todayAppointments = $canViewAppointments
            ? (clone $aptScope)->with(['service', 'specialist', 'patient'])
                ->whereDate('appointment_date', $today)
                ->orderBy('appointment_time_slot')
                ->get()
            : collect();

        $recentInquiries = $canViewCrm
            ? Inquiry::with(['service', 'patient', 'assignee'])->latest()->take(5)->get()
            : collect();

        $statusBreakdown = $canViewAppointments
            ? (clone $aptScope)->selectRaw('status, count(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status')
                ->all()
            : [];

        $categoryBreakdown = \App\Models\ServiceCategory::withCount(['services' => fn ($q) => $q->publicVisible()])
            ->where('is_active', true)
            ->orderBy('display_order')
            ->get()
            ->pluck('services_count', 'title')
            ->all();

        return view('admin.dashboard', compact(
            'stats',
            'todayAppointments',
            'recentInquiries',
            'statusBreakdown',
            'categoryBreakdown',
            'canViewAppointments',
            'canViewPhi',
            'canViewCrm',
            'canViewIntl',
            'canViewCamps'
        ));
    }
}
