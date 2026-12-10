<?php

namespace App\Http\Resources\V2;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReviewResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'evaluation_v2_id' => $this->evaluation_v2_id,
            'reviewer' => $this->reviewer ? [
                'id' => $this->reviewer->id,
                'name' => $this->reviewer->name,
                'email' => $this->reviewer->email,
            ] : null,
            'decision' => $this->decision,
            'approved_amount' => $this->approved_amount ? (float) $this->approved_amount : null,
            'approved_tenor' => $this->approved_tenor ? (int) $this->approved_tenor : null,
            'approved_interest_rate' => $this->approved_interest_rate ? (float) $this->approved_interest_rate : null,
            'rejection_reason' => $this->rejection_reason,
            'notes' => $this->notes,
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
