<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EvaluationV2CustomAsset extends Model
{
    use HasFactory;

    protected $table = 'evaluation_v2_custom_assets';

    protected $guarded = ['id'];

    protected $casts = [
        'estimated_price' => 'float',
    ];

    public function evaluation(): BelongsTo
    {
        return $this->belongsTo(EvaluationV2::class, 'evaluation_v2_id');
    }
}
