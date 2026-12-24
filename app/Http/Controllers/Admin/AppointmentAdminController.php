<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Governance\AuditLogger;
use App\Domain\Governance\CsvSanitizer;
use App\Domain\Notifications\NotificationDispatchService;
use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Service;
use App\Models\Specialist;
use App\Services\AppointmentBookingService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class AppointmentAdminController extends Controller
{
    public function __construct(
        private readonly AppointmentBookingService $bookingService,
        private readonly NotificationDispatchService $notifications,
    ) {}

    public function index(Request $request)
    {
        $user = $request->user();
        $query = Appointment::with(['service', 'specialist', 'patient']);

        if ($user->hasAnyRole(['Doctor/Clinician', 'Doctor']) && ! $user->hasAnyRole(['Super Administrator', 'Super Admin', 'Receptionist', 'Clinic Staff / Receptionist', 'Appointment Coordinator'])) {
            $query->where('specialist_id', $user->specialist?->id ?? -1);
        }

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
                    ->orWhere('reference_no', 'like', "%{$search}%")
                    ->orWhereHas('patient', fn ($pq) => $pq->where('mrn', 'like', "%{$search}%")->orWhere('full_name', 'like', "%{$search}%"));
            });
        }

        $appointments = $query->orderBy('appointment_date', 'desc')
            ->orderBy('appointment_time_slot', 'asc')
            ->paginate(15)
            ->withQueryString();

        $specialists = Specialist::where('is_active', true)->orderBy('name')->get();
        $services = Service::publicVisible()->orderBy('title')->get();

        return view('admin.appointments.index', compact('appointments', 'specialists', 'services'));
    }

    public function storeWalkIn(Request $request)
    {
        $validated = $request->validate([
            'service_id' => 'required|exists:services,id',
            'specialist_id' => 'nullable|exists:specialists,id',
            'appointment_date' => 'required|date',
            'appointment_time_slot' => ['required', 'string', 'regex:/^(?:[01]\d|2[0-3]):[0-5]\d$/'],
            'patient_name' => 'required|string|max:150',
            'patient_phone' => 'required|string|max:30',
            'patient_email' => 'nullable|email|max:191',
            'booking_source' => 'nullable|in:reception,phone,whatsapp',
            'status' => 'nullable|in:pending,confirmed,checked_in',
            'patient_notes' => 'nullable|string|max:1000',
        ]);

        $validated['booking_source'] = $validated['booking_source'] ?? 'reception';
        $validated['status'] = $validated['status'] ?? 'confirmed';

        try {
            $result = $this->bookingService->createAppointment($validated, $request->user()->id);
            return back()->with('success', "Desk appointment {$result['appointment']->reference_no} created cleanly.");
        } catch (\Throwable $e) {
            return back()->withErrors(['appointment_time_slot' => $e->getMessage()])->withInput();
        }
    }

    public function updateStatus(Request $request, Appointment $appointment)
    {
        $this->authorize('update', $appointment);

        $request->validate([
            'status' => 'required|in:pending,confirmed,checked_in,in_progress,completed,cancelled,no_show,rescheduled',
            'cancellation_reason' => 'nullable|string|max:255',
        ]);

        $oldStatus = $appointment->status;
        $newStatus = $request->input('status');

        $updates = [
            'status' => $newStatus,
            'updated_by' => $request->user()->id,
        ];

        if ($newStatus === 'confirmed' && ! $appointment->confirmed_at) {
            $updates['confirmed_at'] = now();
            $updates['confirmed_by'] = $request->user()->id;
        }
        if ($newStatus === 'cancelled' && $request->filled('cancellation_reason')) {
            $updates['cancellation_reason'] = $request->input('cancellation_reason');
        }

        $appointment->update($updates);
        AuditLogger::record('appointment_status_changed', $appointment, ['status' => $oldStatus], ['status' => $newStatus]);

        if (in_array($newStatus, ['confirmed', 'rescheduled'], true)) {
            $tplCode = $newStatus === 'confirmed' ? 'appointment_confirmed' : 'appointment_rescheduled';
            $channels = array_filter([
                'email' => $appointment->displayPatientEmail(),
                'whatsapp' => $appointment->patient?->whatsapp_e164 ?: $appointment->patient?->phone_e164,
            ]);
            if (! empty($channels)) {
                $this->notifications->sendMultiChannel($tplCode, $channels, [
                    'patient_name' => $appointment->displayPatientName(),
                    'reference_no' => $appointment->reference_no,
                    'service_name' => $appointment->service?->title ?? 'Consultation',
                    'specialist_name' => $appointment->specialist?->name ?? 'Assigned Specialist',
                    'date' => Carbon::parse($appointment->appointment_date)->format('D, M d, Y'),
                    'time' => Carbon::parse($appointment->appointment_time_slot)->format('g:i A'),
                ], $appointment->patient, $appointment);
            }
        }

        return back()->with('success', "Appointment {$appointment->reference_no} updated to {$newStatus}.");
    }

    public function exportCsv(Request $request)
    {
        $this->authorize('export', Appointment::class);

        $query = Appointment::with(['service', 'specialist', 'patient']);

        if ($request->filled('date')) {
            $query->whereDate('appointment_date', $request->input('date'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('specialist_id')) {
            $query->where('specialist_id', $request->input('specialist_id'));
        }

        $appointments = $query->orderBy('appointment_date', 'asc')
            ->orderBy('appointment_time_slot', 'asc')
            ->get();

        AuditLogger::record('report_exported', null, null, [
            'type' => 'appointments_csv',
            'row_count' => $appointments->count(),
            'filters' => $request->only(['date', 'status', 'specialist_id']),
        ]);

        $filename = 'maxcare_appointments_' . date('Y-m-d_His') . '.csv';

        $headers = [
            'Content-type' => 'text/csv; charset=utf-8',
            'Content-Disposition' => "attachment; filename={$filename}",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        $callback = function () use ($appointments) {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['Ref Code', 'MRN', 'Patient Name', 'Phone', 'Email', 'Service', 'Specialist', 'Date', 'Time Slot', 'Status', 'Source'], ',', '"', '');

            foreach ($appointments as $apt) {
                fputcsv($file, CsvSanitizer::row([
                    $apt->reference_no,
                    $apt->patient?->mrn ?? 'N/A',
                    $apt->displayPatientName(),
                    $apt->displayPatientPhone(),
                    $apt->displayPatientEmail(),
                    $apt->service ? $apt->service->title : 'N/A',
                    $apt->specialist ? $apt->specialist->name : 'Unassigned',
                    $apt->appointment_date,
                    $apt->appointment_time_slot,
                    strtoupper($apt->status),
                    $apt->booking_source ?? 'web',
                ]), ',', '"', '');
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}
