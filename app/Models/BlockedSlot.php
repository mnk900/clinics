<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BlockedSlot extends Model
{
    use HasFactory;

    protected $guarded = [];

    public function specialist()
    {
        return $this->belongsTo(Specialist::class);
    }
}
