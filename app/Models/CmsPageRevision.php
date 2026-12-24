<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CmsPageRevision extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'cms_page_id', 'version', 'title', 'body_html',
        'changed_by', 'change_notes', 'created_at',
    ];

    protected $casts = [
        'created_at' => 'datetime',
    ];

    public function page()
    {
        return $this->belongsTo(CmsPage::class, 'cms_page_id');
    }
}
