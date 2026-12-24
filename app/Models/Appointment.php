<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Appointment extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'reference_no', 'branch_id', 'patient_id', 'specialist_id', 'service_id',
        'international_case_id', 'rescheduled_from_id', 'patient_consent_id',
        'patient_name', 'patient_phone', 'patient_email',
        'appointment_date', 'appointment_time_slot', 'start_time', 'end_time',
        'duration_minutes', 'visit_type', 'appointment_type', 'visitor_timezone',
        'meeting_link_enc', 'booking_source',
        'patient_notes', 'patient_notes_enc', 'internal_notes_enc',
        'status', 'cancellation_reason', 'confirmed_at', 'confirmed_by',
        'created_by', 'updated_by',
    ];

    protected $casts = [
        'patient_notes_enc' => 'encrypted',
        'internal_notes_enc' => 'encrypted',
        'meeting_link_enc' => 'encrypted',
        'confirmed_at' => 'datetime',
        'duration_minutes' => 'integer',
    ];

    protected $hidden = [
        'patient_notes',
        'patient_notes_enc',
        'internal_notes_enc',
    ];

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function service()
    {
        return $this->belongsTo(Service::class);
    }

    public function specialist()
    {
        return $this->belongsTo(Specialist::class);
    }

    public function internationalCase()
    {
        return $this->belongsTo(InternationalCase::class);
    }

    public function qrToken()
    {
        return $this->hasOne(QrToken::class, 'subject_id')
            ->where('subject_type', 'appointment')
            ->latest();
    }

    public function displayPatientName(): string
    {
        return $this->patient?->full_name ?? (string) $this->patient_name;
    }

    public function displayPatientPhone(): string
    {
        return $this->patient?->phone_e164 ?? (string) $this->patient_phone;
    }

    public function displayPatientEmail(): string
    {
        return $this->patient?->email ?? (string) $this->patient_email;
    }

    public function clinicalNotes(): ?string
    {
        return $this->patient_notes_enc ?: $this->patient_notes;
    }
}
