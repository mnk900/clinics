<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InternationalCaseNote extends Model
{
    protected $fillable = [
        'international_case_id', 'author_id', 'note_type', 'body_enc',
    ];

    protected $casts = [
        'body_enc' => 'encrypted',
    ];

    public function internationalCase()
    {
        return $this->belongsTo(InternationalCase::class);
    }

    public function author()
    {
        return $this->belongsTo(User::class, 'author_id');
    }
}
