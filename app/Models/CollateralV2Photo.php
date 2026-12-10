<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CollateralV2Photo extends Model
{
    use HasFactory;

    protected $table = 'collateral_v2_photos';

    protected $guarded = ['id'];

    protected $casts = [
        'sort_order' => 'integer',
    ];

    public function collateral(): BelongsTo
    {
        return $this->belongsTo(CollateralV2::class, 'collateral_v2_id');
    }
}
