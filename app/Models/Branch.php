<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Branch extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'code', 'name', 'address', 'city', 'country_code',
        'latitude', 'longitude', 'google_maps_embed_url',
        'primary_phone_e164', 'whatsapp_phone_e164', 'landline',
        'email', 'timezone', 'is_default', 'is_active',
    ];

    protected $casts = [
        'latitude' => 'decimal:7',
        'longitude' => 'decimal:7',
        'is_default' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function clinicHours()
    {
        return $this->hasMany(ClinicHour::class)->orderBy('day_of_week');
    }

    public function appointments()
    {
        return $this->hasMany(Appointment::class);
    }

    public static function defaultBranch(): ?self
    {
        return self::where('is_default', true)->where('is_active', true)->first()
            ?? self::where('is_active', true)->first();
    }
}
