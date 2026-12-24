<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CampStaffAssignment extends Model
{
    protected $fillable = [
        'camp_id', 'user_id', 'assignment_role', 'assigned_by', 'assigned_at',
    ];

    protected $casts = [
        'assigned_at' => 'datetime',
    ];

    public function camp()
    {
        return $this->belongsTo(Camp::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
