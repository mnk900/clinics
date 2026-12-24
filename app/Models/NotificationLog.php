<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NotificationLog extends Model
{
    protected $fillable = [
        'template_id', 'patient_id', 'notifiable_type', 'notifiable_id',
        'channel', 'recipient_masked', 'status', 'provider_message_id',
        'error_message', 'sent_at', 'delivered_at',
    ];

    protected $casts = [
        'sent_at' => 'datetime',
        'delivered_at' => 'datetime',
    ];

    public function template()
    {
        return $this->belongsTo(NotificationTemplate::class, 'template_id');
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }
}
