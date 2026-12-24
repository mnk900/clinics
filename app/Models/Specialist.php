<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Specialist extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id', 'primary_branch_id', 'name', 'slug', 'title',
        'specialization', 'pmdc_number', 'qualification_summary',
        'verified_credentials', 'areas_of_practice_json', 'years_experience',
        'availability_summary', 'appointment_url', 'languages_json',
        'bio', 'avatar_path', 'avatar_alt_text', 'consultation_fee',
        'accepts_international', 'is_active', 'publish_status',
        'verified_by', 'verified_at', 'display_order',
        'meta_title', 'meta_description', 'canonical_url',
        'og_title', 'og_description',
    ];

    protected $casts = [
        'languages_json' => 'array',
        'areas_of_practice_json' => 'array',
        'consultation_fee' => 'decimal:2',
        'years_experience' => 'integer',
        'accepts_international' => 'boolean',
        'is_active' => 'boolean',
        'verified_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class, 'primary_branch_id');
    }

    public function services()
    {
        return $this->belongsToMany(Service::class, 'specialist_service')
            ->withPivot('custom_duration_minutes');
    }

    public function schedules()
    {
        return $this->hasMany(SpecialistSchedule::class);
    }

    public function appointments()
    {
        return $this->hasMany(Appointment::class);
    }

    public function blockedSlots()
    {
        return $this->hasMany(BlockedSlot::class);
    }

    public function scopePublicVisible($query)
    {
        return $query->where('is_active', true)->where('publish_status', 'published');
    }

    public function bookingLink(): string
    {
        return $this->appointment_url ?: route('booking.index', ['specialist_id' => $this->id]);
    }

    public function avatarAlt(): string
    {
        return $this->avatar_alt_text ?: ($this->name . ' — ' . $this->title);
    }
}
