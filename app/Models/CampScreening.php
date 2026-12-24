<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CampScreening extends Model
{
    protected $fillable = [
        'camp_registration_id', 'clinician_id', 'specialist_id',
        'screening_notes_enc', 'follow_up_notes_enc',
        'outcome_status', 'urgency_level', 'recommended_service_id',
        'clinic_referral_recommended', 'screened_at',
    ];

    protected $casts = [
        'screening_notes_enc' => 'encrypted',
        'follow_up_notes_enc' => 'encrypted',
        'clinic_referral_recommended' => 'boolean',
        'screened_at' => 'datetime',
    ];

    public function registration()
    {
        return $this->belongsTo(CampRegistration::class, 'camp_registration_id');
    }

    public function clinician()
    {
        return $this->belongsTo(User::class, 'clinician_id');
    }

    public function specialist()
    {
        return $this->belongsTo(Specialist::class);
    }

    public function recommendedService()
    {
        return $this->belongsTo(Service::class, 'recommended_service_id');
    }
}
