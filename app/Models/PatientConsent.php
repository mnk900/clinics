<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PatientConsent extends Model
{
    protected $fillable = [
        'patient_id', 'consent_type', 'policy_version',
        'context_type', 'context_id', 'ip_address',
        'user_agent', 'accepted_at', 'revoked_at',
    ];

    protected $casts = [
        'accepted_at' => 'datetime',
        'revoked_at' => 'datetime',
    ];

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function isActive(): bool
    {
        return $this->revoked_at === null;
    }
}
