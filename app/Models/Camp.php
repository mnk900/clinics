<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Camp extends Model
{
    use SoftDeletes;

    public const STATUSES = [
        'draft' => 'Draft',
        'published' => 'Published',
        'registration_open' => 'Published (Registration Open)',
        'active' => 'Active / Live Today',
        'registration_closed' => 'Registration Closed',
        'completed' => 'Completed',
        'cancelled' => 'Cancelled',
    ];

    protected $fillable = [
        'code', 'slug', 'title', 'camp_type', 'partner_organization',
        'description', 'visitor_instructions', 'contact_details',
        'banner_image_path', 'venue_name', 'venue_address', 'city',
        'google_maps_url', 'latitude', 'longitude',
        'start_date', 'end_date', 'start_time', 'end_time',
        'registration_starts_at', 'registration_ends_at',
        'max_capacity', 'participating_specialty_ids', 'participating_doctor_ids',
        'public_qr_token', 'campaign_tracking_code', 'slots_enabled',
        'retention_days', 'status', 'camp_manager_id', 'created_by', 'updated_by',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'registration_starts_at' => 'datetime',
        'registration_ends_at' => 'datetime',
        'max_capacity' => 'integer',
        'retention_days' => 'integer',
        'participating_specialty_ids' => 'array',
        'participating_doctor_ids' => 'array',
        'slots_enabled' => 'boolean',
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

    public function participatingSpecialties()
    {
        $ids = $this->participating_specialty_ids ?: [];
        if (empty($ids)) {
            return ServiceCategory::where('is_active', true)->orderBy('display_order')->get();
        }

        return ServiceCategory::whereIn('id', $ids)->where('is_active', true)->orderBy('display_order')->get();
    }

    public function participatingDoctors()
    {
        $ids = $this->participating_doctor_ids ?: [];
        if (empty($ids)) {
            return collect();
        }

        return Specialist::publicVisible()->whereIn('id', $ids)->orderBy('display_order')->get();
    }

    public function scopePublicVisible($query)
    {
        return $query->whereIn('status', ['published', 'registration_open', 'active', 'registration_closed', 'completed']);
    }

    /**
     * Public registration URL embedded in QR codes (zero internal DB IDs or PII).
     */
    public function publicRegistrationUrl(?string $campaign = null): string
    {
        $params = ['slug' => $this->slug, 'qr' => 1];
        $track = $campaign ?: $this->campaign_tracking_code;
        if ($track) {
            $params['campaign'] = $track;
        }

        return route('camps.register', $params);
    }

    public function isRegistrationOpen(): bool
    {
        if (! in_array($this->status, ['published', 'registration_open', 'active'], true)) {
            return false;
        }
        $now = now();
        if ($this->registration_starts_at && $now->lt($this->registration_starts_at)) {
            return false;
        }
        if ($this->registration_ends_at && $now->gt($this->registration_ends_at)) {
            return false;
        }
        if ($this->max_capacity !== null && $this->registrations()->where('status', '!=', 'cancelled')->count() >= $this->max_capacity) {
            return false;
        }

        return true;
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucwords(str_replace('_', ' ', (string) $this->status));
    }
}
