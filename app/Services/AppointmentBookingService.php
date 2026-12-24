<?php

namespace App\Services;

use App\Domain\CheckIn\QrTokenService;
use App\Domain\Governance\AuditLogger;
use App\Domain\Identity\PatientIdentityService;
use App\Domain\Notifications\NotificationDispatchService;
use App\Models\Appointment;
use App\Models\BlockedSlot;
use App\Models\Branch;
use App\Models\ClinicHour;
use App\Models\ClinicSetting;
use App\Models\Service;
use App\Models\Specialist;
use App\Models\SpecialistSchedule;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

class AppointmentBookingService
{
    public function __construct(
        private readonly PatientIdentityService $patientIdentity,
        private readonly QrTokenService $qrTokens,
        private readonly NotificationDispatchService $notifications,
    ) {}

    /**
     * Compute real-time duration-aware available 30-min start slots from clinic_hours,
     * specialist_schedules, blocked_slots, active appointments, and same-day cutoff.
     */
    public function getAvailableSlots(
        string $dateString,
        ?int $specialistId = null,
        ?int $serviceId = null,
        ?int $branchId = null
    ): array {
        $date = Carbon::parse($dateString)->startOfDay();
        $branch = $branchId ? Branch::find($branchId) : Branch::defaultBranch();
        $dayOfWeek = $date->dayOfWeek; // 0 = Sunday .. 5 = Friday .. 6 = Saturday

        $clinicHour = ClinicHour::query()
            ->when($branch, fn ($q) => $q->where('branch_id', $branch->id))
            ->where('day_of_week', $dayOfWeek)
            ->first()
            ?? ClinicHour::where('day_of_week', $dayOfWeek)->first();

        $summary = ClinicHour::summary($branch?->id);

        if ($clinicHour && $clinicHour->is_closed) {
            return [
                'available' => false,
                'reason' => "Clinic is closed on {$clinicHour->dayName()}s. Operational hours: {$summary['open_summary']}.",
                'clinic_hours' => null,
                'duration_minutes' => 30,
                'slots' => [],
            ];
        }

        $openStr = $clinicHour?->open_time ?? '10:00:00';
        $closeStr = $clinicHour?->close_time ?? '22:00:00';

        // Narrow window if specialist has a custom schedule for that day
        if ($specialistId) {
            $specSched = SpecialistSchedule::where('specialist_id', $specialistId)
                ->where('day_of_week', $dayOfWeek)
                ->first();
            if ($specSched && ! $specSched->is_active) {
                return [
                    'available' => false,
                    'reason' => 'Selected specialist is not scheduled on ' . ClinicHour::DAY_NAMES[$dayOfWeek] . 's.',
                    'clinic_hours' => null,
                    'duration_minutes' => 30,
                    'slots' => [],
                ];
            }
            if ($specSched && $specSched->is_active) {
                if ($specSched->start_time > $openStr) {
                    $openStr = $specSched->start_time;
                }
                if ($specSched->end_time < $closeStr) {
                    $closeStr = $specSched->end_time;
                }
            }
        }

        $service = $serviceId ? Service::find($serviceId) : null;
        $durationMinutes = max(15, (int) ($service?->duration_minutes ?? 30));
        $bufferMinutes = max(0, (int) ($service?->buffer_minutes ?? 0));
        $totalBlockMinutes = $durationMinutes + $bufferMinutes;

        $windowStart = Carbon::parse($date->toDateString() . ' ' . $openStr);
        $windowEnd = Carbon::parse($date->toDateString() . ' ' . $closeStr);

        // Fetch active overlapping appointments for that date
        $existingAppointments = Appointment::query()
            ->whereDate('appointment_date', $date->toDateString())
            ->whereIn('status', ['pending', 'confirmed', 'checked_in', 'in_progress'])
            ->when($specialistId, function ($q) use ($specialistId) {
                $q->where(function ($sub) use ($specialistId) {
                    $sub->where('specialist_id', $specialistId)->orWhereNull('specialist_id');
                });
            })
            ->get();

        // Fetch blocked slots
        $blockedSlots = BlockedSlot::query()
            ->whereDate('date', $date->toDateString())
            ->when($specialistId, function ($q) use ($specialistId) {
                $q->where(function ($sub) use ($specialistId) {
                    $sub->where('specialist_id', $specialistId)->orWhereNull('specialist_id');
                });
            })
            ->get();

        $nowCutoff = now()->addMinutes(30);
        $isToday = $date->isSameDay(now());
        $isPastDate = $date->lt(now()->startOfDay());

        $slots = [];
        $cursor = $windowStart->copy();

        while ($cursor->copy()->addMinutes($totalBlockMinutes)->lte($windowEnd)) {
            $slotStart = $cursor->copy();
            $slotEnd = $cursor->copy()->addMinutes($totalBlockMinutes);

            $isAvailable = ! $isPastDate;

            if ($isAvailable && $isToday && $slotStart->lt($nowCutoff)) {
                $isAvailable = false;
            }

            if ($isAvailable) {
                foreach ($existingAppointments as $apt) {
                    $aptStartStr = $apt->start_time ?: ($apt->appointment_time_slot . ':00');
                    $aptStart = Carbon::parse($date->toDateString() . ' ' . $aptStartStr);
                    $aptEnd = $apt->end_time
                        ? Carbon::parse($date->toDateString() . ' ' . $apt->end_time)
                        : $aptStart->copy()->addMinutes((int) ($apt->duration_minutes ?: 30));

                    if ($slotStart->lt($aptEnd) && $slotEnd->gt($aptStart)) {
                        $isAvailable = false;
                        break;
                    }
                }
            }

            if ($isAvailable) {
                foreach ($blockedSlots as $bSlot) {
                    $bStart = Carbon::parse($date->toDateString() . ' ' . $bSlot->start_time);
                    $bEnd = Carbon::parse($date->toDateString() . ' ' . $bSlot->end_time);
                    if ($slotStart->lt($bEnd) && $slotEnd->gt($bStart)) {
                        $isAvailable = false;
                        break;
                    }
                }
            }

            $slots[] = [
                'value' => $slotStart->format('H:i'),
                'start_time' => $slotStart->format('H:i'),
                'end_time' => $slotEnd->format('H:i'),
                'label' => $slotStart->format('g:i A'),
                'is_available' => $isAvailable,
            ];

            $cursor->addMinutes(30);
        }

        return [
            'available' => true,
            'reason' => null,
            'clinic_hours' => [
                'open' => $windowStart->format('H:i'),
                'close' => $windowEnd->format('H:i'),
            ],
            'duration_minutes' => $durationMinutes,
            'slots' => $slots,
        ];
    }

    /**
     * Concurrency-safe appointment creation with full availability re-verification inside a DB transaction.
     */
    public function createAppointment(array $data, ?int $actorId = null): array
    {
        $date = Carbon::parse($data['appointment_date'])->startOfDay();
        $slotStr = trim((string) $data['appointment_time_slot']);

        if (! preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $slotStr)) {
            throw new InvalidArgumentException('Invalid appointment time slot format. Expected HH:MM.');
        }

        $service = Service::findOrFail($data['service_id']);
        $specialistId = ! empty($data['specialist_id']) ? (int) $data['specialist_id'] : null;
        $branch = ! empty($data['branch_id']) ? Branch::find($data['branch_id']) : Branch::defaultBranch();

        return DB::transaction(function () use ($data, $date, $slotStr, $service, $specialistId, $branch, $actorId) {
            // Acquire row-level lock on active appointments for this date to prevent race conditions
            Appointment::whereDate('appointment_date', $date->toDateString())
                ->whereIn('status', ['pending', 'confirmed', 'checked_in', 'in_progress'])
                ->lockForUpdate()
                ->get();

            $availability = $this->getAvailableSlots(
                $date->toDateString(),
                $specialistId,
                $service->id,
                $branch?->id
            );

            if (! $availability['available']) {
                throw new InvalidArgumentException($availability['reason'] ?? 'Clinic is closed on the selected date.');
            }

            $matchedSlot = collect($availability['slots'])->firstWhere('value', $slotStr);
            if (! $matchedSlot || ! $matchedSlot['is_available']) {
                throw new RuntimeException('The selected time slot is no longer available. Please pick another time.');
            }

            // Resolve canonical Patient record (zero duplicate personal info)
            $patient = $this->patientIdentity->resolveOrCreate([
                'full_name' => $data['patient_name'],
                'phone' => $data['patient_phone'],
                'email' => $data['patient_email'] ?? null,
                'patient_type' => ($data['booking_source'] ?? 'web') === 'international' ? 'international' : 'local',
            ], $actorId);

            $consent = null;
            if (! empty($data['consent_accepted']) || empty($actorId)) {
                $consent = $this->patientIdentity->recordConsent(
                    $patient,
                    'appointment_booking',
                    (string) ($data['policy_version'] ?? '2026.1'),
                    Appointment::class
                );
            }

            do {
                $refCode = 'MCC-' . $date->format('Ymd') . '-' . strtoupper(Str::random(4));
            } while (Appointment::withTrashed()->where('reference_no', $refCode)->exists());

            $duration = max(15, (int) ($service->duration_minutes ?: 30));
            $startTime = $slotStr . ':00';
            $endTime = Carbon::parse($date->toDateString() . ' ' . $startTime)->addMinutes($duration)->format('H:i:s');

            $appointment = Appointment::create([
                'reference_no' => $refCode,
                'branch_id' => $branch?->id,
                'patient_id' => $patient->id,
                'specialist_id' => $specialistId,
                'service_id' => $service->id,
                'international_case_id' => $data['international_case_id'] ?? null,
                'rescheduled_from_id' => $data['rescheduled_from_id'] ?? null,
                'patient_consent_id' => $consent?->id,
                'patient_name' => $patient->full_name,
                'patient_phone' => $patient->phone_e164 ?? $data['patient_phone'],
                'patient_email' => $patient->email ?? ($data['patient_email'] ?? ''),
                'appointment_date' => $date->toDateString(),
                'appointment_time_slot' => $slotStr,
                'start_time' => $startTime,
                'end_time' => $endTime,
                'duration_minutes' => $duration,
                'visit_type' => $data['visit_type'] ?? 'in_clinic',
                'booking_source' => $data['booking_source'] ?? 'web',
                'patient_notes_enc' => $data['patient_notes'] ?? null,
                'internal_notes_enc' => $data['internal_notes'] ?? null,
                'status' => $data['status'] ?? 'pending',
                'created_by' => $actorId,
            ]);

            if ($consent) {
                $consent->update(['context_id' => $appointment->id]);
            }

            // Issue tamper-proof signed QR Check-In Pass (valid until appointment date + 24h)
            $qrIssued = $this->qrTokens->issue(
                'appointment',
                $appointment->id,
                $date->copy()->endOfDay()->addDay()
            );

            AuditLogger::record('appointment_created', $appointment, null, [
                'reference_no' => $appointment->reference_no,
                'patient_mrn' => $patient->mrn,
                'service_id' => $service->id,
                'date' => $appointment->appointment_date,
                'slot' => $slotStr,
            ], $actorId);

            // Dispatch queued/logged email confirmation (no PHI notes included!)
            if ($patient->email) {
                $this->notifications->send('appointment_received', $patient->email, [
                    'patient_name' => $patient->full_name,
                    'reference_no' => $appointment->reference_no,
                    'service_name' => $service->title,
                    'date' => $date->format('D, M d, Y'),
                    'time' => Carbon::parse($startTime)->format('g:i A'),
                    'fallback_body' => "Dear {$patient->full_name}, your appointment request ({$appointment->reference_no}) for {$service->title} on {$date->format('D, M d, Y')} at " . Carbon::parse($startTime)->format('g:i A') . ' has been recorded at Maxcare Clinics Rawalpindi.',
                ], $patient, $appointment);
            }

            return [
                'appointment' => $appointment->load(['service', 'specialist', 'patient']),
                'qr_payload' => $qrIssued['payload'],
            ];
        });
    }

    /**
     * Build clean E.164 WhatsApp click-to-chat URL (fixes double ++ and space bugs).
     */
    public function buildWhatsAppUrl(Appointment $appointment): string
    {
        $digits = ClinicSetting::whatsappDigits();

        $serviceName = $appointment->service?->title ?? 'Priority Medical Service';
        $doctorName = $appointment->specialist?->name ?? 'Next Available Specialist';
        $formattedDate = Carbon::parse($appointment->appointment_date)->format('D, M d, Y');
        $formattedTime = Carbon::parse($appointment->appointment_time_slot)->format('g:i A');

        $message = "Hello Maxcare Clinics!\n\n"
            . "I would like to confirm my Priority Appointment:\n"
            . "Ref No: {$appointment->reference_no}\n"
            . "Patient: {$appointment->displayPatientName()}\n"
            . "Phone: {$appointment->displayPatientPhone()}\n"
            . "Treatment: {$serviceName}\n"
            . "Doctor: {$doctorName}\n"
            . "Date: {$formattedDate}\n"
            . "Time: {$formattedTime}\n\n"
            . 'Location: Chandni Chowk, Satellite Town, Rawalpindi.';

        return "https://wa.me/{$digits}?text=" . rawurlencode($message);
    }

    /**
     * Generate RFC 5545 iCalendar (.ics) invite for patient download.
     */
    public function buildIcsContent(Appointment $appointment): string
    {
        $start = Carbon::parse($appointment->appointment_date . ' ' . ($appointment->start_time ?: $appointment->appointment_time_slot . ':00'), 'Asia/Karachi')->utc();
        $end = $start->copy()->addMinutes((int) ($appointment->duration_minutes ?: 30));
        $serviceName = $appointment->service?->title ?? 'Consultation';
        $doctorName = $appointment->specialist?->name ?? 'Maxcare Specialist';
        $address = ClinicSetting::getValue('address_street', 'Plot #153B, 4th Road, Satellite Town, Chandni Chowk, Rawalpindi');

        return implode("\r\n", [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//Maxcare Clinics//Appointment System//EN',
            'BEGIN:VEVENT',
            'UID:' . $appointment->reference_no . '@maxcareclinics.pk',
            'DTSTAMP:' . now()->utc()->format('Ymd\THis\Z'),
            'DTSTART:' . $start->format('Ymd\THis\Z'),
            'DTEND:' . $end->format('Ymd\THis\Z'),
            'SUMMARY:Maxcare Clinics — ' . $serviceName,
            'DESCRIPTION:Ref: ' . $appointment->reference_no . '\\nSpecialist: ' . $doctorName,
            'LOCATION:' . str_replace(["\r", "\n"], ' ', $address),
            'END:VEVENT',
            'END:VCALENDAR',
            '',
        ]);
    }
}
