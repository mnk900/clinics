<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QrToken extends Model
{
    protected $fillable = [
        'token_id', 'token_hash', 'subject_type', 'subject_id',
        'status', 'expires_at', 'scan_count', 'last_scanned_at',
    ];

    protected $casts = [
        'expires_at' => 'datetime',
        'last_scanned_at' => 'datetime',
        'scan_count' => 'integer',
    ];

    public function checkins()
    {
        return $this->hasMany(QrCheckin::class)->latest('scanned_at');
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }
}
