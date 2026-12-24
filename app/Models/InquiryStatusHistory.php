<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InquiryStatusHistory extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'inquiry_id', 'from_status', 'to_status',
        'changed_by', 'note', 'created_at',
    ];

    protected $casts = [
        'created_at' => 'datetime',
    ];

    public function inquiry()
    {
        return $this->belongsTo(Inquiry::class);
    }

    public function actor()
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
