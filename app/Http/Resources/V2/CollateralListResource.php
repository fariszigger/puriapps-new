<?php

namespace App\Http\Resources\V2;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CollateralListResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'client_uuid' => $this->client_uuid,
            'type' => $this->type,
            'owner_name' => $this->owner_name,
            'proof_type' => $this->proof_type,
            'proof_number' => $this->proof_number,
            'market_value' => (float) $this->market_value,
            'bank_value' => (float) $this->bank_value,
            'surveyor' => $this->surveyor ? [
                'id' => $this->surveyor->id,
                'name' => $this->surveyor->name,
            ] : null,
            'survey_date' => $this->survey_date?->format('Y-m-d'),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
