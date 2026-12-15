<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OfficeSavingReport extends Model
{
    use HasFactory;

    protected $fillable = [
        'office_id',
        'product_name',
        'year',
        'month',
        'account_count',
        'amount',
    ];

    protected $casts = [
        'year' => 'integer',
        'month' => 'integer',
        'account_count' => 'integer',
        'amount' => 'decimal:2',
    ];

    public function office()
    {
        return $this->belongsTo(Office::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
