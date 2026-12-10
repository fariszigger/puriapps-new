<?php

namespace App\Services\Evaluations;

use App\Models\EvaluationV2;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RenewalService
{
    public function renew(EvaluationV2 $previousEvaluation, User $user): EvaluationV2
    {
        return DB::transaction(function () use ($previousEvaluation, $user) {
            if ($previousEvaluation->approval_status !== 'approved') {
                throw ValidationException::withMessages([
                    'status' => 'Perpanjangan hanya dapat dilakukan dari evaluasi yang telah disetujui.',
                ]);
            }

            if ($previousEvaluation->user_id && $previousEvaluation->user_id !== $user->id && ! $user->hasRole('Admin')) {
                throw ValidationException::withMessages([
                    'user' => 'Hanya petugas AO pembuat evaluasi yang dapat melakukan perpanjangan pinjaman.',
                ]);
            }

            // Copy attributes excluding loan amount/term/rate and decision fields
            $attributes = $previousEvaluation->toArray();

            unset(
                $attributes['id'],
                $attributes['hash'],
                $attributes['created_at'],
                $attributes['updated_at'],
                $attributes['deleted_at'],
                $attributes['loan_amount'],
                $attributes['loan_term_months'],
                $attributes['loan_interest_rate'],
                $attributes['investment_plan_cost'],
                $attributes['investment_available_funds'],
                $attributes['investment_required_funds'],
                $attributes['approved_amount'],
                $attributes['approved_tenor'],
                $attributes['approved_interest_rate'],
                $attributes['approval_note'],
                $attributes['approval_user_id'],
                $attributes['decided_at'],
                $attributes['rejection_reason'],
                $attributes['submitted_at'],
                $attributes['submitted_snapshot'],
                $attributes['final_score'],
                $attributes['char_total_score'],
                $attributes['cap_total_score'],
                $attributes['capital_total_score'],
                $attributes['condition_total_score'],
                $attributes['col_total_score']
            );

            $attributes['application_id'] = 'BPRPURI/' . date('Ymd') . '/' . strtoupper(bin2hex(random_bytes(3)));
            $attributes['evaluation_date'] = now()->toDateString();
            $attributes['approval_status'] = 'draft';
            $attributes['stage_completed_at'] = [];
            $attributes['stage_warnings'] = [];
            $attributes['stage_summaries'] = [];
            $attributes['renewed_from_id'] = $previousEvaluation->id;
            $attributes['user_id'] = $user->id;

            $newEvaluation = EvaluationV2::create($attributes);

            // Copy guarantors
            foreach ($previousEvaluation->guarantors as $g) {
                $newEvaluation->guarantors()->create([
                    'name' => $g->name,
                    'relationship' => $g->relationship,
                ]);
            }

            // Copy SLIK loans with is_verified = false
            foreach ($previousEvaluation->loans as $loan) {
                $loanData = $loan->toArray();
                unset($loanData['id'], $loanData['evaluation_v2_id'], $loanData['created_at'], $loanData['updated_at']);
                $loanData['is_verified'] = false;
                $newEvaluation->loans()->create($loanData);
            }

            // Copy Cashflow as baseline
            if ($previousEvaluation->cashflow) {
                $cfData = $previousEvaluation->cashflow->toArray();
                unset($cfData['id'], $cfData['evaluation_v2_id'], $cfData['created_at'], $cfData['updated_at']);
                $newEvaluation->cashflow()->create($cfData);
            }

            // Copy Balance Sheet as baseline
            if ($previousEvaluation->balanceSheet) {
                $bsData = $previousEvaluation->balanceSheet->toArray();
                unset($bsData['id'], $bsData['evaluation_v2_id'], $bsData['created_at'], $bsData['updated_at']);
                $newEvaluation->balanceSheet()->create($bsData);
            }

            // Copy Custom Assets
            foreach ($previousEvaluation->customAssets as $asset) {
                $newEvaluation->customAssets()->create([
                    'name' => $asset->name,
                    'type' => $asset->type,
                    'estimated_price' => $asset->estimated_price,
                ]);
            }

            // Re-attach collaterals with pivot price pre-filled from previous evaluation's pivot
            foreach ($previousEvaluation->collaterals as $collateral) {
                $newEvaluation->collaterals()->attach($collateral->id, [
                    'market_value' => $collateral->pivot->market_value,
                    'bank_value' => $collateral->pivot->bank_value,
                ]);
            }

            activity()
                ->performedOn($newEvaluation)
                ->causedBy($user)
                ->log("Evaluation renewed from #{$previousEvaluation->id}");

            return $newEvaluation;
        });
    }
}
