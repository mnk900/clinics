<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Quotation extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'quote_no', 'international_case_id', 'version_number', 'access_token_hash',
        'currency_code', 'exchange_rate_to_pkr', 'subtotal', 'discount_amount',
        'total_amount', 'valid_until', 'clinical_assumptions', 'inclusions_exclusions',
        'pdf_path', 'status', 'prepared_by', 'clinically_verified_by',
        'clinically_verified_at', 'approved_by', 'approved_at',
        'patient_responded_at', 'patient_response_notes',
    ];

    protected $casts = [
        'exchange_rate_to_pkr' => 'decimal:4',
        'subtotal' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'valid_until' => 'date',
        'clinically_verified_at' => 'datetime',
        'approved_at' => 'datetime',
        'patient_responded_at' => 'datetime',
    ];

    public function internationalCase()
    {
        return $this->belongsTo(InternationalCase::class);
    }

    public function items()
    {
        return $this->hasMany(QuotationItem::class)->orderBy('display_order');
    }

    public function preparer()
    {
        return $this->belongsTo(User::class, 'prepared_by');
    }

    public function clinicalVerifier()
    {
        return $this->belongsTo(User::class, 'clinically_verified_by');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function isExpired(): bool
    {
        return $this->valid_until !== null && $this->valid_until->isPast();
    }
}
