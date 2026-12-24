<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class CampRegistration extends Model
{
    use SoftDeletes;

    public const FOLLOW_UP_OUTCOMES = [
        'none' => 'No Outcome Yet',
        'consultation_completed' => 'Consultation Completed',
        'referral_recommended' => 'Referral Recommended',
        'follow_up_required' => 'Follow-up Required',
        'appointment_requested' => 'Appointment Requested',
        'referred_to_clinic' => 'Referred to Clinic',
        'follow_up_completed' => 'Follow-up Completed',
    ];

    protected $fillable = [
        'registration_no', 'camp_id', 'patient_id', 'patient_consent_id',
        'service_category_id', 'service_id', 'preferred_time_slot',
        'visitor_age', 'visitor_dob', 'is_minor',
        'guardian_name', 'guardian_relation', 'guardian_phone', 'guardian_consent_accepted',
        'additional_info_enc', 'marketing_consent', 'campaign_code',
        'registration_source', 'status', 'follow_up_status',
        'checked_in_at', 'checked_in_by', 'queue_number',
        'referral_enquiry_id', 'idempotency_key', 'created_by',
    ];

    protected $casts = [
        'checked_in_at' => 'datetime',
        'visitor_dob' => 'date',
        'visitor_age' => 'integer',
        'queue_number' => 'integer',
        'is_minor' => 'boolean',
        'guardian_consent_accepted' => 'boolean',
        'marketing_consent' => 'boolean',
        'additional_info_enc' => 'encrypted',
    ];

    public function camp()
    {
        return $this->belongsTo(Camp::class);
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function serviceCategory()
    {
        return $this->belongsTo(ServiceCategory::class, 'service_category_id');
    }

    public function service()
    {
        return $this->belongsTo(Service::class);
    }

    public function checkedInByUser()
    {
        return $this->belongsTo(User::class, 'checked_in_by');
    }

    public function screening()
    {
        return $this->hasOne(CampScreening::class);
    }

    public function referralEnquiry()
    {
        return $this->belongsTo(Inquiry::class, 'referral_enquiry_id');
    }

    public function qrToken()
    {
        return $this->hasOne(QrToken::class, 'subject_id')
            ->where('subject_type', 'camp_registration')
            ->latest();
    }

    public function isWalkIn(): bool
    {
        return $this->registration_source === 'walk_in_staff';
    }
}
