<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InternationalCaseStatusHistory extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'international_case_id', 'from_status', 'to_status',
        'changed_by', 'note', 'created_at',
    ];

    protected $casts = [
        'created_at' => 'datetime',
    ];

    public function internationalCase()
    {
        return $this->belongsTo(InternationalCase::class);
    }

    public function actor()
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
