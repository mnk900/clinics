<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Specialist;
use Illuminate\Http\Request;

class AppointmentAdminController extends Controller
{
    public function index(Request $request)
    {
        $query = Appointment::with(['service', 'specialist']);

        if ($request->filled('date')) {
            $query->whereDate('appointment_date', $request->input('date'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('specialist_id')) {
            $query->where('specialist_id', $request->input('specialist_id'));
        }

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('patient_name', 'like', "%{$search}%")
                  ->orWhere('patient_phone', 'like', "%{$search}%")
                  ->orWhere('reference_no', 'like', "%{$search}%");
            });
        }

        $appointments = $query->orderBy('appointment_date', 'desc')
            ->orderBy('appointment_time_slot', 'asc')
            ->paginate(15)
            ->withQueryString();

        $specialists = Specialist::where('is_active', true)->get();

        return view('admin.appointments.index', compact('appointments', 'specialists'));
    }

    public function updateStatus(Request $request, Appointment $appointment)
    {
        $request->validate([
            'status' => 'required|in:pending,confirmed,completed,cancelled,no_show'
        ]);

        $appointment->update(['status' => $request->input('status')]);

        return back()->with('success', "Appointment {$appointment->reference_no} updated to {$request->input('status')}.");
    }

    public function exportCsv(Request $request)
    {
        $query = Appointment::with(['service', 'specialist']);

        if ($request->filled('date')) {
            $query->whereDate('appointment_date', $request->input('date'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $appointments = $query->orderBy('appointment_date', 'asc')
            ->orderBy('appointment_time_slot', 'asc')
            ->get();

        $filename = 'maxcare_appointments_' . date('Y-m-d_His') . '.csv';

        $headers = [
            "Content-type" => "text/csv",
            "Content-Disposition" => "attachment; filename={$filename}",
            "Pragma" => "no-cache",
            "Cache-Control" => "must-revalidate, post-check=0, pre-check=0",
            "Expires" => "0"
        ];

        $callback = function () use ($appointments) {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['Ref Code', 'Patient Name', 'Phone', 'Email', 'Service', 'Specialist', 'Date', 'Time Slot', 'Status', 'Notes'], ',', '"', '');

            foreach ($appointments as $apt) {
                fputcsv($file, [
                    $apt->reference_no,
                    $apt->patient_name,
                    $apt->patient_phone,
                    $apt->patient_email,
                    $apt->service ? $apt->service->title : 'N/A',
                    $apt->specialist ? $apt->specialist->name : 'Unassigned',
                    $apt->appointment_date,
                    $apt->appointment_time_slot,
                    strtoupper($apt->status),
                    $apt->patient_notes
                ], ',', '"', '');
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}
