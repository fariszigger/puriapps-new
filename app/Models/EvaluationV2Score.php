<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EvaluationV2Score extends Model
{
    use HasFactory;

    protected $table = 'evaluation_v2_scores';

    protected $guarded = ['id'];

    protected $casts = [
        'score' => 'float',
        'weight' => 'float',
        'weighted_score' => 'float',
    ];

    public function evaluation(): BelongsTo
    {
        return $this->belongsTo(EvaluationV2::class, 'evaluation_v2_id');
    }
}
