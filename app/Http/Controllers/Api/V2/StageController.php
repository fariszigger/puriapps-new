<?php

namespace App\Http\Controllers\Api\V2;

use App\Http\Controllers\Controller;
use App\Http\Requests\EvaluationV2\AttachCollateralRequest;
use App\Http\Requests\EvaluationV2\SaveCashflowRequest;
use App\Http\Requests\EvaluationV2\SaveDataRequest;
use App\Http\Requests\EvaluationV2\SaveNeracaRequest;
use App\Http\Requests\EvaluationV2\SaveScoringRequest;
use App\Http\Requests\EvaluationV2\StoreLoanRequest;
use App\Http\Requests\EvaluationV2\UpdateLoanRequest;
use App\Models\CollateralV2;
use App\Models\EvaluationV2;
use App\Models\EvaluationV2Loan;
use App\Services\Evaluations\AgunanStageService;
use App\Services\Evaluations\CashFlowStageService;
use App\Services\Evaluations\DataStageService;
use App\Services\Evaluations\NeracaStageService;
use App\Services\Evaluations\ScoringStageService;
use App\Services\Evaluations\SlikStageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StageController extends Controller
{
    /**
     * Show stage specific data
     */
    public function showStage(Request $request, EvaluationV2 $evaluation, string $stage): JsonResponse
    {
        if ($request->user()->cannot('view', $evaluation)) {
            abort(403);
        }

        $data = match ($stage) {
            'data' => [
                'evaluation' => $evaluation,
                'guarantors' => $evaluation->guarantors,
            ],
            'slik' => [
                'loans' => $evaluation->loans,
                'summary' => $evaluation->stage_summaries['slik'] ?? null,
            ],
            'cashflow' => [
                'cashflow' => $evaluation->cashflow,
                'summary' => $evaluation->stage_summaries['cashflow'] ?? null,
            ],
            'neraca' => [
                'balance_sheet' => $evaluation->balanceSheet,
                'custom_assets' => $evaluation->customAssets,
                'summary' => $evaluation->stage_summaries['neraca'] ?? null,
            ],
            'agunan' => [
                'collaterals' => $evaluation->collaterals()->with('photos')->get(),
                'summary' => $evaluation->stage_summaries['agunan'] ?? null,
            ],
            'scoring' => [
                'scores' => $evaluation->scores,
                'final_score' => $evaluation->final_score,
                'summary' => $evaluation->stage_summaries['scoring'] ?? null,
            ],
            default => abort(404, "Tahap {$stage} tidak ditemukan"),
        };

        return response()->json([
            'status' => 'success',
            'stage' => $stage,
            'data' => $data,
        ]);
    }

    /**
     * Save stage data
     */
    public function saveStage(Request $request, EvaluationV2 $evaluation, string $stage): JsonResponse
    {
        if ($request->user()->cannot('update', $evaluation)) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengubah tahap evaluasi ini.');
        }

        $result = match ($stage) {
            'data' => app(DataStageService::class)->save(
                $evaluation,
                app(SaveDataRequest::class)->validateResolved()
            ),
            'cashflow' => app(CashFlowStageService::class)->save(
                $evaluation,
                app(SaveCashflowRequest::class)->validateResolved()
            ),
            'neraca' => app(NeracaStageService::class)->save(
                $evaluation,
                app(SaveNeracaRequest::class)->validateResolved()
            ),
            'scoring' => app(ScoringStageService::class)->save(
                $evaluation,
                app(SaveScoringRequest::class)->validateResolved()
            ),
            'agunan' => app(AgunanStageService::class)->complete($evaluation),
            'slik' => app(SlikStageService::class)->complete($evaluation),
            default => abort(404, "Tahap {$stage} tidak valid"),
        };

        return response()->json([
            'status' => 'success',
            'message' => "Tahap {$stage} berhasil disimpan.",
            'data' => $result,
        ]);
    }

    /**
     * Add external loan in SLIK stage
     */
    public function addLoan(StoreLoanRequest $request, EvaluationV2 $evaluation, SlikStageService $service): JsonResponse
    {
        if ($request->user()->cannot('update', $evaluation)) {
            abort(403);
        }

        $loan = $service->addLoan($evaluation, $request->validated());

        return response()->json([
            'status' => 'success',
            'message' => 'Fasilitas pinjaman berhasil ditambahkan.',
            'data' => $loan,
        ], 201);
    }

    /**
     * Update external loan in SLIK stage
     */
    public function updateLoan(UpdateLoanRequest $request, EvaluationV2 $evaluation, EvaluationV2Loan $loan, SlikStageService $service): JsonResponse
    {
        if ($request->user()->cannot('update', $evaluation)) {
            abort(403);
        }

        $updated = $service->updateLoan($evaluation, $loan, $request->validated());

        return response()->json([
            'status' => 'success',
            'message' => 'Fasilitas pinjaman berhasil diperbarui.',
            'data' => $updated,
        ]);
    }

    /**
     * Delete external loan in SLIK stage
     */
    public function deleteLoan(Request $request, EvaluationV2 $evaluation, EvaluationV2Loan $loan, SlikStageService $service): JsonResponse
    {
        if ($request->user()->cannot('update', $evaluation)) {
            abort(403);
        }

        $service->deleteLoan($evaluation, $loan);

        return response()->json([
            'status' => 'success',
            'message' => 'Fasilitas pinjaman berhasil dihapus.',
        ]);
    }

    /**
     * Attach collateral in Agunan stage
     */
    public function attachCollateral(AttachCollateralRequest $request, EvaluationV2 $evaluation, CollateralV2 $collateral, AgunanStageService $service): JsonResponse
    {
        if ($request->user()->cannot('update', $evaluation)) {
            abort(403);
        }

        $marketValue = $request->input('market_value') ? (float) $request->input('market_value') : null;
        $service->attach($evaluation, $collateral, $marketValue);

        return response()->json([
            'status' => 'success',
            'message' => 'Agunan berhasil dipasangkan ke evaluasi.',
        ]);
    }

    /**
     * Update pivot market value in Agunan stage
     */
    public function updateCollateralValue(Request $request, EvaluationV2 $evaluation, CollateralV2 $collateral, AgunanStageService $service): JsonResponse
    {
        if ($request->user()->cannot('update', $evaluation)) {
            abort(403);
        }

        $request->validate(['market_value' => 'required|numeric|min:0']);
        $service->updateValue($evaluation, $collateral, (float) $request->input('market_value'));

        return response()->json([
            'status' => 'success',
            'message' => 'Nilai pasar evaluasi agunan berhasil diperbarui.',
        ]);
    }

    /**
     * Detach collateral from evaluation
     */
    public function detachCollateral(Request $request, EvaluationV2 $evaluation, CollateralV2 $collateral, AgunanStageService $service): JsonResponse
    {
        if ($request->user()->cannot('update', $evaluation)) {
            abort(403);
        }

        $service->detach($evaluation, $collateral);

        return response()->json([
            'status' => 'success',
            'message' => 'Agunan berhasil dilepas dari evaluasi.',
        ]);
    }
}
