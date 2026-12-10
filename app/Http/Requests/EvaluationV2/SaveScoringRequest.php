<?php

namespace App\Http\Requests\EvaluationV2;

use Illuminate\Foundation\Http\FormRequest;

class SaveScoringRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        if ($this->has('answers')) {
            return [
                'answers' => 'required|array',
                'answers.*' => 'nullable|numeric|between:0,5',
                'notes' => 'nullable|array',
                'notes.*' => 'nullable|string',
                'references' => 'nullable|array',
                'attestations' => 'nullable|array',
                'character_notes' => 'nullable|string',
                'capacity_notes' => 'nullable|string',
                'capital_notes' => 'nullable|string',
                'condition_notes' => 'nullable|string',
                'collateral_notes' => 'nullable|string',
            ];
        }

        return [
            // Character Scoring (30%)
            'char_credit_bureau' => 'required|integer|between:0,5',
            'char_info_consistency' => 'required|integer|between:0,4',
            'char_relationship' => 'required|integer|between:0,2',
            'char_stability' => 'required|integer|between:0,4',
            'char_reputation' => 'required|integer|between:0,5',
            'character_notes' => 'nullable|string',

            // Capacity Scoring (20%)
            'cap_rpc' => 'required|integer|between:0,5',
            'cap_lama_usaha' => 'required|integer|between:0,5',
            'cap_usia' => 'required|integer|between:0,5',
            'cap_pengelolaan' => 'required|integer|between:0,5',
            'capacity_notes' => 'nullable|string',

            // Capital Scoring (20%)
            'capital_dar' => 'required|integer|between:0,5',
            'capital_der' => 'required|integer|between:0,5',
            'capital_notes' => 'nullable|string',

            // Condition Scoring (10%)
            'cond_lokasi' => 'required|integer|between:0,5',
            'cond_profit' => 'required|integer|between:0,5',
            'cond_dscr' => 'required|integer|between:0,5',
            'condition_notes' => 'nullable|string',

            // Collateral Scoring (20%)
            'col_kepemilikan' => 'required|integer|between:0,5',
            'col_peruntukan' => 'required|integer|between:0,5',
            'col_lebar_jalan' => 'required|integer|between:0,5',
            'col_coverage' => 'required|integer|between:0,5',
            'col_marketable' => 'required|integer|between:0,5',
            'collateral_notes' => 'nullable|string',
        ];
    }
}
