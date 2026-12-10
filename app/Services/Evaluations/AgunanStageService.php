<?php

namespace App\Services\Evaluations;

use App\Models\CollateralV2;
use App\Models\EvaluationV2;
use App\Services\LoanCalculatorService;
use App\Services\StageWarningService;
use Illuminate\Support\Facades\DB;

class AgunanStageService
{
    public function __construct(
        protected LoanCalculatorService $calculator,
        protected StageWarningService $warningService
    ) {}

    public function attach(EvaluationV2 $evaluation, CollateralV2 $collateral, ?float $marketValue = null): void
    {
        DB::transaction(function () use ($evaluation, $collateral, $marketValue) {
            $mv = $marketValue !== null ? $marketValue : (float) ($collateral->market_value ?? 0);
            $ratio = $collateral->liquidation_ratio !== null ? (float) $collateral->liquidation_ratio : null;
            $bv = $this->calculator->calculateCollateralBankValue($collateral->type, $mv, $ratio);

            $evaluation->collaterals()->syncWithoutDetaching([
                $collateral->id => [
                    'market_value' => $mv,
                    'bank_value' => $bv,
                ],
            ]);

            if ($evaluation->isStageCompleted('agunan')) {
                $this->warningService->setWarnings($evaluation, 'agunan');
            }

            activity()
                ->performedOn($evaluation)
                ->log("Attached collateral #{$collateral->id} to evaluation");
        });
    }

    public function detach(EvaluationV2 $evaluation, CollateralV2 $collateral): void
    {
        DB::transaction(function () use ($evaluation, $collateral) {
            $evaluation->collaterals()->detach($collateral->id);

            if ($evaluation->isStageCompleted('agunan')) {
                $this->warningService->setWarnings($evaluation, 'agunan');
            }

            activity()
                ->performedOn($evaluation)
                ->log("Detached collateral #{$collateral->id} from evaluation");
        });
    }

    public function updateValue(EvaluationV2 $evaluation, CollateralV2 $collateral, float $marketValue): void
    {
        DB::transaction(function () use ($evaluation, $collateral, $marketValue) {
            $ratio = $collateral->liquidation_ratio !== null ? (float) $collateral->liquidation_ratio : null;
            $bv = $this->calculator->calculateCollateralBankValue($collateral->type, $marketValue, $ratio);

            $evaluation->collaterals()->updateExistingPivot($collateral->id, [
                'market_value' => $marketValue,
                'bank_value' => $bv,
            ]);

            if ($evaluation->isStageCompleted('agunan')) {
                $this->warningService->setWarnings($evaluation, 'agunan');
            }

            activity()
                ->performedOn($evaluation)
                ->log("Updated pivot valuation for collateral #{$collateral->id}");
        });
    }

    public function complete(EvaluationV2 $evaluation): StageResult
    {
        return DB::transaction(function () use ($evaluation) {
            $collaterals = $evaluation->collaterals;
            $count = $collaterals->count();
            $totalBankValue = 0.0;
            $types = [];

            foreach ($collaterals as $c) {
                $totalBankValue += (float) ($c->pivot->bank_value ?? 0);
                $typeLabel = $c->proof_type ?: $c->type;
                if (!in_array($typeLabel, $types, true)) {
                    $types[] = $typeLabel;
                }
            }

            $loanAmount = (float) ($evaluation->loan_amount ?? 0);
            $coverageRatio = $loanAmount > 0 ? ($totalBankValue / $loanAmount) * 100 : 0.0;

            $summary = [
                'count' => $count,
                'types' => array_values($types),
                'total_bank_value' => (float) $totalBankValue,
                'coverage_ratio' => (float) round($coverageRatio, 1),
            ];

            $completedAt = $evaluation->stage_completed_at ?? [];
            $completedAt['agunan'] = now()->toDateTimeString();
            $evaluation->stage_completed_at = $completedAt;

            $summaries = $evaluation->stage_summaries ?? [];
            $summaries['agunan'] = $summary;
            $evaluation->stage_summaries = $summaries;

            $evaluation->save();

            $this->warningService->clearWarning($evaluation, 'agunan');

            activity()
                ->performedOn($evaluation)
                ->log('Evaluation Agunan stage completed');

            return new StageResult($evaluation->fresh('collaterals'), $summary);
        });
    }
}
