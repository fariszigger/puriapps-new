<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CreditDisbursementPayment extends Model
{
    use HasFactory;

    protected $fillable = [
        'credit_disbursement_id',
        'period_year',
        'period_month',
        'status',
        'promised_date',
        'paid_amount',
        'paid_at',
        'updated_by',
    ];

    protected $casts = [
        'period_year' => 'integer',
        'period_month' => 'integer',
        'promised_date' => 'date',
        'paid_amount' => 'float',
        'paid_at' => 'datetime',
    ];

    public function creditDisbursement(): BelongsTo
    {
        return $this->belongsTo(CreditDisbursement::class);
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
