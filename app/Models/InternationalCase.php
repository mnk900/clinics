<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class InternationalCase extends Model
{
    use SoftDeletes;

    public const STATUSES = [
        'new' => 'New',
        'awaiting_information' => 'Awaiting Information',
        'records_received' => 'Records Received',
        'clinical_review_pending' => 'Clinical Review Pending',
        'proposal_sent' => 'Proposal Sent',
        'consultation_requested' => 'Consultation Requested',
        'appointment_confirmed' => 'Appointment Confirmed',
        'arrived' => 'Arrived',
        'follow_up_due' => 'Follow-up Due',
        'closed' => 'Closed',
    ];

    public const CONSULTATION_TYPES = [
        'initial_enquiry_call' => 'Initial Enquiry Call',
        'video_consultation' => 'Video Consultation',
        'phone_consultation' => 'Phone Consultation',
        'records_review' => 'Records Review',
        'in_person_consultation' => 'In-Person Consultation',
        'procedure_appointment' => 'Procedure Appointment',
    ];

    protected $fillable = [
        'case_no', 'patient_id', 'source_enquiry_id', 'coordinator_id',
        'assigned_specialist_id', 'service_category_id', 'primary_service_id',
        'patient_age', 'patient_dob', 'origin_country_code', 'preferred_currency',
        'preferred_arrival_date', 'flexible_travel_dates', 'estimated_stay_days',
        'consultation_preference', 'visitor_timezone', 'preferred_locale',
        'needs_airport_pickup', 'needs_hotel_assistance', 'needs_visa_letter',
        'marketing_consent', 'whatsapp_ack_opt_in',
        'flight_details_enc', 'hotel_details_enc', 'clinical_summary_enc',
        'additional_info_enc', 'clinician_review_notes_enc',
        'clinician_reviewed_by', 'clinician_reviewed_at',
        'records_token_hash', 'status', 'created_by', 'updated_by',
    ];

    protected $casts = [
        'patient_age' => 'integer',
        'patient_dob' => 'date',
        'preferred_arrival_date' => 'date',
        'flexible_travel_dates' => 'boolean',
        'needs_airport_pickup' => 'boolean',
        'needs_hotel_assistance' => 'boolean',
        'needs_visa_letter' => 'boolean',
        'marketing_consent' => 'boolean',
        'whatsapp_ack_opt_in' => 'boolean',
        'clinician_reviewed_at' => 'datetime',
        'flight_details_enc' => 'encrypted',
        'hotel_details_enc' => 'encrypted',
        'clinical_summary_enc' => 'encrypted',
        'additional_info_enc' => 'encrypted',
        'clinician_review_notes_enc' => 'encrypted',
    ];

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function coordinator()
    {
        return $this->belongsTo(User::class, 'coordinator_id');
    }

    public function specialist()
    {
        return $this->belongsTo(Specialist::class, 'assigned_specialist_id');
    }

    public function clinicianReviewer()
    {
        return $this->belongsTo(User::class, 'clinician_reviewed_by');
    }

    public function serviceCategory()
    {
        return $this->belongsTo(ServiceCategory::class, 'service_category_id');
    }

    public function primaryService()
    {
        return $this->belongsTo(Service::class, 'primary_service_id');
    }

    public function quotations()
    {
        return $this->hasMany(Quotation::class)->latest('version_number');
    }

    public function appointments()
    {
        return $this->hasMany(Appointment::class)->latest('appointment_date');
    }

    public function documents()
    {
        return $this->hasMany(PatientDocument::class, 'attachable_id')
            ->where('attachable_type', self::class)
            ->latest();
    }

    public function statusHistories()
    {
        return $this->hasMany(InternationalCaseStatusHistory::class)->latest('created_at');
    }

    public function notes()
    {
        return $this->hasMany(InternationalCaseNote::class)->latest();
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucwords(str_replace('_', ' ', (string) $this->status));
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
