<?php

namespace App\Console\Commands;

use App\Domain\Notifications\NotificationDispatchService;
use App\Models\Camp;
use App\Models\CampRegistration;
use App\Models\Inquiry;
use Illuminate\Console\Command;

class SendScheduledRemindersCommand extends Command
{
    protected $signature = 'maxcare:send-reminders {--dry-run : Preview counts without sending}';

    protected $description = 'Dispatch automated non-PHI camp reminders (24h prior) and due patient follow-up reminders.';

    public function handle(NotificationDispatchService $notifications): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $tomorrow = now()->addDay()->toDateString();

        // 1. Medical & Dental Camp Reminders (camps starting tomorrow)
        $campIds = Camp::whereDate('start_date', $tomorrow)
            ->whereIn('status', ['published', 'registration_open', 'active'])
            ->pluck('id');

        $campRegs = CampRegistration::with(['camp', 'patient'])
            ->whereIn('camp_id', $campIds)
            ->where('status', 'registered')
            ->get();

        $campSent = 0;
        foreach ($campRegs as $reg) {
            $recipient = $reg->patient?->whatsapp_e164 ?: $reg->patient?->phone_e164 ?: $reg->patient?->email;
            if (! $recipient) {
                continue;
            }
            if (! $dryRun) {
                $notifications->send('camp_reminder', $recipient, [
                    'patient_name' => $reg->patient?->full_name ?? 'Visitor',
                    'camp_title' => $reg->camp?->title ?? 'Maxcare Camp',
                    'camp_date' => $reg->camp?->start_date?->format('M d, Y') ?? $tomorrow,
                    'venue' => $reg->camp?->venue_name ?? '',
                    'city' => $reg->camp?->city ?? '',
                    'registration_no' => $reg->registration_no,
                ], $reg->patient, $reg);
            }
            $campSent++;
        }

        // 2. Patient Follow-Up Reminders (enquiries with next_followup_at today, zero clinical PHI included)
        $dueEnquiries = Inquiry::with('patient')
            ->whereNotIn('status', ['converted', 'closed_lost'])
            ->whereNotNull('next_followup_at')
            ->whereDate('next_followup_at', now()->toDateString())
            ->get();

        $followupSent = 0;
        foreach ($dueEnquiries as $inq) {
            $recipient = $inq->patient?->whatsapp_e164 ?: $inq->patient?->phone_e164 ?: $inq->patient?->email ?: $inq->email;
            if (! $recipient) {
                continue;
            }
            if (! $dryRun) {
                $notifications->send('followup_reminder', $recipient, [
                    'patient_name' => $inq->patient?->full_name ?? $inq->patient_name ?? 'Patient',
                    'reference_no' => $inq->reference_no ?? ('ENQ-' . $inq->id),
                ], $inq->patient, $inq);
            }
            $followupSent++;
        }

        $prefix = $dryRun ? '[DRY RUN] ' : '';
        $this->info("{$prefix}Dispatched {$campSent} camp reminder(s) and {$followupSent} follow-up reminder(s).");

        return self::SUCCESS;
    }
}
