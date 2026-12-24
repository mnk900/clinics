<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ServiceCategory extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'title', 'slug', 'description', 'icon', 'display_order',
        'is_active', 'meta_title', 'meta_description', 'canonical_url',
        'og_title', 'og_description', 'og_image_path', 'image_alt_text',
        'updated_by',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'display_order' => 'integer',
    ];

    public function services()
    {
        return $this->hasMany(Service::class, 'category_id')->orderBy('display_order');
    }
}
