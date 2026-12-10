<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EvaluationV2Loan extends Model
{
    use HasFactory;

    protected $table = 'evaluation_v2_loans';

    protected $guarded = ['id'];

    protected $casts = [
        'realization_date' => 'date',
        'maturity_date' => 'date',
        'original_amount' => 'float',
        'outstanding_balance' => 'float',
        'term_months' => 'integer',
        'interest_rate' => 'float',
        'installment_amount' => 'float',
        'is_verified' => 'boolean',
        'max_dpd_12m' => 'integer',
        'is_restructured' => 'boolean',
        'has_writeoff_history' => 'boolean',
    ];

    public function evaluation(): BelongsTo
    {
        return $this->belongsTo(EvaluationV2::class, 'evaluation_v2_id');
    }
}
