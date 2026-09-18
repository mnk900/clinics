<?php

namespace App\Http\Controllers;

use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\Specialist;
use App\Services\AppointmentBookingService;
use Illuminate\Http\Request;

class BookingController extends Controller
{
    protected $bookingService;

    public function __construct(AppointmentBookingService $bookingService)
    {
        $this->bookingService = $bookingService;
    }

    public function index()
    {
        $categories = ServiceCategory::with(['services' => function ($q) {
            $q->where('is_active', true);
        }])->where('is_active', true)->get();
        $specialists = Specialist::where('is_active', true)->get();
        return view('booking.index', compact('categories', 'specialists'));
    }

    public function availableSlots(Request $request)
    {
        $request->validate([
            'date' => 'required|date',
            'specialist_id' => 'nullable|exists:specialists,id'
        ]);

        $result = $this->bookingService->getAvailableSlots(
            $request->input('date'),
            $request->input('specialist_id') ? (int) $request->input('specialist_id') : null
        );

        return response()->json($result);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'service_id' => 'required|exists:services,id',
            'specialist_id' => 'nullable|exists:specialists,id',
            'appointment_date' => 'required|date|after_or_equal:today',
            'appointment_time_slot' => 'required|string',
            'patient_name' => 'required|string|max:255',
            'patient_phone' => 'required|string|max:50',
            'patient_email' => 'required|email|max:255',
            'patient_notes' => 'nullable|string|max:1000',
        ]);

        try {
            $appointment = $this->bookingService->createAppointment($validated);
            $whatsappUrl = $this->bookingService->buildWhatsAppUrl($appointment);

            return response()->json([
                'success' => true,
                'message' => 'Your priority appointment request has been recorded!',
                'appointment' => [
                    'reference_no' => $appointment->reference_no,
                    'patient_name' => $appointment->patient_name,
                    'date' => $appointment->appointment_date,
                    'time' => $appointment->appointment_time_slot,
                ],
                'whatsapp_url' => $whatsappUrl
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 422);
        }
    }
}
