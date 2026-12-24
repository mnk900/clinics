<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\Specialist;
use App\Services\AppointmentBookingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;

class BookingController extends Controller
{
    public function __construct(
        protected AppointmentBookingService $bookingService
    ) {}

    public function index(Request $request)
    {
        $categories = ServiceCategory::with(['services' => function ($q) {
            $q->publicVisible()->with('specialists:id')->orderBy('display_order');
        }])
            ->where('is_active', true)
            ->orderBy('display_order')
            ->get()
            ->filter(fn ($c) => $c->services->isNotEmpty())
            ->values();

        $specialists = Specialist::with('services:id')
            ->where('is_active', true)
            ->orderBy('display_order')
            ->get();

        // Hydrate deep-link query params accurately
        $preselectedService = $request->filled('service_id')
            ? Service::with('category')->publicVisible()->find((int) $request->input('service_id'))
            : null;

        if (! $preselectedService && $request->filled('category')) {
            $cat = $categories->firstWhere('slug', $request->input('category'));
            $preselectedService = $cat?->services->first();
        }

        $preselectedSpecialist = $request->filled('specialist_id')
            ? $specialists->firstWhere('id', (int) $request->input('specialist_id'))
            : null;

        $preselectedDate = $request->filled('date') && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $request->input('date'))
            ? (string) $request->input('date')
            : now()->addDay()->toDateString();

        return view('booking.index', compact(
            'categories',
            'specialists',
            'preselectedService',
            'preselectedSpecialist',
            'preselectedDate'
        ));
    }

    public function availableSlots(Request $request)
    {
        $request->validate([
            'date' => 'required|date',
            'specialist_id' => 'nullable|exists:specialists,id',
            'service_id' => 'nullable|exists:services,id',
        ]);

        $result = $this->bookingService->getAvailableSlots(
            $request->input('date'),
            $request->filled('specialist_id') ? (int) $request->input('specialist_id') : null,
            $request->filled('service_id') ? (int) $request->input('service_id') : null
        );

        return response()->json($result);
    }

    public function store(Request $request)
    {
        // Honeypot check
        if ($request->filled('website_hp')) {
            return response()->json(['success' => false, 'message' => 'Invalid submission.'], 422);
        }

        $validated = $request->validate([
            'service_id' => 'required|exists:services,id',
            'specialist_id' => 'nullable|exists:specialists,id',
            'appointment_date' => 'required|date|after_or_equal:today',
            'appointment_time_slot' => ['required', 'string', 'regex:/^(?:[01]\d|2[0-3]):[0-5]\d$/'],
            'visit_type' => 'nullable|in:in_clinic,video_consultation,follow_up',
            'patient_name' => 'required|string|max:150',
            'patient_phone' => 'required|string|max:30',
            'patient_email' => 'required|email|max:191',
            'patient_notes' => 'nullable|string|max:1000',
            'consent_accepted' => 'accepted',
        ]);

        try {
            $result = $this->bookingService->createAppointment($validated);
            /** @var Appointment $appointment */
            $appointment = $result['appointment'];
            $whatsappUrl = $this->bookingService->buildWhatsAppUrl($appointment);
            $icsUrl = URL::temporarySignedRoute('booking.ics', now()->addDays(30), ['appointment' => $appointment->id]);

            return response()->json([
                'success' => true,
                'message' => 'Your priority appointment request has been recorded!',
                'appointment' => [
                    'reference_no' => $appointment->reference_no,
                    'mrn' => $appointment->patient?->mrn,
                    'patient_name' => $appointment->displayPatientName(),
                    'service_name' => $appointment->service?->title,
                    'specialist_name' => $appointment->specialist?->name ?? 'Next Available Specialist',
                    'date' => $appointment->appointment_date,
                    'time' => $appointment->appointment_time_slot,
                    'duration_minutes' => $appointment->duration_minutes,
                ],
                'qr_payload' => $result['qr_payload'],
                'ics_url' => $icsUrl,
                'whatsapp_url' => $whatsappUrl,
            ], 201);
        } catch (\RuntimeException $e) {
            return response()->json([
                'success' => false,
                'code' => 'SLOT_CONFLICT',
                'message' => $e->getMessage(),
            ], 409);
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    public function downloadIcs(Appointment $appointment)
    {
        $ics = $this->bookingService->buildIcsContent($appointment);

        return response($ics, 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="maxcare-' . $appointment->reference_no . '.ics"',
        ]);
    }
}
