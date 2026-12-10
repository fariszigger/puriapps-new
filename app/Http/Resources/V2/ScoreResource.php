<?php

namespace App\Http\Resources\V2;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ScoreResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'evaluation_v2_id' => $this->evaluation_v2_id,
            'component' => $this->component,
            'score' => (float) $this->score,
            'weight' => (float) $this->weight,
            'weighted_score' => (float) $this->weighted_score,
            'notes' => $this->notes,
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
