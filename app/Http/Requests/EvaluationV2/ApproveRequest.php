<?php

namespace App\Http\Requests\EvaluationV2;

use Illuminate\Foundation\Http\FormRequest;

class ApproveRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'approved_amount' => 'nullable',
            'approved_tenor' => 'nullable|integer|min:1',
            'approved_interest_rate' => 'nullable|numeric|min:0',
            'approval_note' => 'nullable|string',
        ];
    }
}
