<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LocalCondition extends Model
{
    protected $table = 'local_conditions';

    protected $guarded = ['id'];

    protected $casts = [
        'rating' => 'integer',
        'effective_date' => 'date',
    ];
}

