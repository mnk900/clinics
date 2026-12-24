<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Service extends Model
{
    use HasFactory, SoftDeletes;

    public const PRICE_TYPES = [
        'fixed' => 'Fixed Price',
        'starting_from' => 'Starting Price',
        'range' => 'Price Range',
        'consultation_required' => 'Price on Consultation',
        'not_disclosed' => 'Price Not Disclosed',
    ];

    protected $fillable = [
        'category_id', 'title', 'slug', 'short_description', 'full_details',
        'conditions_addressed_json', 'patient_suitability', 'assessment_requirements',
        'procedure_stages_json', 'expected_visits', 'risks_and_limitations',
        'image_path', 'image_alt_text', 'benefits_json', 'preparation_notes',
        'aftercare_notes', 'recovery_timeline', 'duration_minutes', 'buffer_minutes',
        'price_type', 'starting_price', 'max_price', 'intl_starting_usd',
        'is_international_eligible', 'is_featured', 'is_active',
        'publish_status', 'verified_by', 'verified_at', 'display_order',
        'meta_title', 'meta_description', 'canonical_url', 'og_title',
        'og_description', 'og_image_path', 'created_by', 'updated_by',
    ];

    protected $casts = [
        'benefits_json' => 'array',
        'conditions_addressed_json' => 'array',
        'procedure_stages_json' => 'array',
        'is_featured' => 'boolean',
        'is_active' => 'boolean',
        'is_international_eligible' => 'boolean',
        'starting_price' => 'decimal:2',
        'max_price' => 'decimal:2',
        'intl_starting_usd' => 'decimal:2',
        'duration_minutes' => 'integer',
        'buffer_minutes' => 'integer',
        'display_order' => 'integer',
        'verified_at' => 'datetime',
    ];

    public function category()
    {
        return $this->belongsTo(ServiceCategory::class, 'category_id');
    }

    public function specialists()
    {
        return $this->belongsToMany(Specialist::class, 'specialist_service')
            ->withPivot('custom_duration_minutes');
    }

    public function appointments()
    {
        return $this->hasMany(Appointment::class);
    }

    public function beforeAfterCases()
    {
        return $this->hasMany(BeforeAfterCase::class);
    }

    public function faqs()
    {
        return $this->hasMany(Faq::class)->where('is_published', true)->orderBy('display_order');
    }

    public function scopePublicVisible($query)
    {
        return $query->where('is_active', true)->where('publish_status', 'published');
    }

    /**
     * Never display "PKR 0" — return structured clinical pricing label across all 4+ pricing modes.
     */
    public function formattedPrice(): string
    {
        if ($this->price_type === 'not_disclosed') {
            return 'Price Not Disclosed';
        }

        $price = (float) ($this->starting_price ?? 0);
        $max = (float) ($this->max_price ?? 0);

        if ($this->price_type === 'consultation_required' || $price <= 0) {
            return 'Price on Consultation';
        }

        if ($this->price_type === 'range' && $max > $price) {
            return 'PKR ' . number_format($price) . ' – ' . number_format($max);
        }

        if ($this->price_type === 'fixed') {
            return 'PKR ' . number_format($price);
        }

        return 'From PKR ' . number_format($price);
    }

    public function imageAlt(): string
    {
        return $this->image_alt_text ?: ($this->title . ' — Maxcare Clinics Rawalpindi');
    }
}
