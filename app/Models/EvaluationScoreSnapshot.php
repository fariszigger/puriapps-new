<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EvaluationScoreSnapshot extends Model
{
    protected $table = 'evaluation_score_snapshots';

    protected $guarded = ['id'];

    protected $casts = [
        'total_points' => 'float',
        'percentage' => 'float',
        'snapshot_data' => 'array',
    ];

    public function evaluation(): BelongsTo
    {
        return $this->belongsTo(EvaluationV2::class, 'evaluation_v2_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}

