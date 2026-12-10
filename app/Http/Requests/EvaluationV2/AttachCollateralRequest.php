<?php

namespace App\Http\Requests\EvaluationV2;

use Illuminate\Foundation\Http\FormRequest;

class AttachCollateralRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'collateral_id' => 'required|exists:collaterals_v2,id',
            'market_value' => 'nullable|numeric|min:0',
        ];
    }
}
