<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Inquiry;
use App\Models\Service;
use App\Models\Specialist;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        $today = Carbon::today()->toDateString();

        $stats = [
            'total_appointments' => Appointment::count(),
            'today_queue' => Appointment::whereDate('appointment_date', $today)->count(),
            'pending_count' => Appointment::where('status', 'pending')->count(),
            'confirmed_count' => Appointment::where('status', 'confirmed')->count(),
            'completed_count' => Appointment::where('status', 'completed')->count(),
            'total_inquiries' => Inquiry::where('status', 'new')->count(),
            'total_services' => Service::where('is_active', true)->count(),
            'total_specialists' => Specialist::where('is_active', true)->count(),
        ];

        $todayAppointments = Appointment::with(['service', 'specialist'])
            ->whereDate('appointment_date', $today)
            ->orderBy('appointment_time_slot')
            ->get();

        $recentInquiries = Inquiry::with('service')->latest()->take(5)->get();

        return view('admin.dashboard', compact('stats', 'todayAppointments', 'recentInquiries'));
    }
}
