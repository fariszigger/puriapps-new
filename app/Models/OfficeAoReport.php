<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OfficeAoReport extends Model
{
    use HasFactory;

    protected $fillable = [
        'office_id',
        'user_id',
        'year',
        'month',
        'customer_count',
        'bakidebet',
        'npl_amount',
    ];

    protected $casts = [
        'year' => 'integer',
        'month' => 'integer',
        'customer_count' => 'integer',
        'bakidebet' => 'decimal:2',
        'npl_amount' => 'decimal:2',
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
