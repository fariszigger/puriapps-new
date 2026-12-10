<?php

namespace App\Services\Evaluations;

use App\Models\EvaluationV2;
use App\Models\EvaluationV2Loan;
use App\Services\SlikCalculatorService;
use App\Services\StageWarningService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SlikStageService
{
    public function __construct(
        protected SlikCalculatorService $calculator,
        protected StageWarningService $warningService
    ) {}

    public function storeLoan(EvaluationV2 $evaluation, array $validated): EvaluationV2Loan
    {
        return DB::transaction(function () use ($evaluation, $validated) {
            // Clean numeric fields
            $validated['original_amount'] = (float) str_replace(['.', ','], '', (string) ($validated['original_amount'] ?? 0));
            $validated['outstanding_balance'] = (float) str_replace(['.', ','], '', (string) ($validated['outstanding_balance'] ?? 0));
            $validated['installment_amount'] = (float) str_replace(['.', ','], '', (string) ($validated['installment_amount'] ?? 0));
            $validated['is_verified'] = $validated['is_verified'] ?? true;

            $loan = $evaluation->loans()->create($validated);

            $this->refreshSummary($evaluation);

            if ($evaluation->isStageCompleted('slik')) {
                $this->warningService->setWarnings($evaluation, 'slik');
            }

            activity()
                ->performedOn($evaluation)
                ->log("Added SLIK loan: {$loan->bank_name}");

            return $loan;
        });
    }

    public function updateLoan(EvaluationV2|EvaluationV2Loan $loanOrEvaluation, EvaluationV2Loan|array $validatedOrLoan, array $validated = []): EvaluationV2Loan
    {
        if ($loanOrEvaluation instanceof EvaluationV2Loan) {
            $loan = $loanOrEvaluation;
            $data = is_array($validatedOrLoan) ? $validatedOrLoan : $validated;
        } else {
            $loan = $validatedOrLoan instanceof EvaluationV2Loan ? $validatedOrLoan : throw new \InvalidArgumentException('Loan required');
            $data = $validated;
        }

        return DB::transaction(function () use ($loan, $data) {
            if (isset($data['original_amount'])) {
                $data['original_amount'] = (float) str_replace(['.', ','], '', (string) $data['original_amount']);
            }
            if (isset($data['outstanding_balance'])) {
                $data['outstanding_balance'] = (float) str_replace(['.', ','], '', (string) $data['outstanding_balance']);
            }
            if (isset($data['installment_amount'])) {
                $data['installment_amount'] = (float) str_replace(['.', ','], '', (string) $data['installment_amount']);
            }

            $data['is_verified'] = true;

            $loan->update($data);
            $evaluation = $loan->evaluation;

            $this->refreshSummary($evaluation);

            if ($evaluation->isStageCompleted('slik')) {
                $this->warningService->setWarnings($evaluation, 'slik');
            }

            activity()
                ->performedOn($evaluation)
                ->log("Updated SLIK loan: {$loan->bank_name}");

            return $loan;
        });
    }

    public function verifyLoan(EvaluationV2Loan $loan): EvaluationV2Loan
    {
        $loan->update(['is_verified' => true]);

        activity()
            ->performedOn($loan->evaluation)
            ->log("Verified SLIK loan: {$loan->bank_name}");

        return $loan;
    }

    public function addLoan(EvaluationV2 $evaluation, array $validated): EvaluationV2Loan
    {
        return $this->storeLoan($evaluation, $validated);
    }

    public function deleteLoan(EvaluationV2 $evaluation, EvaluationV2Loan $loan): void
    {
        $this->destroyLoan($loan);
    }

    public function destroyLoan(EvaluationV2Loan $loan): void
    {
        DB::transaction(function () use ($loan) {
            $evaluation = $loan->evaluation;
            $bankName = $loan->bank_name;
            $loan->delete();

            $this->refreshSummary($evaluation);

            if ($evaluation->isStageCompleted('slik')) {
                $this->warningService->setWarnings($evaluation, 'slik');
            }

            activity()
                ->performedOn($evaluation)
                ->log("Deleted SLIK loan: {$bankName}");
        });
    }

    public function refreshSummary(EvaluationV2 $evaluation): array
    {
        $loans = $evaluation->loans()->get();
        $totalOutstanding = (float) $loans->sum('outstanding_balance');
        $loanCount = $loans->count();

        // Collectibility priority hierarchy
        $collectibilityHierarchy = ['Macet' => 5, 'Diragukan' => 4, 'Kurang Lancar' => 3, 'DPK' => 2, 'Lancar' => 1];
        $worstCol = 'Lancar';
        $highestRank = 0;

        foreach ($loans as $l) {
            $rank = $collectibilityHierarchy[$l->collectibility] ?? 0;
            if ($rank > $highestRank) {
                $highestRank = $rank;
                $worstCol = $l->collectibility;
            }
        }

        $summary = [
            'loan_count' => $loanCount,
            'total_outstanding' => $totalOutstanding,
            'worst_collectibility' => $worstCol,
        ];

        $summaries = $evaluation->stage_summaries ?? [];
        $summaries['slik'] = $summary;
        $evaluation->stage_summaries = $summaries;
        $evaluation->save();

        return $summary;
    }

    public function complete(EvaluationV2 $evaluation): StageResult
    {
        return DB::transaction(function () use ($evaluation) {
            // Check for unverified loans
            $unverifiedCount = $evaluation->loans()->where('is_verified', false)->count();
            if ($unverifiedCount > 0) {
                throw ValidationException::withMessages([
                    'loans' => 'Semua pinjaman SLIK harus diverifikasi sebelum melanjutkan.',
                ]);
            }

            $summary = $this->refreshSummary($evaluation);

            $completedAt = $evaluation->stage_completed_at ?? [];
            $completedAt['slik'] = now()->toDateTimeString();
            $evaluation->stage_completed_at = $completedAt;

            $evaluation->save();

            $this->warningService->clearWarning($evaluation, 'slik');

            activity()
                ->performedOn($evaluation)
                ->log('Evaluation SLIK stage completed');

            return new StageResult($evaluation, $summary);
        });
    }
}
