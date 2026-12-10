<?php

namespace App\Http\Resources\V2;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LoanResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'evaluation_v2_id' => $this->evaluation_v2_id,
            'bank_name' => $this->bank_name,
            'original_amount' => (float) $this->original_amount,
            'outstanding_balance' => (float) $this->outstanding_balance,
            'collectibility' => $this->collectibility,
            'term_months' => $this->term_months ? (int) $this->term_months : null,
            'interest_rate' => $this->interest_rate ? (float) $this->interest_rate : null,
            'interest_method' => $this->interest_method,
            'realization_date' => $this->realization_date?->format('Y-m-d'),
            'maturity_date' => $this->maturity_date?->format('Y-m-d'),
            'installment_amount' => (float) $this->installment_amount,
            'is_verified' => (bool) $this->is_verified,
            'source' => $this->source,
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
