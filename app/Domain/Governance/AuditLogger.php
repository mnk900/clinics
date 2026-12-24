<?php

namespace App\Domain\Governance;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class AuditLogger
{
    private const REDACT_KEYS = [
        'password',
        'password_confirmation',
        'current_password',
        'new_password',
        'two_factor_secret',
        'two_factor_recovery_codes',
        'remember_token',
        'access_token_hash',
        'token',
        'medical_history_enc',
        'allergies_enc',
        'patient_notes_enc',
        'internal_notes_enc',
        'screening_notes_enc',
        'clinical_summary_enc',
        'summary_enc',
        'message_enc',
    ];

    public static function record(
        string $action,
        ?Model $subject = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?int $actorId = null
    ): AuditLog {
        $user = Auth::user();
        $resolvedActorId = $actorId ?? $user?->id;
        $actorRole = $user ? ($user->getRoleNames()->first() ?? 'authenticated') : 'guest';

        $request = request();
        $createdAt = now();
        $oldRedacted = $oldValues ? self::redact($oldValues) : null;
        $newRedacted = $newValues ? self::redact($newValues) : null;
        $ip = $request?->ip();
        $userAgent = $request ? substr((string) $request->userAgent(), 0, 500) : null;

        $previousHash = AuditLog::query()->latest('id')->value('record_hash') ?? str_repeat('0', 64);

        $recordHash = self::computeHash([
            'actor_id' => $resolvedActorId,
            'actor_role' => $actorRole,
            'action' => $action,
            'subject_type' => $subject ? $subject::class : null,
            'subject_id' => $subject?->getKey(),
            'old_values_redacted' => $oldRedacted,
            'new_values_redacted' => $newRedacted,
            'ip_address' => $ip,
            'created_at' => $createdAt->format('Y-m-d H:i:s'),
            'previous_hash' => $previousHash,
        ]);

        return AuditLog::create([
            'actor_id' => $resolvedActorId,
            'actor_role' => $actorRole,
            'action' => $action,
            'subject_type' => $subject ? $subject::class : null,
            'subject_id' => $subject?->getKey(),
            'old_values_redacted' => $oldRedacted,
            'new_values_redacted' => $newRedacted,
            'ip_address' => $ip,
            'user_agent' => $userAgent,
            'previous_hash' => $previousHash,
            'record_hash' => $recordHash,
            'created_at' => $createdAt,
        ]);
    }

    /**
     * Verify integrity of the SHA-256 hash chain across hash-chained audit records.
     *
     * @return array{valid: bool, checked: int, broken_id: int|null}
     */
    public static function verifyChain(): array
    {
        $logs = AuditLog::query()->whereNotNull('record_hash')->orderBy('id')->get();
        $expectedPrev = str_repeat('0', 64);
        $checked = 0;

        foreach ($logs as $index => $log) {
            // Allow first hash-chained entry after legacy pre-chain rows to start from its recorded previous_hash
            if ($index === 0 && $log->previous_hash) {
                $expectedPrev = $log->previous_hash;
            }

            if ($log->previous_hash !== $expectedPrev) {
                return ['valid' => false, 'checked' => $checked, 'broken_id' => $log->id];
            }

            $recomputed = self::computeHash([
                'actor_id' => $log->actor_id,
                'actor_role' => $log->actor_role,
                'action' => $log->action,
                'subject_type' => $log->subject_type,
                'subject_id' => $log->subject_id,
                'old_values_redacted' => $log->old_values_redacted,
                'new_values_redacted' => $log->new_values_redacted,
                'ip_address' => $log->ip_address,
                'created_at' => $log->created_at?->format('Y-m-d H:i:s'),
                'previous_hash' => $log->previous_hash,
            ]);

            if (! hash_equals((string) $log->record_hash, $recomputed)) {
                return ['valid' => false, 'checked' => $checked, 'broken_id' => $log->id];
            }

            $expectedPrev = $log->record_hash;
            $checked++;
        }

        return ['valid' => true, 'checked' => $checked, 'broken_id' => null];
    }

    private static function computeHash(array $payload): string
    {
        $secret = (string) config('app.key', 'maxcare-audit-integrity');

        return hash_hmac('sha256', json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), $secret);
    }

    public static function redact(array $data): array
    {
        $clean = [];
        foreach ($data as $key => $value) {
            if (in_array(strtolower((string) $key), self::REDACT_KEYS, true)) {
                $clean[$key] = '[REDACTED]';
            } elseif (is_array($value)) {
                $clean[$key] = self::redact($value);
            } else {
                $clean[$key] = is_string($value) && strlen($value) > 500
                    ? substr($value, 0, 500) . '…'
                    : $value;
            }
        }

        return $clean;
    }
}
