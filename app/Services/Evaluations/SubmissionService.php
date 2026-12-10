<?php

namespace App\Services\Evaluations;

use App\Models\EvaluationNotification;
use App\Models\EvaluationScoreSnapshot;
use App\Models\EvaluationV2;
use App\Models\EvaluationV2Review;
use App\Models\ScorecardVersion;
use App\Models\User;
use App\Services\Scoring\ScenarioScoringService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpKernel\Exception\HttpException;

class SubmissionService
{
    /**
     * Send evaluation for supervisor approval (draft -> pending)
     */
    public function send(EvaluationV2 $evaluation, User $user): EvaluationV2
    {
        if ($user->cannot('send', $evaluation)) {
            throw new HttpException(403, 'Evaluasi tidak dapat dikirim untuk persetujuan (belum lengkap, ada peringatan, atau bukan AO pengusul).');
        }

        return DB::transaction(function () use ($evaluation, $user) {
            $customer = $evaluation->customer;
            $cashflow = $evaluation->cashflow;
            $balanceSheet = $evaluation->balanceSheet;
            $collaterals = $evaluation->collaterals;
            $scores = $evaluation->scores;

            // Calculate full 500-Point 5C V2 scoring snapshot
            $scoringV2Result = app(ScenarioScoringService::class)->calculate(
                $evaluation,
                $evaluation->scoring_answers ?? []
            );

            // Freeze structured snapshot
            $snapshot = [
                'customer' => [
                    'name' => $customer?->name,
                    'identity_number' => $customer?->identity_number,
                    'address' => $customer?->address,
                ],
                'loan' => [
                    'amount' => (float) $evaluation->loan_amount,
                    'term_months' => (int) $evaluation->loan_term_months,
                    'interest_rate' => (float) $evaluation->loan_interest_rate,
                    'type' => $evaluation->loan_type,
                    'scheme' => $evaluation->loan_scheme,
                    'purpose' => $evaluation->loan_purpose,
                ],
                'cashflow' => [
                    'net_cash_flow_before' => (float) ($cashflow?->net_cash_flow_before ?? 0),
                    'net_cash_flow_after' => (float) ($cashflow?->net_cash_flow_after ?? 0),
                    'installment_proposed' => (float) ($cashflow?->installment_proposed_amount ?? 0),
                    'dsr' => (float) ($evaluation->stage_summaries['cashflow']['dsr'] ?? 0),
                    'max_loan' => (float) ($evaluation->stage_summaries['cashflow']['max_loan'] ?? 0),
                ],
                'neraca' => [
                    'total_assets' => (float) ($evaluation->isWirausaha() ? ($balanceSheet?->total_assets ?? 0) : 0),
                    'total_liabilities' => (float) ($evaluation->isWirausaha() ? ($balanceSheet?->total_liabilities ?? 0) : 0),
                    'modal_usaha' => (float) ($evaluation->isWirausaha() ? ($balanceSheet?->modal_usaha ?? 0) : 0),
                    'dar' => (float) ($evaluation->isWirausaha() ? ($balanceSheet?->dar ?? 0) : 0),
                    'der' => (float) ($evaluation->isWirausaha() ? ($balanceSheet?->der ?? 0) : 0),
                ],
                'agunan' => [
                    'count' => $collaterals->count(),
                    'total_bank_value' => (float) $collaterals->sum(fn($c) => $c->pivot->bank_value ?? 0),
                    'coverage_ratio' => (float) ($evaluation->stage_summaries['agunan']['coverage_ratio'] ?? 0),
                ],
                'scoring' => [
                    'final_score' => (float) ($evaluation->final_score ?? 0),
                    'total_points' => (float) ($scoringV2Result['total_points'] ?? 0),
                    'percentage' => (float) ($scoringV2Result['percentage'] ?? 0),
                    'base_grade' => (string) ($scoringV2Result['base_grade'] ?? 'E'),
                    'final_grade' => (string) ($scoringV2Result['final_grade'] ?? 'E'),
                    'component_scores' => $scores->mapWithKeys(fn($s) => [$s->component => (float) $s->score])->all(),
                ],
                'scoring_v2' => $scoringV2Result,
                'prudential_checks' => $evaluation->getPrudentialChecks(),
                'submitted_by' => [
                    'id' => $user->id,
                    'name' => $user->name,
                ],
                'submitted_at' => now()->toIso8601String(),
            ];

            $evaluation->approval_status = 'pending';
            $evaluation->submitted_at = now();
            $evaluation->submitted_snapshot = $snapshot;
            $evaluation->save();

            // Persist immutable EvaluationScoreSnapshot row
            if (Schema::hasTable('evaluation_score_snapshots')) {
                EvaluationScoreSnapshot::create([
                    'evaluation_v2_id' => $evaluation->id,
                    'scorecard_version' => (string) ($scoringV2Result['version'] ?? config('scoring_v2.version', 'v2.0')),
                    'base_grade' => (string) ($scoringV2Result['base_grade'] ?? 'E'),
                    'final_grade' => (string) ($scoringV2Result['final_grade'] ?? 'E'),
                    'total_points' => (float) ($scoringV2Result['total_points'] ?? 0),
                    'percentage' => (float) ($scoringV2Result['percentage'] ?? 0),
                    'snapshot_data' => $scoringV2Result,
                    'created_by' => $user->id,
                ]);
            }

            // Record review action
            EvaluationV2Review::create([
                'evaluation_v2_id' => $evaluation->id,
                'reviewer_id' => $user->id,
                'decision' => 'sent',
                'notes' => 'Dikirim untuk persetujuan atasan.',
            ]);

            // Create v1 marquee notification
            $customerName = $customer?->name ?? 'N/A';
            EvaluationNotification::create([
                'message' => "AO {$user->name} baru saja mengirim persetujuan evaluasi an. {$customerName}",
            ]);

            activity()
                ->performedOn($evaluation)
                ->causedBy($user)
                ->log('Evaluation submitted for supervisor approval');

            return $evaluation->fresh();
        });
    }

    /**
     * Pull back pending evaluation to draft by assigned AO
     */
    public function pullBack(EvaluationV2 $evaluation, User $user): EvaluationV2
    {
        if ($user->cannot('pullBack', $evaluation)) {
            throw new HttpException(403, 'Evaluasi tidak dapat ditarik kembali.');
        }

        return DB::transaction(function () use ($evaluation, $user) {
            $evaluation->approval_status = 'draft';
            $evaluation->save();

            EvaluationV2Review::create([
                'evaluation_v2_id' => $evaluation->id,
                'reviewer_id' => $user->id,
                'decision' => 'pulled_back',
                'notes' => 'Ditarik kembali ke draft oleh AO.',
            ]);

            activity()
                ->performedOn($evaluation)
                ->causedBy($user)
                ->log('Evaluation pulled back from pending to draft');

            return $evaluation->fresh();
        });
    }
}
