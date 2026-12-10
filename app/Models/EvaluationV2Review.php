<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EvaluationV2Review extends Model
{
    use HasFactory;

    protected $table = 'evaluation_v2_reviews';

    protected $guarded = ['id'];

    protected $casts = [
        'approved_amount' => 'float',
        'approved_tenor' => 'integer',
        'approved_interest_rate' => 'float',
    ];

    public function evaluation(): BelongsTo
    {
        return $this->belongsTo(EvaluationV2::class, 'evaluation_v2_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }
}
