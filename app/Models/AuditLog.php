<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use LogicException;

/**
 * Immutable, Append-Only, Tamper-Evident Security Audit Log.
 *
 * Updates and deletions are strictly blocked at the model layer.
 */
class AuditLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'actor_id', 'actor_role', 'action', 'subject_type', 'subject_id',
        'old_values_redacted', 'new_values_redacted',
        'ip_address', 'user_agent', 'previous_hash', 'record_hash', 'created_at',
    ];

    protected $casts = [
        'old_values_redacted' => 'array',
        'new_values_redacted' => 'array',
        'created_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new LogicException('Audit logs are immutable and cannot be modified.');
        });

        static::deleting(function (): void {
            throw new LogicException('Audit logs are immutable and cannot be deleted.');
        });
    }

    public function actor()
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
