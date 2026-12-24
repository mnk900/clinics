<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class CampRegistration extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'registration_no', 'camp_id', 'patient_id', 'patient_consent_id',
        'registration_source', 'status', 'checked_in_at', 'checked_in_by',
        'queue_number', 'referral_enquiry_id', 'created_by',
    ];

    protected $casts = [
        'checked_in_at' => 'datetime',
        'queue_number' => 'integer',
    ];

    public function camp()
    {
        return $this->belongsTo(Camp::class);
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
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
}
