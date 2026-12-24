<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Inquiry extends Model
{
    use HasFactory, SoftDeletes;

    public const STATUSES = [
        'new' => 'New',
        'assigned' => 'Assigned',
        'in_progress' => 'In Progress',
        'awaiting_patient' => 'Awaiting Patient',
        'converted' => 'Converted',
        'closed_lost' => 'Closed',
    ];

    protected $fillable = [
        'reference_no', 'patient_id', 'patient_name', 'patient_phone', 'email',
        'service_id', 'preferred_specialist_id', 'assigned_to', 'assigned_clinician_id',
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

    public function assignedClinician()
    {
        return $this->belongsTo(Specialist::class, 'assigned_clinician_id');
    }

    public function assignee()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function followups()
    {
        return $this->hasMany(EnquiryFollowup::class, 'enquiry_id')->latest();
    }

    public function statusHistories()
    {
        return $this->hasMany(InquiryStatusHistory::class, 'inquiry_id')->latest('created_at');
    }

    public function convertedAppointment()
    {
        return $this->belongsTo(Appointment::class, 'converted_appointment_id');
    }

    public function displayMessage(): ?string
    {
        return $this->message_enc ?: $this->message;
    }

    public function recordStatusChange(string $newStatus, ?int $changedBy = null, ?string $note = null): void
    {
        $from = $this->status;
        if ($from !== $newStatus) {
            $this->update(['status' => $newStatus, 'updated_by' => $changedBy]);
        }

        $this->statusHistories()->create([
            'from_status' => $from,
            'to_status' => $newStatus,
            'changed_by' => $changedBy,
            'note' => $note,
            'created_at' => now(),
        ]);
    }
}
