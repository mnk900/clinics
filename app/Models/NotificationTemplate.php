<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NotificationTemplate extends Model
{
    protected $fillable = [
        'code', 'name', 'channel', 'subject', 'body_template',
        'external_template_name', 'is_active', 'updated_by',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];
}
