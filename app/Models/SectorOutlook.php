<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SectorOutlook extends Model
{
    protected $table = 'sector_outlooks';

    protected $guarded = ['id'];

    protected $casts = [
        'rating' => 'integer',
        'is_prohibited' => 'boolean',
        'effective_date' => 'date',
    ];
}

