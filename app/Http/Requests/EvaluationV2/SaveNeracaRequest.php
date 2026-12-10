<?php

namespace App\Http\Requests\EvaluationV2;

use Illuminate\Foundation\Http\FormRequest;

class SaveNeracaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // Assets (Aktiva)
            'gold_before' => 'nullable|numeric',
            'gold_after' => 'nullable|numeric',
            'receivables_before' => 'nullable|numeric',
            'receivables_after' => 'nullable|numeric',
            'other_assets_before' => 'nullable|numeric',
            'other_assets_after' => 'nullable|numeric',
            'kas_usaha' => 'nullable|numeric',
            'piutang_usaha' => 'nullable|numeric',
            'persediaan' => 'nullable|numeric',

            // Liabilities (Pasiva)
            'liab_third_party_before' => 'nullable|numeric',
            'liab_third_party_after' => 'nullable|numeric',
            'liab_bpr_before' => 'nullable|numeric',
            'liab_bpr_after' => 'nullable|numeric',
            'liab_other_before' => 'nullable|numeric',
            'liab_other_after' => 'nullable|numeric',
            'kewajiban_lancar' => 'nullable|numeric',
            'kewajiban_jangka_panjang' => 'nullable|numeric',

            // Equity (Modal)
            'equity_own_before' => 'nullable|numeric',
            'equity_own_after' => 'nullable|numeric',
            'profit_current_before' => 'nullable|numeric',
            'profit_current_after' => 'nullable|numeric',
            'profit_past_before' => 'nullable|numeric',
            'profit_past_after' => 'nullable|numeric',
            'modal_usaha' => 'nullable|numeric',

            // Custom Assets (Aktiva Tetap)
            'custom_assets' => 'nullable|array',
            'custom_assets.*.name' => 'nullable|string',
            'custom_assets.*.type' => 'nullable|string',
            'custom_assets.*.estimated_price' => 'nullable|numeric',

            // Other Assets (Aset / Aktiva Lainnya)
            'other_assets' => 'nullable|array',
            'other_assets.*.name' => 'nullable|string',
            'other_assets.*.type' => 'nullable|string',
            'other_assets.*.estimated_price' => 'nullable|numeric',
        ];
    }
}
