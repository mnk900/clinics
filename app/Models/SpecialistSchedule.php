<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SpecialistSchedule extends Model
{
    protected $fillable = [
        'specialist_id', 'branch_id', 'day_of_week',
        'start_time', 'end_time', 'chair_capacity', 'is_active',
    ];

    protected $casts = [
        'day_of_week' => 'integer',
        'chair_capacity' => 'integer',
        'is_active' => 'boolean',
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
