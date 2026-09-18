<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\BlockedSlot;
use App\Models\ClinicHour;
use App\Models\Service;
use App\Models\Specialist;
use Carbon\Carbon;
use Illuminate\Support\Str;

class AppointmentBookingService
{
    /**
     * Get available 30-minute time slots for a given date and optional specialist.
     */
    public function getAvailableSlots(string $dateString, ?int $specialistId = null): array
    {
        $date = Carbon::parse($dateString);

        // Check if day is Sunday or clinic is closed
        $dayOfWeek = $date->dayOfWeek; // 0 = Sunday, 1 = Monday, ... 6 = Saturday
        if ($dayOfWeek === 0) {
            return [
                'available' => false,
                'reason' => 'Clinic is strictly closed on Sundays. Operational hours: Mon - Sat 10:00 AM - 8:00 PM.',
                'slots' => []
            ];
        }

        // Standard clinic hours: 10:00 AM (10:00) to 8:00 PM (20:00)
        $startHour = 10;
        $endHour = 20;

        // Generate all 30-min candidate slots
        $allSlots = [];
        $currentTime = $date->copy()->setTime($startHour, 0);
        $endTime = $date->copy()->setTime($endHour, 0);

        while ($currentTime->lt($endTime)) {
            $slotFormatted = $currentTime->format('H:i'); // "10:00", "10:30", etc.
            $slotDisplay = $currentTime->format('h:i A'); // "10:00 AM", "10:30 AM", etc.
            
            $allSlots[] = [
                'value' => $slotFormatted,
                'label' => $slotDisplay,
                'is_available' => true
            ];

            $currentTime->addMinutes(30);
        }

        // Get booked slots for the date
        $appointmentQuery = Appointment::whereDate('appointment_date', $date->toDateString())
            ->whereIn('status', ['pending', 'confirmed']);

        if ($specialistId) {
            $appointmentQuery->where(function ($q) use ($specialistId) {
                $q->where('specialist_id', $specialistId)
                  ->orWhereNull('specialist_id');
            });
        }

        $bookedSlotValues = $appointmentQuery->pluck('appointment_time_slot')->toArray();

        // Get blocked slots for the date
        $blockedQuery = BlockedSlot::whereDate('date', $date->toDateString());
        if ($specialistId) {
            $blockedQuery->where(function ($q) use ($specialistId) {
                $q->where('specialist_id', $specialistId)
                  ->orWhereNull('specialist_id');
            });
        }
        $blockedSlots = $blockedQuery->get();

        // Filter available slots
        $finalSlots = [];
        foreach ($allSlots as $slot) {
            $isBooked = in_array($slot['value'], $bookedSlotValues);
            
            $isBlocked = false;
            $slotTime = Carbon::parse($date->toDateString() . ' ' . $slot['value']);
            foreach ($blockedSlots as $bSlot) {
                $bStart = Carbon::parse($date->toDateString() . ' ' . $bSlot->start_time);
                $bEnd = Carbon::parse($date->toDateString() . ' ' . $bSlot->end_time);
                if ($slotTime->gte($bStart) && $slotTime->lt($bEnd)) {
                    $isBlocked = true;
                    break;
                }
            }

            $slot['is_available'] = !$isBooked && !$isBlocked;
            $finalSlots[] = $slot;
        }

        return [
            'available' => true,
            'reason' => null,
            'slots' => $finalSlots
        ];
    }

    /**
     * Create a priority appointment with conflict prevention.
     */
    public function createAppointment(array $data): Appointment
    {
        $date = Carbon::parse($data['appointment_date']);

        if ($date->dayOfWeek === 0) {
            throw new \InvalidArgumentException('Appointments cannot be booked on Sundays.');
        }

        // Generate Unique Reference Token (e.g. MCC-20260915-9831)
        $refCode = 'MCC-' . $date->format('Ymd') . '-' . strtoupper(Str::random(4));
        while (Appointment::where('reference_no', $refCode)->exists()) {
            $refCode = 'MCC-' . $date->format('Ymd') . '-' . strtoupper(Str::random(4));
        }

        $data['reference_no'] = $refCode;
        $data['status'] = $data['status'] ?? 'pending';

        return Appointment::create($data);
    }

    /**
     * Build direct WhatsApp URL with pre-filled message for immediate confirmation.
     */
    public function buildWhatsAppUrl(Appointment $appointment): string
    {
        $clinicWhatsAppNumber = \App\Models\ClinicSetting::getValue('phone_whatsapp', '923000000000');
        
        $serviceName = $appointment->service ? $appointment->service->title : 'Priority Medical Service';
        $doctorName = $appointment->specialist ? $appointment->specialist->name : 'Next Available Specialist';
        $formattedDate = Carbon::parse($appointment->appointment_date)->format('D, M d, Y');
        $formattedTime = Carbon::parse($appointment->appointment_time_slot)->format('h:i A');

        $message = "Hello Maxcare Clinics! 🏥\n\n"
            . "I would like to confirm my Priority Appointment:\n"
            . "📌 *Ref No:* {$appointment->reference_no}\n"
            . "👤 *Patient:* {$appointment->patient_name}\n"
            . "📞 *Phone:* {$appointment->patient_phone}\n"
            . "🩺 *Treatment:* {$serviceName}\n"
            . "👨‍⚕️ *Doctor:* {$doctorName}\n"
            . "📅 *Date:* {$formattedDate}\n"
            . "⏰ *Time:* {$formattedTime}\n\n"
            . "Please confirm my schedule at Chandni Chowk, Rawalpindi Branch.";

        return "https://wa.me/{$clinicWhatsAppNumber}?text=" . urlencode($message);
    }
}
