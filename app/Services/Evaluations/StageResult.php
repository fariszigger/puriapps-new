<?php

namespace App\Services\Evaluations;

use App\Models\EvaluationV2;

final class StageResult
{
    public function __construct(
        public readonly EvaluationV2 $evaluation,
        public readonly array $summary,
        public readonly array $calculations = [],
    ) {}
}
