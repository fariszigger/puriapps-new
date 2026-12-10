<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EvaluationV2BalanceSheet extends Model
{
    use HasFactory;

    protected $table = 'evaluation_v2_balance_sheets';

    protected $guarded = ['id'];

    protected $casts = [
        'gold_before' => 'float',
        'gold_after' => 'float',
        'receivables_before' => 'float',
        'receivables_after' => 'float',
        'other_assets_before' => 'float',
        'other_assets_after' => 'float',
        'other_assets_details' => 'array',
        'kas_usaha' => 'float',
        'piutang_usaha' => 'float',
        'persediaan' => 'float',
        'liab_third_party_before' => 'float',
        'liab_third_party_after' => 'float',
        'liab_bpr_before' => 'float',
        'liab_bpr_after' => 'float',
        'liab_other_before' => 'float',
        'liab_other_after' => 'float',
        'kewajiban_lancar' => 'float',
        'kewajiban_jangka_panjang' => 'float',
        'equity_own_before' => 'float',
        'equity_own_after' => 'float',
        'profit_current_before' => 'float',
        'profit_current_after' => 'float',
        'profit_past_before' => 'float',
        'profit_past_after' => 'float',
        'modal_usaha' => 'float',
        'total_assets' => 'float',
        'dar' => 'float',
        'der' => 'float',
    ];

    public function evaluation(): BelongsTo
    {
        return $this->belongsTo(EvaluationV2::class, 'evaluation_v2_id');
    }
}
