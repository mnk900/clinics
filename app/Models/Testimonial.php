<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Testimonial extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'patient_id', 'service_id', 'specialist_id', 'display_name',
        'patient_country', 'rating', 'content', 'source',
        'publish_status', 'verified_by', 'verified_at',
    ];

    protected $casts = [
        'rating' => 'integer',
        'verified_at' => 'datetime',
    ];

    public function service()
    {
        return $this->belongsTo(Service::class);
    }

    public function specialist()
    {
        return $this->belongsTo(Specialist::class);
    }

    public function scopePublished($query)
    {
        return $query->where('publish_status', 'published');
    }
}
