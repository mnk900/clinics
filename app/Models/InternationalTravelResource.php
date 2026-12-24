<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class InternationalTravelResource extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'resource_type', 'name', 'category_label', 'distance_from_clinic',
        'description', 'contact_info', 'website_url',
        'is_verified_partner', 'partner_verified_by', 'partner_verified_at',
        'publish_status', 'display_order',
    ];

    protected $casts = [
        'is_verified_partner' => 'boolean',
        'partner_verified_at' => 'datetime',
        'display_order' => 'integer',
    ];

    public function verifier()
    {
        return $this->belongsTo(User::class, 'partner_verified_by');
    }

    public function scopePublished($query)
    {
        return $query->where('publish_status', 'published');
    }

    public function isOfficialPartner(): bool
    {
        return $this->is_verified_partner && $this->partner_verified_at !== null;
    }
}
