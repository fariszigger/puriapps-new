<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ScorecardVersion extends Model
{
    protected $table = 'scorecard_versions';

    protected $guarded = ['id'];

    protected $casts = [
        'effective_date' => 'date',
        'config' => 'array',
        'is_active' => 'boolean',
    ];
}

