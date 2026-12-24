<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QrCheckin extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'qr_token_id', 'scanned_by', 'scan_result',
        'device_fingerprint', 'ip_address', 'scanned_at',
    ];

    protected $casts = [
        'scanned_at' => 'datetime',
    ];

    public function qrToken()
    {
        return $this->belongsTo(QrToken::class);
    }

    public function scanner()
    {
        return $this->belongsTo(User::class, 'scanned_by');
    }
}
