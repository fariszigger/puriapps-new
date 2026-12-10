<?php

namespace App\Http\Resources\V2;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BalanceSheetResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'evaluation_v2_id' => $this->evaluation_v2_id,

            // Assets (Aktiva)
            'gold_before' => (float) $this->gold_before,
            'gold_after' => (float) $this->gold_after,
            'receivables_before' => (float) $this->receivables_before,
            'receivables_after' => (float) $this->receivables_after,
            'other_assets_before' => (float) $this->other_assets_before,
            'other_assets_after' => (float) $this->other_assets_after,
            'other_assets_details' => $this->other_assets_details,
            'kas_usaha' => (float) $this->kas_usaha,
            'piutang_usaha' => (float) $this->piutang_usaha,
            'persediaan' => (float) $this->persediaan,

            // Liabilities (Pasiva)
            'liab_third_party_before' => (float) $this->liab_third_party_before,
            'liab_third_party_after' => (float) $this->liab_third_party_after,
            'liab_bpr_before' => (float) $this->liab_bpr_before,
            'liab_bpr_after' => (float) $this->liab_bpr_after,
            'liab_other_before' => (float) $this->liab_other_before,
            'liab_other_after' => (float) $this->liab_other_after,
            'kewajiban_lancar' => (float) $this->kewajiban_lancar,
            'kewajiban_jangka_panjang' => (float) $this->kewajiban_jangka_panjang,

            // Equity (Modal)
            'equity_own_before' => (float) $this->equity_own_before,
            'equity_own_after' => (float) $this->equity_own_after,
            'profit_current_before' => (float) $this->profit_current_before,
            'profit_current_after' => (float) $this->profit_current_after,
            'profit_past_before' => (float) $this->profit_past_before,
            'profit_past_after' => (float) $this->profit_past_after,
            'modal_usaha' => (float) $this->modal_usaha,

            // Calculated Fields
            'total_assets' => $this->total_assets ? (float) $this->total_assets : null,
            'dar' => $this->dar ? (float) $this->dar : null,
            'der' => $this->der ? (float) $this->der : null,

            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
