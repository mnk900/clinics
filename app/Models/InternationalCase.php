<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class InternationalCase extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'case_no', 'patient_id', 'source_enquiry_id', 'coordinator_id',
        'assigned_specialist_id', 'primary_service_id', 'origin_country_code',
        'preferred_currency', 'preferred_arrival_date', 'estimated_stay_days',
        'needs_airport_pickup', 'needs_hotel_assistance', 'needs_visa_letter',
        'flight_details_enc', 'hotel_details_enc', 'clinical_summary_enc',
        'status', 'created_by', 'updated_by',
    ];

    protected $casts = [
        'preferred_arrival_date' => 'date',
        'needs_airport_pickup' => 'boolean',
        'needs_hotel_assistance' => 'boolean',
        'needs_visa_letter' => 'boolean',
        'flight_details_enc' => 'encrypted',
        'hotel_details_enc' => 'encrypted',
        'clinical_summary_enc' => 'encrypted',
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
        return $this->hasMany(Appointment::class);
    }

    public function documents()
    {
        return $this->hasMany(PatientDocument::class, 'attachable_id')
            ->where('attachable_type', self::class);
    }
}
