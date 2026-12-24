<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'actor_id', 'actor_role', 'action', 'subject_type', 'subject_id',
        'old_values_redacted', 'new_values_redacted',
        'ip_address', 'user_agent', 'created_at',
    ];

    protected $casts = [
        'old_values_redacted' => 'array',
        'new_values_redacted' => 'array',
        'created_at' => 'datetime',
    ];

    public function actor()
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
