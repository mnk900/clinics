<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EnquiryFollowup extends Model
{
    protected $fillable = [
        'enquiry_id', 'actor_id', 'channel',
        'summary_enc', 'next_action_at',
    ];

    protected $casts = [
        'summary_enc' => 'encrypted',
        'next_action_at' => 'datetime',
    ];

    public function enquiry()
    {
        return $this->belongsTo(Inquiry::class, 'enquiry_id');
    }

    public function actor()
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
