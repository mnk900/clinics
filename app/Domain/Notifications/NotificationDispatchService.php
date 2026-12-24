<?php

namespace App\Domain\Notifications;

use App\Models\ClinicSetting;
use App\Models\NotificationLog;
use App\Models\NotificationTemplate;
use App\Models\Patient;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Reusable Multi-Channel Notification Service (Email, WhatsApp, SMS) with Delivery Status Logging
 * and Strict Medical PHI Redaction for Ordinary Messaging Channels.
 */
class NotificationDispatchService
{
    public const SUPPORTED_CHANNELS = ['email', 'whatsapp', 'sms'];

    /**
     * Sensitive clinical/PHI keys strictly prohibited from appearing in ordinary Email, WhatsApp, or SMS payloads.
     */
    private const BLOCKED_PHI_KEYS = [
        'medical_history',
        'medical_history_enc',
        'allergies',
        'allergies_enc',
        'diagnosis',
        'clinical_notes',
        'clinical_summary',
        'clinical_summary_enc',
        'screening_notes',
        'screening_notes_enc',
        'symptoms',
        'patient_notes',
        'patient_notes_enc',
        'prescription',
        'lab_results',
        'treatment_notes',
    ];

    public function isChannelEnabled(string $channel): bool
    {
        $settingKey = match ($channel) {
            'email' => 'notif_email_enabled',
            'whatsapp' => 'notif_whatsapp_enabled',
            'sms' => 'notif_sms_enabled',
            default => null,
        };

        if ($settingKey !== null) {
            $settingVal = ClinicSetting::getValue($settingKey);
            if ($settingVal !== null) {
                return in_array(strtolower($settingVal), ['1', 'true', 'yes', 'on'], true);
            }
        }

        return match ($channel) {
            'whatsapp' => (bool) config('services.whatsapp.enabled', true),
            'sms' => (bool) config('services.sms.enabled', true),
            default => true,
        };
    }

    /**
     * Dispatch a templated notification over Email, WhatsApp, or SMS and persist masked delivery status.
     */
    public function send(
        string $templateCode,
        string $recipient,
        array $variables = [],
        ?Patient $patient = null,
        ?Model $notifiable = null,
        ?string $channelOverride = null
    ): NotificationLog {
        $template = NotificationTemplate::where('code', $templateCode)->where('is_active', true)->first();
        $channel = $channelOverride
            ?? $template?->channel
            ?? (str_contains($recipient, '@') ? 'email' : 'whatsapp');

        if (! in_array($channel, self::SUPPORTED_CHANNELS, true)) {
            $channel = 'email';
        }

        // Enforce strict PHI hygiene: strip sensitive medical keys & phrases before rendering
        $safeVars = $this->sanitizeVariables($variables);
        $subject = $this->stripSensitiveMedicalText(
            $this->interpolate($template?->subject ?? 'Maxcare Clinics Notification', $safeVars)
        );
        $body = $this->stripSensitiveMedicalText(
            $this->interpolate($template?->body_template ?? ($safeVars['fallback_body'] ?? 'Notification from Maxcare Clinics.'), $safeVars)
        );

        $log = NotificationLog::create([
            'template_id' => $template?->id,
            'patient_id' => $patient?->id,
            'notifiable_type' => $notifiable ? $notifiable::class : null,
            'notifiable_id' => $notifiable?->getKey(),
            'channel' => $channel,
            'recipient_masked' => $this->maskRecipient($recipient),
            'status' => 'queued',
        ]);

        if (! $this->isChannelEnabled($channel)) {
            $log->update([
                'status' => 'skipped_disabled',
                'error_message' => "Channel '{$channel}' is disabled in clinic notification settings.",
            ]);

            return $log;
        }

        try {
            $providerId = match ($channel) {
                'email' => $this->dispatchEmail($recipient, $subject, $body),
                'whatsapp' => $this->dispatchWhatsApp($recipient, $subject, $body, $templateCode),
                'sms' => $this->dispatchSms($recipient, $body, $templateCode),
            };

            $log->update([
                'status' => 'sent',
                'provider_message_id' => $providerId,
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

    /**
     * Dispatch across all provided channel => recipient pairs (e.g. ['email' => '...', 'whatsapp' => '+92...']).
     *
     * @param  array<string, string|null>  $channels
     * @return array<string, NotificationLog>
     */
    public function sendMultiChannel(
        string $templateCode,
        array $channels,
        array $variables = [],
        ?Patient $patient = null,
        ?Model $notifiable = null
    ): array {
        $logs = [];
        foreach ($channels as $channel => $recipient) {
            if (! $recipient || ! in_array($channel, self::SUPPORTED_CHANNELS, true)) {
                continue;
            }
            $logs[$channel] = $this->send($templateCode, $recipient, $variables, $patient, $notifiable, $channel);
        }

        return $logs;
    }

    private function dispatchEmail(string $recipient, string $subject, string $body): string
    {
        if (! filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
            throw new \InvalidArgumentException('Invalid email recipient address.');
        }

        Mail::raw($body, function ($message) use ($recipient, $subject) {
            $message->to($recipient)->subject($subject);
        });

        return 'mail-' . bin2hex(random_bytes(6));
    }

    private function dispatchWhatsApp(string $recipient, string $subject, string $body, string $templateCode): string
    {
        $digits = preg_replace('/\D+/', '', $recipient) ?? '';
        if (strlen($digits) < 8) {
            throw new \InvalidArgumentException('Invalid WhatsApp recipient number.');
        }

        $phoneNumberId = (string) config('services.whatsapp.phone_number_id', '');
        $accessToken = (string) config('services.whatsapp.access_token', '');
        $apiUrl = rtrim((string) config('services.whatsapp.api_url', 'https://graph.facebook.com/v20.0'), '/');

        if ($phoneNumberId !== '' && $accessToken !== '') {
            $response = Http::withToken($accessToken)
                ->timeout(8)
                ->post("{$apiUrl}/{$phoneNumberId}/messages", [
                    'messaging_product' => 'whatsapp',
                    'to' => $digits,
                    'type' => 'text',
                    'text' => ['body' => $body],
                ]);

            if (! $response->successful()) {
                throw new \RuntimeException('WhatsApp API HTTP ' . $response->status());
            }

            return (string) ($response->json('messages.0.id') ?? ('wa-' . bin2hex(random_bytes(6))));
        }

        // Safe configured-log fallback when live WhatsApp Cloud API credentials are not set
        Log::info("[Maxcare:whatsapp] To {$this->maskRecipient($recipient)} | {$subject}", ['template' => $templateCode]);

        return 'wa-log-' . bin2hex(random_bytes(6));
    }

    private function dispatchSms(string $recipient, string $body, string $templateCode): string
    {
        $digits = preg_replace('/\D+/', '', $recipient) ?? '';
        if (strlen($digits) < 8) {
            throw new \InvalidArgumentException('Invalid SMS recipient number.');
        }

        $gatewayUrl = (string) config('services.sms.gateway_url', '');
        $apiKey = (string) config('services.sms.api_key', '');
        $senderId = (string) config('services.sms.sender_id', 'MAXCARE');

        if ($gatewayUrl !== '' && $apiKey !== '') {
            $response = Http::withToken($apiKey)
                ->timeout(8)
                ->post($gatewayUrl, [
                    'sender' => $senderId,
                    'to' => $digits,
                    'message' => substr($body, 0, 480),
                ]);

            if (! $response->successful()) {
                throw new \RuntimeException('SMS Gateway HTTP ' . $response->status());
            }

            return (string) ($response->json('message_id') ?? ('sms-' . bin2hex(random_bytes(6))));
        }

        Log::info("[Maxcare:sms] To {$this->maskRecipient($recipient)}", ['template' => $templateCode]);

        return 'sms-log-' . bin2hex(random_bytes(6));
    }

    /**
     * Strip sensitive clinical/medical keys so ordinary messages never expose PHI.
     *
     * @param  array<string, mixed>  $variables
     * @return array<string, string>
     */
    public function sanitizeVariables(array $variables): array
    {
        $clean = [];
        foreach ($variables as $key => $val) {
            $lower = strtolower((string) $key);
            if (in_array($lower, self::BLOCKED_PHI_KEYS, true)) {
                $clean[$key] = '[Confidential — Discuss in Clinic]';
                continue;
            }
            $clean[$key] = is_scalar($val) ? (string) $val : '';
        }

        return $clean;
    }

    /**
     * Remove any accidental clinical field markers from plain-text messages.
     */
    public function stripSensitiveMedicalText(string $text): string
    {
        return preg_replace(
            '/\b(diagnosis|medical history|allergies|clinical notes|lab results)\s*:\s*[^\r\n]+/i',
            '$1: [Available securely in-clinic]',
            $text
        ) ?? $text;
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
