<?php

namespace App\Services\Evaluations;

use App\Models\EvaluationV2;
use App\Models\EvaluationV2BalanceSheet;
use App\Services\LoanCalculatorService;
use App\Services\StageWarningService;
use Illuminate\Support\Facades\DB;

class NeracaStageService
{
    public function __construct(
        protected LoanCalculatorService $calculator,
        protected StageWarningService $warningService
    ) {}

    public function save(EvaluationV2 $evaluation, array $validated, bool $markCompleted = true): StageResult
    {
        return DB::transaction(function () use ($evaluation, $validated, $markCompleted) {
            // Extract custom assets
            $customAssets = $validated['custom_assets'] ?? null;
            unset($validated['custom_assets']);

            // Sync custom assets if provided
            if ($customAssets !== null) {
                $evaluation->customAssets()->delete();
                foreach ($customAssets as $ca) {
                    if (!empty($ca['name']) || !empty($ca['type'])) {
                        $price = (float) str_replace(['.', ','], '', (string) ($ca['estimated_price'] ?? 0));
                        $evaluation->customAssets()->create([
                            'name' => $ca['name'] ?? '-',
                            'type' => $ca['type'] ?? '-',
                            'estimated_price' => $price,
                        ]);
                    }
                }
            }

            // Total custom assets
            $totalCustomAssets = (float) $evaluation->customAssets()->sum('estimated_price');

            // Extract other assets (Section C)
            $otherAssets = $validated['other_assets'] ?? $validated['other_assets_details'] ?? null;
            unset($validated['other_assets'], $validated['other_assets_details']);

            $cleanOtherAssets = null;
            $totalOtherAssets = 0;
            if ($otherAssets !== null && is_array($otherAssets)) {
                $cleanOtherAssets = [];
                foreach ($otherAssets as $oa) {
                    if (is_array($oa)) {
                        $name = trim((string) ($oa['name'] ?? ''));
                        $type = trim((string) ($oa['type'] ?? ''));
                        $price = (float) str_replace(['.', ','], '', (string) ($oa['estimated_price'] ?? 0));
                        if ($name !== '' || $type !== '' || $price > 0) {
                            $cleanOtherAssets[] = [
                                'name' => $name ?: '-',
                                'type' => $type ?: 'Lainnya',
                                'estimated_price' => $price,
                            ];
                            $totalOtherAssets += $price;
                        }
                    }
                }
            }

            // Assets computation
            $kasUsaha = (float) ($validated['kas_usaha'] ?? 0);
            $piutangUsaha = (float) ($validated['piutang_usaha'] ?? 0);
            $persediaan = (float) ($validated['persediaan'] ?? 0);

            if ($cleanOtherAssets !== null) {
                $gold = 0.0;
                $receivables = 0.0;
                $otherAssetsBefore = $totalOtherAssets;
                $otherAssetsDetails = $cleanOtherAssets;
            } else {
                $gold = (float) ($validated['gold_before'] ?? 0);
                $receivables = (float) ($validated['receivables_before'] ?? 0);
                $otherAssetsBefore = (float) ($validated['other_assets_before'] ?? 0);
                $otherAssetsDetails = $evaluation->balanceSheet?->other_assets_details;
                $totalOtherAssets = $gold + $receivables + $otherAssetsBefore;
            }

            $totalAktivaLancar = $kasUsaha + $piutangUsaha + $persediaan;
            $totalAssets = $totalAktivaLancar + $totalCustomAssets + $totalOtherAssets;

            // Liabilities computation using SLIK external loans
            $totalExternalLoans = (float) $evaluation->loans()->sum('outstanding_balance');
            $kewajibanLancar = (float) ($validated['kewajiban_lancar'] ?? 0);
            $kewajibanJangkaPanjang = (float) ($validated['kewajiban_jangka_panjang'] ?? 0);
            $liabThirdParty = (float) ($validated['liab_third_party_before'] ?? 0);
            $liabBpr = (float) ($validated['liab_bpr_before'] ?? 0);
            $liabOther = (float) ($validated['liab_other_before'] ?? 0);

            $totalKewajibanLancar = $totalExternalLoans + $kewajibanLancar + $liabThirdParty + $liabBpr + $liabOther;

            // Laba berjalan from cashflow or neraca input
            $cashflow = $evaluation->cashflow()->first() ?? $evaluation->cashflow;
            if ($cashflow) {
                $labaBerjalan = (float) $cashflow->cash_in_business_before - (float) $cashflow->biz_total_before;
            } else {
                $labaBerjalan = (float) ($validated['profit_current_before'] ?? 0);
            }

            // Modal usaha
            $totalOtherLiabilities = $totalKewajibanLancar + $kewajibanJangkaPanjang + $labaBerjalan;
            $modalUsaha = $totalAssets - $totalOtherLiabilities;
            if (isset($validated['modal_usaha']) && (float) $validated['modal_usaha'] > 0 && empty($modalUsaha)) {
                $modalUsaha = (float) $validated['modal_usaha'];
            }

            // DAR & DER
            $dar = $this->calculator->calculateDar($totalExternalLoans, $totalAssets);
            $der = $this->calculator->calculateDer($totalExternalLoans, $modalUsaha);

            // Upsert Balance Sheet
            $balanceSheetAttributes = array_merge($validated, [
                'kas_usaha' => $kasUsaha,
                'piutang_usaha' => $piutangUsaha,
                'persediaan' => $persediaan,
                'gold_before' => $gold,
                'receivables_before' => $receivables,
                'other_assets_before' => $otherAssetsBefore,
                'other_assets_details' => $otherAssetsDetails,
                'kewajiban_lancar' => $kewajibanLancar,
                'kewajiban_jangka_panjang' => $kewajibanJangkaPanjang,
                'modal_usaha' => $modalUsaha,
                'total_assets' => $totalAssets,
                'dar' => $dar,
                'der' => $der,
            ]);

            $balanceSheet = $evaluation->balanceSheet()->updateOrCreate(
                ['evaluation_v2_id' => $evaluation->id],
                $balanceSheetAttributes
            );

            // Summary
            $summary = [
                'total_assets' => (float) $totalAssets,
                'modal_usaha' => (float) $modalUsaha,
                'dar' => (float) $dar,
                'der' => (float) $der,
            ];

            $completedAt = $evaluation->stage_completed_at ?? [];
            if ($markCompleted || isset($completedAt['neraca'])) {
                $completedAt['neraca'] = now()->toDateTimeString();
                $evaluation->stage_completed_at = $completedAt;
            }

            $summaries = $evaluation->stage_summaries ?? [];
            $summaries['neraca'] = $summary;
            $evaluation->stage_summaries = $summaries;

            $evaluation->save();

            // Warnings
            $this->warningService->setWarnings($evaluation, 'neraca');
            $this->warningService->clearWarning($evaluation, 'neraca');

            activity()
                ->performedOn($evaluation)
                ->log('Evaluation Neraca stage completed');

            return new StageResult($evaluation->fresh(['balanceSheet', 'customAssets']), $summary);
        });
    }
}
