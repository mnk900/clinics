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

        return AuditLog::create([
            'actor_id' => $resolvedActorId,
            'actor_role' => $actorRole,
            'action' => $action,
            'subject_type' => $subject ? $subject::class : null,
            'subject_id' => $subject?->getKey(),
            'old_values_redacted' => $oldValues ? self::redact($oldValues) : null,
            'new_values_redacted' => $newValues ? self::redact($newValues) : null,
            'ip_address' => $request?->ip(),
            'user_agent' => $request ? substr((string) $request->userAgent(), 0, 500) : null,
            'created_at' => now(),
        ]);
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
