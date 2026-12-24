<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Patient extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'user_id', 'mrn', 'full_name', 'phone_e164', 'whatsapp_e164',
        'email', 'date_of_birth', 'gender', 'country_code', 'city',
        'preferred_language', 'patient_type', 'medical_history_enc',
        'allergies_enc', 'created_by', 'updated_by',
    ];

    protected $casts = [
        'date_of_birth' => 'date',
        'medical_history_enc' => 'encrypted',
        'allergies_enc' => 'encrypted',
        'erasure_requested_at' => 'datetime',
        'anonymized_at' => 'datetime',
    ];

    protected $hidden = [
        'medical_history_enc',
        'allergies_enc',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function appointments()
    {
        return $this->hasMany(Appointment::class)->latest('appointment_date');
    }

    public function inquiries()
    {
        return $this->hasMany(Inquiry::class)->latest();
    }

    public function internationalCases()
    {
        return $this->hasMany(InternationalCase::class)->latest();
    }

    public function campRegistrations()
    {
        return $this->hasMany(CampRegistration::class)->latest();
    }

    public function consents()
    {
        return $this->hasMany(PatientConsent::class)->latest('accepted_at');
    }

    public function documents()
    {
        return $this->hasMany(PatientDocument::class)->latest();
    }
}
