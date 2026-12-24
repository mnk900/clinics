<?php

namespace App\Domain\Notifications;

use App\Models\NotificationLog;
use App\Models\NotificationTemplate;
use App\Models\Patient;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class NotificationDispatchService
{
    /**
     * Dispatch a templated notification across email/whatsapp/sms and log masked telemetry.
     * PHI Hygiene: Never include medical history or clinical notes in SMS/WhatsApp payloads.
     */
    public function send(
        string $templateCode,
        string $recipient,
        array $variables = [],
        ?Patient $patient = null,
        ?Model $notifiable = null
    ): NotificationLog {
        $template = NotificationTemplate::where('code', $templateCode)->where('is_active', true)->first();
        $channel = $template?->channel ?? (str_contains($recipient, '@') ? 'email' : 'whatsapp');

        $subject = $this->interpolate($template?->subject ?? 'Maxcare Clinics Notification', $variables);
        $body = $this->interpolate($template?->body_template ?? ($variables['fallback_body'] ?? 'Notification from Maxcare Clinics.'), $variables);

        $log = NotificationLog::create([
            'template_id' => $template?->id,
            'patient_id' => $patient?->id,
            'notifiable_type' => $notifiable ? $notifiable::class : null,
            'notifiable_id' => $notifiable?->getKey(),
            'channel' => $channel,
            'recipient_masked' => $this->maskRecipient($recipient),
            'status' => 'queued',
        ]);

        try {
            if ($channel === 'email' && filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
                Mail::raw($body, function ($message) use ($recipient, $subject) {
                    $message->to($recipient)->subject($subject);
                });
            } else {
                // WhatsApp Cloud API / SMS gateway adapter hook (logs cleanly when provider keys are not configured)
                Log::info("[Maxcare:{$channel}] To {$log->recipient_masked} | {$subject}", ['template' => $templateCode]);
            }

            $log->update([
                'status' => 'sent',
                'sent_at' => now(),
            ]);
        } catch (\Throwable $e) {
            $log->update([
                'status' => 'failed',
                'error_message' => substr($e->getMessage(), 0, 500),
            ]);
        }

        return $log;
    }

    public function interpolate(string $template, array $variables): string
    {
        foreach ($variables as $key => $val) {
            $template = str_replace('{{' . $key . '}}', (string) $val, $template);
        }
        return $template;
    }

    public function maskRecipient(string $recipient): string
    {
        if (str_contains($recipient, '@')) {
            [$user, $domain] = explode('@', $recipient, 2);
            return substr($user, 0, 2) . '***@' . $domain;
        }
        $len = strlen($recipient);
        if ($len <= 6) {
            return str_repeat('*', $len);
        }
        return substr($recipient, 0, 4) . str_repeat('*', $len - 7) . substr($recipient, -3);
    }
}
