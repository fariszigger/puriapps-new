<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OfficeFinancialReport extends Model
{
    use HasFactory;

    protected $fillable = [
        'office_id',
        'category',
        'year',
        'month',
        'item_name',
        'amount',
    ];

    protected $casts = [
        'year' => 'integer',
        'month' => 'integer',
        'amount' => 'decimal:2',
    ];

    public function office()
    {
        return $this->belongsTo(Office::class);
    }
}
