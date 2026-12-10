<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EvaluationScoreParameter extends Model
{
    protected $table = 'evaluation_score_parameters';

    protected $guarded = ['id'];

    protected $casts = [
        'system_rating' => 'integer',
        'final_rating' => 'integer',
        'max_points' => 'float',
        'points' => 'float',
        'source_fields' => 'array',
        'input_values' => 'array',
    ];

    public function evaluation(): BelongsTo
    {
        return $this->belongsTo(EvaluationV2::class, 'evaluation_v2_id');
    }
}

