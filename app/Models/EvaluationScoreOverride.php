<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EvaluationScoreOverride extends Model
{
    protected $table = 'evaluation_score_overrides';

    protected $guarded = ['id'];

    protected $casts = [
        'old_rating' => 'integer',
        'new_rating' => 'integer',
        'decided_at' => 'datetime',
    ];

    public function evaluation(): BelongsTo
    {
        return $this->belongsTo(EvaluationV2::class, 'evaluation_v2_id');
    }

    public function maker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'maker_id');
    }

    public function checker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'checker_id');
    }
}

