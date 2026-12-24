<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class CmsPage extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'slug', 'page_type', 'title', 'body_html', 'version',
        'publish_status', 'verified_by', 'verified_at',
        'meta_title', 'meta_description', 'canonical_url',
        'og_title', 'og_description', 'og_image_path', 'updated_by',
    ];

    protected $casts = [
        'verified_at' => 'datetime',
    ];

    public function revisions()
    {
        return $this->hasMany(CmsPageRevision::class)->latest('created_at');
    }

    public function verifier()
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function scopePublished($query)
    {
        return $query->where('publish_status', 'published');
    }
}
