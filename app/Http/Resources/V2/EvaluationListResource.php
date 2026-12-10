<?php

namespace App\Http\Resources\V2;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EvaluationListResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'hash' => $this->hash,
            'customer' => $this->customer ? [
                'id' => $this->customer->id,
                'name' => $this->customer->name,
                'ktp' => $this->customer->ktp,
                'phone' => $this->customer->phone,
            ] : null,
            'user' => $this->user ? [
                'id' => $this->user->id,
                'name' => $this->user->name,
            ] : null,
            'loan_amount' => (float) $this->loan_amount,
            'loan_term_months' => (int) $this->loan_term_months,
            'loan_interest_rate' => (float) $this->loan_interest_rate,
            'loan_type' => $this->loan_type,
            'loan_scheme' => $this->loan_scheme,
            'customer_type' => $this->customer_type,
            'customer_status' => $this->customer_status,
            'approval_status' => $this->approval_status,
            'current_stage' => $this->currentStage(),
            'stage_completed_at' => $this->stage_completed_at ?? [],
            'stage_warnings' => $this->stage_warnings ?? [],
            'stage_summaries' => $this->stage_summaries ?? [],
            'decided_at' => $this->decided_at?->toISOString(),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
