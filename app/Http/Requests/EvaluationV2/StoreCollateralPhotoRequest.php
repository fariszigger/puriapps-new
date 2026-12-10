<?php

namespace App\Http\Requests\EvaluationV2;

use Illuminate\Foundation\Http\FormRequest;

class StoreCollateralPhotoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'photo' => 'required|image|max:20480',
            'client_uuid' => 'nullable|uuid',
            'kind' => 'nullable|string|in:proof,property,vehicle,owner',
            'sort_order' => 'nullable|integer',
        ];
    }
}
