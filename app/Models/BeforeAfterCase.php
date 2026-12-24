<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class BeforeAfterCase extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'service_id', 'service_category_id', 'specialist_id', 'patient_consent_id',
        'title', 'before_image_path', 'after_image_path',
        'original_before_path', 'original_after_path',
        'before_alt_text', 'after_alt_text', 'case_summary',
        'treatment_timeline', 'is_published', 'publish_status',
        'verified_by', 'verified_at', 'consent_withdrawn_at',
        'consent_withdrawn_by', 'consent_withdrawal_reason', 'display_order',
    ];

    protected $casts = [
        'is_published' => 'boolean',
        'verified_at' => 'datetime',
        'consent_withdrawn_at' => 'datetime',
    ];

    public function service()
    {
        return $this->belongsTo(Service::class);
    }

    public function category()
    {
        return $this->belongsTo(ServiceCategory::class, 'service_category_id');
    }

    public function specialist()
    {
        return $this->belongsTo(Specialist::class);
    }

    public function consent()
    {
        return $this->belongsTo(PatientConsent::class, 'patient_consent_id');
    }

    public function scopePublicVisible($query)
    {
        return $query->where('is_published', true)
            ->where('publish_status', 'published')
            ->whereNotNull('patient_consent_id')
            ->whereNotNull('verified_at')
            ->whereNull('consent_withdrawn_at')
            ->whereHas('consent', fn ($q) => $q->whereNull('revoked_at'));
    }

    public function hasActiveConsent(): bool
    {
        return $this->patient_consent_id !== null
            && $this->consent_withdrawn_at === null
            && ($this->consent ? $this->consent->isActive() : true);
    }
}
