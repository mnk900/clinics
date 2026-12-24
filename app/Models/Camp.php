<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Camp extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'code', 'slug', 'title', 'camp_type', 'partner_organization',
        'description', 'venue_name', 'venue_address', 'city',
        'latitude', 'longitude', 'start_date', 'end_date',
        'start_time', 'end_time', 'max_capacity', 'public_qr_token',
        'status', 'camp_manager_id', 'created_by', 'updated_by',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'max_capacity' => 'integer',
    ];

    public function manager()
    {
        return $this->belongsTo(User::class, 'camp_manager_id');
    }

    public function staffAssignments()
    {
        return $this->hasMany(CampStaffAssignment::class);
    }

    public function registrations()
    {
        return $this->hasMany(CampRegistration::class);
    }

    public function scopePublicVisible($query)
    {
        return $query->whereIn('status', ['published', 'registration_open', 'active', 'completed']);
    }

    public function isRegistrationOpen(): bool
    {
        if (! in_array($this->status, ['registration_open', 'active'], true)) {
            return false;
        }
        if ($this->max_capacity !== null && $this->registrations()->count() >= $this->max_capacity) {
            return false;
        }
        return true;
    }
}
