<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Inquiry extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'reference_no', 'patient_id', 'patient_name', 'patient_phone', 'email',
        'service_id', 'preferred_specialist_id', 'assigned_to',
        'converted_appointment_id', 'source_channel', 'enquiry_type', 'priority',
        'utm_source', 'utm_campaign', 'message', 'message_enc', 'status',
        'sla_due_at', 'first_responded_at', 'next_followup_at',
        'created_by', 'updated_by',
    ];

    protected $casts = [
        'message_enc' => 'encrypted',
        'sla_due_at' => 'datetime',
        'first_responded_at' => 'datetime',
        'next_followup_at' => 'datetime',
    ];

    protected $hidden = [
        'message',
        'message_enc',
    ];

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function service()
    {
        return $this->belongsTo(Service::class);
    }

    public function preferredSpecialist()
    {
        return $this->belongsTo(Specialist::class, 'preferred_specialist_id');
    }

    public function assignee()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function followups()
    {
        return $this->hasMany(EnquiryFollowup::class, 'enquiry_id')->latest();
    }

    public function convertedAppointment()
    {
        return $this->belongsTo(Appointment::class, 'converted_appointment_id');
    }

    public function displayMessage(): ?string
    {
        return $this->message_enc ?: $this->message;
    }
}
