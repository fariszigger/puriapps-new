<?php

namespace App\Http\Requests\EvaluationV2;

use Illuminate\Foundation\Http\FormRequest;

class StoreLoanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'bank_name' => 'required|string',
            'original_amount' => 'required',
            'outstanding_balance' => 'required',
            'collectibility' => 'required|string',
            'term_months' => 'nullable|integer',
            'interest_rate' => 'nullable|numeric',
            'interest_method' => 'nullable|string',
            'realization_date' => 'nullable|date',
            'maturity_date' => 'nullable|date',
            'installment_amount' => 'nullable',
            'is_verified' => 'nullable|boolean',
        ];
    }
}
