<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class BlockedSlot extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'branch_id', 'specialist_id', 'date', 'start_time',
        'end_time', 'reason', 'created_by',
    ];

    public function specialist()
    {
        return $this->belongsTo(Specialist::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }
}
