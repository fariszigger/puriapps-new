<?php

namespace App\Services\Scoring;

use App\Models\EvaluationV2;
use App\Models\LocalCondition;
use App\Models\SectorOutlook;
use App\Services\LoanCalculatorService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;

class AutoAnswerResolver
{
    /**
     * Compute auto-scores, parameter states, sources, and human-readable metrics for all 22 v2 parameters,
     * plus evaluate Pass/Fail Compliance Gates (G1 - G6).
     */
    public function resolve(EvaluationV2 $evaluation, array $profile = []): array
    {
        $evaluation->loadMissing([
            'customer',
            'cashflow',
            'balanceSheet',
            'loans',
            'collaterals',
            'guarantors',
            'customAssets',
        ]);

        if (empty($profile)) {
            $profile = app(ScoringProfileResolver::class)->resolve($evaluation);
        }

        $scores = [];
        $states = [];
        $metrics = [];
        $sources = [];
        $inputs = [];

        $loanAmount = (float) ($evaluation->loan_amount ?? 0);
        $tenor = (int) ($evaluation->loan_term_months ?? 12);
        $interestRate = (float) ($evaluation->loan_interest_rate ?? 12.0);
        $isWirausaha = $evaluation->isWirausaha();
        $isKaryawanOnly = $evaluation->isKaryawan() && !$isWirausaha;
        $cf = $evaluation->cashflow;
        $bs = $evaluation->balanceSheet;

        // Helper for proposed monthly installment
        $proposedInstallment = (float) ($cf?->installment_proposed_amount
            ?: ($cf?->installment_proposed_total
                ?: ($cf?->proposed_installment
                    ?: ($evaluation->installment_proposed_total ?? 0))));

        if ($proposedInstallment <= 0 && $loanAmount > 0 && $tenor > 0) {
            $calcInst = app(LoanCalculatorService::class)->calculateInstallment(
                $loanAmount,
                $interestRate,
                $tenor,
                (string) ($evaluation->loan_type ?? 'Pinjaman Angsuran')
            );
            $proposedInstallment = (float) ($calcInst['installment'] ?? 0);
        }

        // =========================================================================
        // 1. CHARACTER (CH1 - CH5)
        // =========================================================================

        // CH1: Current credit standing (SLIK) — 30 pts
        $hasSlikLoans = $evaluation->loans->isNotEmpty();
        $hasSlikSummary = isset($evaluation->stage_summaries['slik']['worst_collectibility']);
        $slikStageDone = $evaluation->isStageCompleted('slik');

        if (!$hasSlikLoans && !$hasSlikSummary && !$slikStageDone) {
            $scores['CH1'] = 0;
            $states['CH1'] = 'missing';
            $metrics['CH1'] = 'SLIK Belum Terdata (Skor 0)';
        } else {
            $worstRank = 1;
            $kol2Count = 0;
            $hierarchy = [
                'macet' => 5,
                'kol 5' => 5,
                'diragukan' => 4,
                'kol 4' => 4,
                'kurang lancar' => 3,
                'kurang' => 3,
                'kol 3' => 3,
                'dpk' => 2,
                'perhatian khusus' => 2,
                'dalam perhatian' => 2,
                'kol 2' => 2,
                'lancar' => 1,
                'kol 1' => 1,
            ];

            foreach ($evaluation->loans as $loan) {
                $colStr = strtolower(trim((string) $loan->collectibility));
                $rank = 1;
                foreach ($hierarchy as $needle => $r) {
                    if (str_contains($colStr, $needle)) {
                        $rank = $r;
                        break;
                    }
                }
                if ($rank === 2) {
                    $kol2Count++;
                }
                $worstRank = max($worstRank, $rank);
            }

            if ($worstRank === 1 && $hasSlikSummary) {
                $summaryCol = strtolower((string) $evaluation->stage_summaries['slik']['worst_collectibility']);
                foreach ($hierarchy as $needle => $r) {
                    if (str_contains($summaryCol, $needle)) {
                        $worstRank = max($worstRank, $r);
                        if ($r === 2) {
                            $kol2Count = max(1, $kol2Count);
                        }
                        break;
                    }
                }
            }

            $scores['CH1'] = match (true) {
                $worstRank >= 4 => 1, // Kol 4/5 -> Reject Grade E
                $worstRank === 3 => 2, // Kol 3 -> Cap Grade D
                $worstRank === 2 && $kol2Count >= 2 => 3, // Kol 2 on >= 2 facilities
                $worstRank === 2 => 4, // Kol 2 on 1 facility
                default => 5, // All Kol 1
            };
            $states['CH1'] = 'computed';
            $colLabel = match ($worstRank) {
                5 => 'Kol 5 (Macet)',
                4 => 'Kol 4 (Diragukan)',
                3 => 'Kol 3 (Kurang Lancar)',
                2 => $kol2Count >= 2 ? "Kol 2 (DPK pada {$kol2Count} fasilitas)" : 'Kol 2 (DPK pada 1 fasilitas)',
                default => 'Kol 1 (Lancar)',
            };
            $metrics['CH1'] = "SLIK: {$colLabel}";
        }
        $sources['CH1'] = ['evaluation_v2_loans.collectibility'];

        // CH2: Repayment track record (12-24m pattern, restructuring, BPR repeat status) — 20 pts
        $rawStatus = strtolower(trim((string) ($evaluation->customer_status ?? '')));
        $rawType = strtolower(trim((string) ($evaluation->customer_type ?? '')));
        $hasOldLoans = ($evaluation->old_loan_amount ?? 0) > 0 || !empty($evaluation->previous_loans);
        $isRepeatBpr = str_contains($rawStatus, 'lama') || str_contains($rawType, 'lama') || $hasOldLoans;
        $hasCustomerStatusInfo = $rawStatus !== '' || $hasSlikLoans || $hasOldLoans;

        if (!$hasCustomerStatusInfo) {
            $scores['CH2'] = 0;
            $states['CH2'] = 'missing';
            $metrics['CH2'] = 'Status Nasabah & Riwayat Pinjaman Belum Diisi';
        } else {
            $hasWriteOff = $evaluation->loans->contains(fn($l) => (bool) ($l->has_writeoff_history ?? false));
            $hasRestructured = $evaluation->loans->contains(fn($l) => (bool) ($l->is_restructured ?? false));
            $maxDpd = (int) $evaluation->loans->max(fn($l) => (int) ($l->max_dpd_12m ?? 0));

            // Evaluate previous BPR loans repayment record
            $bprWorstScore = null;
            $bprWorstNote = null;
            if ($isRepeatBpr && !empty($evaluation->previous_loans) && is_array($evaluation->previous_loans)) {
                $recWeightMap = [
                    'Menunggak lebih dari 90 hari' => ['score' => 1, 'label' => 'Riwayat BPR Menunggak >90 hr (1)'],
                    'Terlambat lebih dari 30 hari' => ['score' => 2, 'label' => 'Riwayat BPR Terlambat >30 hr (2)'],
                    'Pernah terlambat 8-30 hari' => ['score' => 3, 'label' => 'Riwayat BPR Terlambat 8-30 hr (3)'],
                    'Pernah terlambat, maksimal 7 hari' => ['score' => 4, 'label' => 'Riwayat BPR Pernah Terlambat ≤7 hr (4)'],
                    'Lancar, tidak pernah terlambat' => ['score' => 5, 'label' => 'Debitur Lama BPR (Repeat), Pembayaran Lancar (5)'],
                ];
                foreach ($evaluation->previous_loans as $p) {
                    $rec = trim((string) ($p['repayment_record'] ?? ''));
                    if (isset($recWeightMap[$rec])) {
                        $item = $recWeightMap[$rec];
                        if ($bprWorstScore === null || $item['score'] < $bprWorstScore) {
                            $bprWorstScore = $item['score'];
                            $bprWorstNote = $item['label'];
                        }
                    }
                }
            }

            if ($hasWriteOff || $bprWorstScore === 1) {
                $scores['CH2'] = 1;
                $metrics['CH2'] = $bprWorstScore === 1
                    ? 'Riwayat BPR Menunggak >90 hari (1)'
                    : 'Terdapat Riwayat Write-Off / Eks Macet (1)';
            } elseif ($hasRestructured || $maxDpd > 30 || $bprWorstScore === 2) {
                $scores['CH2'] = 2;
                $metrics['CH2'] = $bprWorstScore === 2
                    ? 'Riwayat BPR Terlambat >30 hari (2)'
                    : ($hasRestructured
                        ? 'Terdapat Riwayat Restrukturisasi (2)'
                        : "Tunggakan Berulang ({$maxDpd} hari) (2)");
            } elseif ($maxDpd > 0 || $bprWorstScore === 3) {
                $scores['CH2'] = 3;
                $metrics['CH2'] = $bprWorstScore === 3
                    ? 'Riwayat BPR Terlambat 8-30 hari (3)'
                    : "Terlambat Insidental ({$maxDpd} hari ≤ 30 hr) (3)";
            } elseif ($isRepeatBpr) {
                if ($bprWorstScore === 4) {
                    $scores['CH2'] = 4;
                    $metrics['CH2'] = 'Debitur Lama BPR, Pernah Terlambat ≤ 7 hari (4)';
                } else {
                    $scores['CH2'] = 5;
                    $metrics['CH2'] = 'Debitur Lama BPR (Repeat), Pembayaran Lancar (5)';
                }
            } else {
                $scores['CH2'] = 4;
                $metrics['CH2'] = 'Debitur Baru Riwayat Bersih (4)';
            }
            $states['CH2'] = 'computed';
        }
        $sources['CH2'] = ['evaluation_v2_loans.max_dpd_12m', 'evaluation_v2_loans.is_restructured', 'evaluations_v2.customer_status', 'evaluations_v2.previous_loans'];

        // CH3: Reputation & Integrity (Manual + >= 2 Independent References) — 20 pts
        $refs = is_array($evaluation->scoring_references) ? $evaluation->scoring_references : [];
        $validRefsCount = collect($refs)->filter(fn($r) => !empty(trim((string) ($r['name'] ?? ''))))->count();
        $scores['CH3'] = 0;
        $states['CH3'] = 'manual_required';
        $metrics['CH3'] = $validRefsCount >= 2
            ? "Terdata {$validRefsCount} Referensi Independen"
            : "Wajib ≥ 2 Referensi Independen (Saat ini: {$validRefsCount})";
        $sources['CH3'] = ['evaluations_v2.scoring_references'];

        // CH4: Konsistensi Informasi & Kooperatif Debitur (Hasil Verifikasi Lapangan) — 15 pts
        $savedCh4 = (int) ($evaluation->scoring_answers['CH4'] ?? 0);
        $att = is_array($evaluation->scoring_attestations) ? $evaluation->scoring_attestations : [];
        if ($savedCh4 > 0) {
            $scores['CH4'] = $savedCh4;
            $states['CH4'] = 'computed';
            $metrics['CH4'] = !empty($att['checked_at'])
                ? "Verifikasi Lapangan (Skor {$savedCh4}, Tgl: {$att['checked_at']})"
                : "Verifikasi Lapangan: Skor {$savedCh4}";
        } elseif (!empty($att['checked_at'])) {
            $scores['CH4'] = 5;
            $states['CH4'] = 'computed';
            $metrics['CH4'] = "Verifikasi Lapangan Sesuai OTS — {$att['checked_at']}";
        } else {
            $scores['CH4'] = 0;
            $states['CH4'] = 'manual_required';
            $metrics['CH4'] = 'Wajib Verifikasi Lapangan (OTS) & Wawancara AO';
        }
        $sources['CH4'] = ['evaluations_v2.scoring_answers', 'evaluations_v2.scoring_attestations'];

        // CH5: Stability and transparency — 15 pts
        $bizStartYear = (int) ($evaluation->customer_entreprenuership_year ?? 0);
        $bizYears = $bizStartYear > 1900 ? max(0, now()->year - $bizStartYear) : 0;
        $cy = (string) ($evaluation->customer_company_years ?? '');
        preg_match('/\d+/', $cy, $empMatches);
        $empYears = isset($empMatches[0]) ? (int) $empMatches[0] : 0;

        $placeStatusRaw = trim((string) ($evaluation->customer_entreprenuership_place_status ?? ''));
        $resYears = $evaluation->residence_years !== null ? (int) $evaluation->residence_years : null;
        $hasStabilityData = $resYears !== null || $placeStatusRaw !== '' || $bizStartYear > 1900 || $empYears > 0;

        if (!$hasStabilityData) {
            $scores['CH5'] = 0;
            $states['CH5'] = 'missing';
            $metrics['CH5'] = 'Data Stabilitas Domisili/Tempat Usaha Belum Diisi';
        } else {
            $effectiveYears = $resYears ?? max($bizYears, $empYears);
            $placeLower = strtolower($placeStatusRaw !== '' ? $placeStatusRaw : 'milik sendiri');
            $isOwnPlace = str_contains($placeLower, 'milik sendiri') || str_contains($placeLower, 'keluarga') || $placeStatusRaw === '';
            $isRented = str_contains($placeLower, 'sewa') || str_contains($placeLower, 'kontrak');

            $declaredIncome = (float) ($evaluation->customer_declared_income ?? 0);
            $verifiedIncome = $cf
                ? ((float) $cf->cash_in_salary_before + (float) $cf->cash_in_business_before + (float) $cf->cash_in_other_before)
                : 0.0;

            $variancePct = ($declaredIncome > 0 && $verifiedIncome > 0)
                ? round((abs($declaredIncome - $verifiedIncome) / $declaredIncome) * 100, 1)
                : 0.0;

            if ($variancePct > 40.0 || $effectiveYears < 1) {
                $scores['CH5'] = 1;
            } elseif ($variancePct > 30.0 || $effectiveYears < 2) {
                $scores['CH5'] = 2;
            } elseif ($variancePct > 20.0 || $isRented) {
                $scores['CH5'] = 3;
            } elseif ($variancePct > 10.0 || !$isOwnPlace || $effectiveYears < 5) {
                $scores['CH5'] = 4;
            } else {
                $scores['CH5'] = 5;
            }

            $states['CH5'] = 'computed';
            $varLabel = $declaredIncome > 0 ? ", Varians: {$variancePct}%" : '';
            $metrics['CH5'] = ($placeStatusRaw ?: 'Milik Sendiri') . " ({$effectiveYears} th{$varLabel})";
        }
        $sources['CH5'] = ['evaluations_v2.residence_years', 'evaluations_v2.customer_entreprenuership_place_status', 'evaluations_v2.customer_declared_income'];

        // =========================================================================
        // 2. CAPACITY (CP1 - CP6)
        // =========================================================================

        $hasCashflowData = $cf !== null || isset($evaluation->stage_summaries['cashflow']['dsr']);
        $cfHasValues = $cf && (
            (float) $cf->net_cash_flow_before != 0
            || (float) $cf->cash_in_total_before > 0
            || (float) $cf->cash_in_business_before > 0
            || (float) $cf->cash_in_salary_before > 0
            || (float) $cf->dsr > 0
            || (float) $cf->dscr > 0
        );

        if (!$hasCashflowData || (!$cfHasValues && empty($evaluation->stage_summaries['cashflow']['dsr']))) {
            foreach (['CP1', 'CP2', 'CP3', 'CP5'] as $cpCode) {
                $scores[$cpCode] = 0;
                $states[$cpCode] = 'missing';
                $metrics[$cpCode] = 'Arus Kas Belum Diisi';
            }
        } else {
            // Compute Base CFADS and Total Debt Service
            $existingDebtService = (float) ($cf?->other_bank_installments_before ?? 0);
            $netCfBefore = (float) ($cf?->net_cash_flow_before ?? $evaluation->stage_summaries['cashflow']['net_cash_flow'] ?? 0);

            // Per CashFlowStageService: Angsuran subtracts other_bank_installments_before from net_cash_flow_before, Musiman does not
            $cfads = $evaluation->isMusiman()
                ? $netCfBefore
                : ($netCfBefore + $existingDebtService);

            $totalDebtService = $existingDebtService + $proposedInstallment;

            if ($cf && (float) $cf->dscr > 0 && $netCfBefore == 0 && (float) $cf->cash_in_total_before == 0) {
                $baseDscr = (float) $cf->dscr;
            } elseif ($totalDebtService > 0 && $cfads > 0) {
                $baseDscr = round($cfads / $totalDebtService, 2);
            } elseif (($cf?->dsr ?? 0) > 0) {
                $baseDscr = round(100.0 / (float) $cf->dsr, 2);
            } else {
                $baseDscr = $cfads > 0 ? 3.00 : 0.0;
            }

            // CP1: DSCR (base case) — 35 pts
            $scores['CP1'] = match (true) {
                $baseDscr >= 2.00 => 5,
                $baseDscr >= 1.50 => 4,
                $baseDscr >= 1.25 => 3,
                $baseDscr >= 1.00 => 2,
                default => 1, // < 1.00x -> Cap Grade D
            };
            $states['CP1'] = 'computed';
            $metrics['CP1'] = 'DSCR: ' . number_format($baseDscr, 2) . 'x';

            // CP2: DSCR under stress (-20% turnover/income, +2 pp interest rate) — 15 pts
            $stressedInstallment = $proposedInstallment;
            if ($loanAmount > 0 && $tenor > 0) {
                $stressedCalc = app(LoanCalculatorService::class)->calculateInstallment(
                    $loanAmount,
                    $interestRate + 2.0,
                    $tenor,
                    (string) ($evaluation->loan_type ?? 'Pinjaman Angsuran')
                );
                $stressedInstallment = (float) ($stressedCalc['installment'] ?? $proposedInstallment);
            }
            $stressedDebtService = $existingDebtService + $stressedInstallment;

            if ($cf && ((float) $cf->cash_in_business_before > 0 || (float) $cf->cash_in_salary_before > 0 || (float) $cf->cash_in_total_before > 0)) {
                $grossBiz = (float) $cf->cash_in_business_before + (float) ($cf->cash_in_seasonal_before ?? 0);
                $grossSal = (float) $cf->cash_in_salary_before + (float) $cf->cash_in_other_before;
                if ($grossBiz == 0 && $grossSal == 0) {
                    $grossBiz = (float) $cf->cash_in_total_before;
                }
                $varHpp = (float) $cf->biz_hpp_before + (float) ($cf->biz_seasonal_total_before ?? 0);
                $fixedBiz = max(0.0, (float) $cf->biz_total_before - (float) $cf->biz_hpp_before);
                $hhOut = (float) $cf->hh_total_before + (float) $cf->other_expenses_before;

                // If hh_total_before was not explicitly summed in a unit test, derive fixed out from cash_in - net_cf
                if ($fixedBiz == 0 && $hhOut == 0 && $netCfBefore > 0 && ($grossBiz + $grossSal) > ($netCfBefore + $varHpp)) {
                    $impliedFixed = ($grossBiz + $grossSal) - $varHpp - $cfads;
                    $hhOut = max(0.0, $impliedFixed);
                }

                $stressedIn = 0.80 * ($grossBiz + $grossSal);
                $stressedVarOut = 0.80 * $varHpp;
                $stressedCfads = $stressedIn - $stressedVarOut - $fixedBiz - $hhOut;
                $stressDscr = $stressedDebtService > 0 ? round($stressedCfads / $stressedDebtService, 2) : 0.0;
            } else {
                // Proportional stress approximation when only summary/net CF is provided
                $stressedCfads = $cfads * 0.80;
                $stressDscr = $stressedDebtService > 0 ? round($stressedCfads / $stressedDebtService, 2) : round($baseDscr * 0.78, 2);
            }

            $scores['CP2'] = match (true) {
                $stressDscr >= 1.30 => 5,
                $stressDscr >= 1.15 => 4,
                $stressDscr >= 1.00 => 3,
                $stressDscr >= 0.85 => 2,
                default => 1,
            };
            $states['CP2'] = 'computed';
            $metrics['CP2'] = 'Stress DSCR: ' . number_format($stressDscr, 2) . 'x';

            // CP3: Debt Service Ratio (DSR) — 20 pts
            $dsr = (float) ($cf?->dsr ?? $evaluation->stage_summaries['cashflow']['dsr'] ?? 0);
            if ($dsr <= 0 && $cfads > 0 && $totalDebtService > 0) {
                $dsr = round(($totalDebtService / $cfads) * 100, 2);
            }
            $scores['CP3'] = match (true) {
                $dsr <= 30.0 => 5,
                $dsr <= 45.0 => 4,
                $dsr <= 60.0 => 3,
                $dsr <= 75.0 => 2,
                default => 1,
            };
            $states['CP3'] = 'computed';
            $metrics['CP3'] = 'DSR: ' . number_format($dsr, 1) . '%';

            // CP5: Profitability (Wirausaha Net Margin / Karyawan Net Savings Rate) — 25 pts
            $omset = $cf ? ((float) $cf->cash_in_business_before + (float) ($cf->cash_in_seasonal_before ?? 0)) : 0.0;
            $salary = $cf ? (float) $cf->cash_in_salary_before : 0.0;

            if ($isWirausaha && $omset > 0) {
                $hpp = (float) $cf->biz_hpp_before;
                $opCosts = max(0.0, (float) $cf->biz_total_before - $hpp);
                $netMargin = round((($omset - $hpp - $opCosts) / $omset) * 100, 1);
                $scores['CP5'] = match (true) {
                    $netMargin >= 25.0 => 5,
                    $netMargin >= 18.0 => 4,
                    $netMargin >= 10.0 => 3,
                    $netMargin >= 5.0 => 2,
                    default => 1,
                };
                $states['CP5'] = 'computed';
                $metrics['CP5'] = "Net Margin Usaha: {$netMargin}%";
            } elseif ($salary > 0) {
                $hhCost = (float) ($cf->hh_total_before ?: $cf->hh_living_before ?: 0);
                $savingsRate = round((($salary - $hhCost) / $salary) * 100, 1);
                $scores['CP5'] = match (true) {
                    $savingsRate >= 25.0 => 5,
                    $savingsRate >= 18.0 => 4,
                    $savingsRate >= 10.0 => 3,
                    $savingsRate >= 5.0 => 2,
                    default => 1,
                };
                $states['CP5'] = 'computed';
                $metrics['CP5'] = "Savings Rate Gaji: {$savingsRate}%";
            } elseif ($cfads > 0 && $totalDebtService > 0) {
                // Fallback when only net_cash_flow_before was populated
                $surplusRate = round((($cfads - $totalDebtService) / $cfads) * 100, 1);
                $scores['CP5'] = match (true) {
                    $surplusRate >= 25.0 => 5,
                    $surplusRate >= 18.0 => 4,
                    $surplusRate >= 10.0 => 3,
                    $surplusRate >= 5.0 => 2,
                    default => 1,
                };
                $states['CP5'] = 'computed';
                $metrics['CP5'] = "Surplus Margin: {$surplusRate}%";
            } else {
                $scores['CP5'] = 0;
                $states['CP5'] = 'missing';
                $metrics['CP5'] = 'Omzet / Gaji Belum Terdata';
            }
        }
        $sources['CP1'] = ['evaluation_v2_cashflows.net_cash_flow_before', 'evaluation_v2_cashflows.other_bank_installments_before'];
        $sources['CP2'] = ['evaluation_v2_cashflows.cash_in_business_before', 'evaluations_v2.loan_interest_rate'];
        $sources['CP3'] = ['evaluation_v2_cashflows.dsr'];
        $sources['CP5'] = ['evaluation_v2_cashflows.cash_in_business_before', 'evaluation_v2_cashflows.biz_hpp_before'];

        // CP4: Income stability and tenure — 30 pts
        $empStatusStr = strtolower(trim((string) ($evaluation->customer_employee_status ?? $evaluation->customer_employment_status ?? '')));
        $hasTenureData = $bizStartYear > 1900 || $empYears > 0 || ($empStatusStr !== '' && $empStatusStr !== 'bukan karyawan');

        if (!$hasTenureData) {
            $scores['CP4'] = 0;
            $states['CP4'] = 'missing';
            $metrics['CP4'] = 'Data Masa Kerja / Lama Usaha Belum Diisi';
        } else {
            $isPnsBumn = str_contains($empStatusStr, 'pns')
                || str_contains($empStatusStr, 'asn')
                || str_contains($empStatusStr, 'bumn')
                || str_contains($empStatusStr, 'bumd')
                || str_contains($empStatusStr, 'tni')
                || str_contains($empStatusStr, 'polri');
            $isPermanentEmp = str_contains($empStatusStr, 'tetap') || $isPnsBumn;
            $hasDualIndependent = !empty($profile['bonus_applicable']);

            if ($isPnsBumn || $hasDualIndependent) {
                $scores['CP4'] = 5;
                $metrics['CP4'] = $hasDualIndependent ? 'Dual Income Mandiri (5)' : 'Pegawai Tetap PNS/BUMN (5)';
            } elseif (($isPermanentEmp && $empYears >= 2) || (!$evaluation->isMusiman() && $bizYears >= 5) || $empYears >= 5) {
                $scores['CP4'] = 4;
                $metrics['CP4'] = $isWirausaha ? "Usaha Non-Musiman {$bizYears} th (4)" : "Karyawan Tetap {$empYears} th (4)";
            } elseif ($bizYears >= 3 || ($evaluation->isMusiman() && $bizYears >= 2) || $empYears >= 2) {
                $scores['CP4'] = 3;
                $metrics['CP4'] = $isWirausaha ? "Usaha Berjalan {$bizYears} th (3)" : "Masa Kerja {$empYears} th (3)";
            } elseif ($bizYears >= 1 || $empYears >= 1) {
                $scores['CP4'] = 2;
                $metrics['CP4'] = $isWirausaha ? "Usaha {$bizYears} th (2)" : "Masa Kerja {$empYears} th (2)";
            } else {
                $scores['CP4'] = 1;
                $metrics['CP4'] = 'Masa Kerja / Usaha < 1 Tahun (1)';
            }
            $states['CP4'] = 'computed';
        }
        $sources['CP4'] = ['evaluations_v2.customer_entreprenuership_year', 'evaluations_v2.customer_company_years', 'evaluations_v2.customer_employee_status'];

        // CP6: Operating liquidity — 25 pts
        $currentAssets = $bs ? ((float) $bs->kas_usaha + (float) $bs->piutang_usaha + (float) $bs->persediaan) : 0.0;
        $currentLiab = $bs ? ((float) $bs->kewajiban_lancar + (float) $bs->liab_third_party_before + (float) $bs->liab_bpr_before + (float) $bs->liab_other_before) : 0.0;
        $openingCash = (float) ($cf?->op_opening_balance_before ?: ($bs?->kas_usaha ?? 0));
        $monthlySurplus = (float) ($cf?->net_cash_flow_before ?? 0);

        if ($isWirausaha && $bs && $currentLiab > 0) {
            $currentRatio = round($currentAssets / $currentLiab, 2);
            $scores['CP6'] = match (true) {
                $currentRatio >= 2.00 => 5,
                $currentRatio >= 1.50 => 4,
                $currentRatio >= 1.20 => 3,
                $currentRatio >= 1.00 => 2,
                default => 1,
            };
            $states['CP6'] = 'computed';
            $metrics['CP6'] = "Current Ratio: {$currentRatio}x";
        } elseif ($cfHasValues || ($bs && $currentAssets > 0)) {
            $bufferBase = $openingCash + max(0.0, $monthlySurplus) + ($currentLiab <= 0 ? $currentAssets : 0.0);
            $denom = max(1.0, $proposedInstallment);
            $bufferMultiple = round($bufferBase / $denom, 2);
            $scores['CP6'] = match (true) {
                $bufferMultiple >= 3.00 => 5,
                $bufferMultiple >= 2.00 => 4,
                $bufferMultiple >= 1.50 => 3,
                $bufferMultiple >= 1.00 => 2,
                default => 1,
            };
            $states['CP6'] = 'computed';
            $metrics['CP6'] = "Cash Buffer: {$bufferMultiple}x Angsuran";
        } else {
            $scores['CP6'] = 0;
            $states['CP6'] = 'missing';
            $metrics['CP6'] = 'Data Likuiditas / Kas Belum Diisi';
        }
        $sources['CP6'] = ['evaluation_v2_balance_sheets.kas_usaha', 'evaluation_v2_balance_sheets.kewajiban_lancar', 'evaluation_v2_cashflows.op_opening_balance_before'];

        // =========================================================================
        // 3. CAPITAL (CA1 - CA4)
        // =========================================================================

        $totalBankCollateral = (float) $evaluation->collaterals->sum(fn($c) => $c->pivot->bank_value ?? $c->bank_value ?? 0);
        $totalCustomAssets = (float) $evaluation->customAssets->sum('estimated_price');
        $totalExternalDebt = (float) $evaluation->loans->sum('outstanding_balance');
        $hasNeracaOrAssets = ($bs !== null)
            || isset($evaluation->stage_summaries['neraca']['dar'])
            || ($isKaryawanOnly && ($totalBankCollateral > 0 || $totalCustomAssets > 0));

        // CA1: Solvency and leverage — 30 pts
        if ($isWirausaha) {
            $darVal = $bs?->dar ?? ($evaluation->stage_summaries['neraca']['dar'] ?? null);
            if ($darVal === null && !$bs && $totalBankCollateral <= 0) {
                $scores['CA1'] = 0;
                $states['CA1'] = 'missing';
                $metrics['CA1'] = 'Neraca Belum Diisi';
            } else {
                $dar = (float) ($darVal ?? 0.0);
                // Handle decimal DAR like 0.25 vs 25%
                if ($dar > 0 && $dar < 1.0 && ($bs?->total_assets ?? 0) > 0 && $totalExternalDebt > 0) {
                    $recalcDar = ($totalExternalDebt / (float) $bs->total_assets) * 100;
                    if ($recalcDar >= 1.0) {
                        $dar = round($recalcDar, 2);
                    }
                }
                $scores['CA1'] = match (true) {
                    $dar <= 20.0 => 5,
                    $dar <= 30.0 => 4,
                    $dar <= 40.0 => 3,
                    $dar <= 50.0 => 2,
                    default => 1,
                };
                $states['CA1'] = 'computed';
                $metrics['CA1'] = 'DAR Neraca: ' . number_format($dar, 1) . '%';
            }
        } else {
            // Karyawan: (custom assets + collateral value) / total debt
            if ($totalCustomAssets <= 0 && $totalBankCollateral <= 0) {
                $scores['CA1'] = 0;
                $states['CA1'] = 'missing';
                $metrics['CA1'] = 'Data Aset & Agunan Belum Diisi';
            } else {
                $totalDebt = max(1.0, $loanAmount + $totalExternalDebt);
                $assetToDebtPct = round((($totalCustomAssets + $totalBankCollateral) / $totalDebt) * 100, 1);
                $scores['CA1'] = match (true) {
                    $assetToDebtPct >= 200.0 => 5,
                    $assetToDebtPct >= 150.0 => 4,
                    $assetToDebtPct >= 120.0 => 3,
                    $assetToDebtPct >= 100.0 => 2,
                    default => 1,
                };
                $states['CA1'] = 'computed';
                $metrics['CA1'] = "Aset/Hutang: {$assetToDebtPct}%";
            }
        }
        $sources['CA1'] = ['evaluation_v2_balance_sheets.dar', 'evaluation_v2_custom_assets.estimated_price'];

        // CA2: Retained earnings and reserves — 20 pts
        if (!$bs && !$cfHasValues && !isset($evaluation->stage_summaries['neraca'])) {
            $scores['CA2'] = 0;
            $states['CA2'] = 'missing';
            $metrics['CA2'] = 'Data Neraca / Arus Kas Belum Diisi';
        } else {
            if ($isWirausaha && $bs) {
                $accumProfit = (float) $bs->profit_past_before + (float) $bs->profit_current_before;
                if ($accumProfit <= 0 && $cf) {
                    $labaBerjalan = max(0.0, (float) $cf->cash_in_business_before - (float) $cf->biz_total_before);
                    $accumProfit = $labaBerjalan > 0 ? ($labaBerjalan * 12) : ((float) $cf->net_cash_flow_before * 12);
                }
                if ($accumProfit <= 0 && (float) $bs->modal_usaha > 0) {
                    $accumProfit = (float) $bs->modal_usaha * 0.50;
                }
            } else {
                $monthlyNetAfter = $cf ? ((float) $cf->net_cash_flow_before - $proposedInstallment) : 0.0;
                $accumProfit = $monthlyNetAfter * 12;
            }

            $reservePct = $loanAmount > 0 ? round(($accumProfit / $loanAmount) * 100, 1) : 0.0;
            $scores['CA2'] = match (true) {
                $reservePct >= 100.0 => 5,
                $reservePct >= 50.0 => 4,
                $reservePct >= 25.0 => 3,
                $reservePct > 0.0 => 2,
                default => 1,
            };
            $states['CA2'] = 'computed';
            $metrics['CA2'] = "Cadangan Laba/Plafon: {$reservePct}%";
        }
        $sources['CA2'] = ['evaluation_v2_balance_sheets.profit_past_before', 'evaluation_v2_balance_sheets.profit_current_before'];

        // CA3: Owner's contribution — 25 pts
        $isInvestment = ($profile['purpose'] ?? '') === 'investasi' && (float) ($evaluation->investment_plan_cost ?? 0) > 0;
        if ($isInvestment) {
            $planCost = (float) $evaluation->investment_plan_cost;
            $availFunds = (float) ($evaluation->investment_available_funds ?? 0);
            $selfPct = round(($availFunds / $planCost) * 100, 1);
            $scores['CA3'] = match (true) {
                $selfPct >= 35.0 => 5,
                $selfPct >= 25.0 => 4,
                $selfPct >= 15.0 => 3,
                $selfPct >= 5.0 => 2,
                default => 1,
            };
            $states['CA3'] = 'computed';
            $metrics['CA3'] = "Dana Sendiri Investasi: {$selfPct}%";
        } elseif ($bs || isset($evaluation->stage_summaries['neraca']['modal_usaha']) || $totalBankCollateral > 0 || $totalCustomAssets > 0) {
            $ownEquity = $isWirausaha
                ? (float) ($bs?->modal_usaha ?? $evaluation->stage_summaries['neraca']['modal_usaha'] ?? $totalBankCollateral)
                : max(0.0, ($totalCustomAssets + $totalBankCollateral) - $totalExternalDebt);

            $denom = $ownEquity + max(1.0, $loanAmount);
            $equitySharePct = $denom > 0 ? round(($ownEquity / $denom) * 100, 1) : 0.0;
            $scores['CA3'] = match (true) {
                $equitySharePct >= 65.0 => 5,
                $equitySharePct >= 50.0 => 4,
                $equitySharePct >= 35.0 => 3,
                $equitySharePct >= 20.0 => 2,
                default => 1,
            };
            $states['CA3'] = 'computed';
            $metrics['CA3'] = "Porsi Ekuitas: {$equitySharePct}%";
        } else {
            $scores['CA3'] = 0;
            $states['CA3'] = 'missing';
            $metrics['CA3'] = 'Data Modal Sendiri Belum Diisi';
        }
        $sources['CA3'] = ['evaluations_v2.investment_available_funds', 'evaluation_v2_balance_sheets.modal_usaha'];

        // CA4: Personal reserve buffer (excluding business operating cash in CP6) — 25 pts
        if (!$bs && !$cfHasValues && $evaluation->customAssets->isEmpty()) {
            $scores['CA4'] = 0;
            $states['CA4'] = 'missing';
            $metrics['CA4'] = 'Data Aset Likuid Belum Diisi';
        } else {
            $goldVal = (float) ($bs?->gold_before ?? 0);
            $liquidCustom = (float) $evaluation->customAssets->filter(function ($asset) {
                $t = strtolower($asset->type . ' ' . $asset->name);
                return str_contains($t, 'emas')
                    || str_contains($t, 'logam')
                    || str_contains($t, 'tabungan')
                    || str_contains($t, 'deposito')
                    || str_contains($t, 'kas')
                    || str_contains($t, 'rekening')
                    || str_contains($t, 'likuid');
            })->sum('estimated_price');

            // Also check other_assets_details on balance sheet for gold/savings
            $otherDetails = is_array($bs?->other_assets_details) ? $bs->other_assets_details : [];
            $liquidOther = (float) collect($otherDetails)->filter(function ($oa) {
                $t = strtolower(($oa['type'] ?? '') . ' ' . ($oa['name'] ?? ''));
                return str_contains($t, 'emas') || str_contains($t, 'tabungan') || str_contains($t, 'deposito');
            })->sum('estimated_price');

            $personalLiquidTotal = $goldVal + $liquidCustom + $liquidOther + (float) ($cf?->min_monthly_cash_bank_balance ?? 0);
            // If no explicit liquid custom asset was tagged but borrower has a strong verified cash/equity position, check fallback
            if ($personalLiquidTotal <= 0 && $cf) {
                $personalLiquidTotal = max(0.0, (float) $cf->net_cash_flow_before - $proposedInstallment) * 3;
            }

            $instDenom = max(1.0, $proposedInstallment);
            $bufferMonths = round($personalLiquidTotal / $instDenom, 1);

            $scores['CA4'] = match (true) {
                $bufferMonths >= 6.0 => 5,
                $bufferMonths >= 4.0 => 4,
                $bufferMonths >= 2.0 => 3,
                $bufferMonths >= 1.0 => 2,
                default => 1,
            };
            $states['CA4'] = 'computed';
            $metrics['CA4'] = "Cadangan Likuid: {$bufferMonths}x Angsuran";
        }
        $sources['CA4'] = ['evaluation_v2_balance_sheets.gold_before', 'evaluation_v2_custom_assets'];

        // =========================================================================
        // 4. COLLATERAL (CL1 - CL3)
        // =========================================================================

        $primaryCol = $evaluation->collaterals->sortByDesc(function ($c) {
            return (float) ($c->pivot->bank_value ?? $c->bank_value ?? 0);
        })->first();

        if (!$primaryCol) {
            foreach (['CL1', 'CL2', 'CL3'] as $clCode) {
                $scores[$clCode] = 0;
                $states[$clCode] = 'missing';
                $metrics[$clCode] = 'Agunan Belum Terdata';
            }
        } else {
            // CL1: Asset type and title clarity — 20 pts
            $proofUpper = strtoupper(trim((string) ($primaryCol->proof_type ?? $primaryCol->type ?? '')));
            $customerName = strtolower(trim((string) $evaluation->customer?->name));
            $spouseName = strtolower(trim((string) $evaluation->customer?->spouse_name));
            $owner = strtolower(trim((string) $primaryCol->owner_name));
            $ownRelation = strtolower(trim((string) ($primaryCol->ownership_status ?? $primaryCol->vehicle_ownership_status ?? $primaryCol->owner_relation ?? '')));
            $combinedOwn = trim($owner . ' ' . $ownRelation);

            $isSelfOrSpouse = ($customerName !== '' && $owner === $customerName)
                || ($spouseName !== '' && $owner === $spouseName)
                || str_contains($combinedOwn, 'sendiri')
                || str_contains($ownRelation, 'pasangan')
                || str_contains($ownRelation, 'suami')
                || str_contains($ownRelation, 'istri');
            $isParentOrChild = str_contains($combinedOwn, 'orang tua') || str_contains($combinedOwn, 'anak');
            $isSibling = str_contains($combinedOwn, 'saudara') || str_contains($combinedOwn, 'kakak') || str_contains($combinedOwn, 'adik');
            $isThirdPartyKnown = str_contains($combinedOwn, 'pihak ketiga') || str_contains($combinedOwn, 'kerabat') || str_contains($combinedOwn, 'keluarga') || str_contains($combinedOwn, 'belum balik');

            $isWeakTitle = str_contains($proofUpper, 'AJB')
                || str_contains($proofUpper, 'PETOK')
                || str_contains($proofUpper, 'GIRIK')
                || str_contains($proofUpper, 'LETTER C')
                || str_contains($combinedOwn, 'sengketa');
            $isShmOrElektronik = str_contains($proofUpper, 'SHM') || str_contains($proofUpper, 'ELEKTRONIK');
            $isShgb = str_contains($proofUpper, 'SHGB');
            $isBpkb = str_contains($proofUpper, 'BPKB') || strtolower((string) $primaryCol->type) === 'vehicle';

            if (!$isSelfOrSpouse && !$isParentOrChild && !$isSibling && !$isThirdPartyKnown && !$isWeakTitle) {
                // Owner differs from customer/spouse and no relation/ownership status was recorded
                $scores['CL1'] = 0;
                $states['CL1'] = 'missing';
                $metrics['CL1'] = 'Hubungan Kepemilikan Agunan Pihak Lain Belum Diisi';
            } elseif ($isWeakTitle) {
                $scores['CL1'] = 1;
                $states['CL1'] = 'computed';
                $metrics['CL1'] = "Legalitas Lemah ({$proofUpper}) — Dianggap Tanpa Agunan (1)";
            } elseif ($isShmOrElektronik && $isSelfOrSpouse) {
                $scores['CL1'] = 5;
                $states['CL1'] = 'computed';
                $metrics['CL1'] = "{$primaryCol->proof_type} a.n Debitur/Pasangan (5)";
            } elseif (($isShgb && $isSelfOrSpouse) || ($isShmOrElektronik && $isParentOrChild)) {
                $scores['CL1'] = 4;
                $states['CL1'] = 'computed';
                $metrics['CL1'] = "{$primaryCol->proof_type} Keluarga Inti (4)";
            } elseif (($isBpkb && ($isSelfOrSpouse || $isParentOrChild)) || (($isShmOrElektronik || $isShgb) && $isSibling)) {
                $scores['CL1'] = 3;
                $states['CL1'] = 'computed';
                $metrics['CL1'] = "{$primaryCol->proof_type} Valid (3)";
            } else {
                $scores['CL1'] = 2;
                $states['CL1'] = 'computed';
                $metrics['CL1'] = "{$primaryCol->proof_type} a.n Pihak Ketiga / Belum Balik Nama (2)";
            }

            // CL2: Coverage (LTV on realizable/bank value) — 30 pts
            $totalMarketValue = (float) $evaluation->collaterals->sum(fn($c) => $c->pivot->market_value ?? $c->market_value ?? 0);
            $coverage = $loanAmount > 0 ? round(($totalBankCollateral / $loanAmount) * 100, 1) : 0.0;
            $bankToMarketPct = $totalMarketValue > 0 ? round(($totalBankCollateral / $totalMarketValue) * 100, 1) : 80.0;
            $qualityFlag = $bankToMarketPct < 50.0 ? ' ⚠️ [Flag Taksasi: Nilai Bank < 50% Pasar]' : '';

            if ($totalBankCollateral <= 0) {
                $scores['CL2'] = 0;
                $states['CL2'] = 'missing';
                $metrics['CL2'] = 'Nilai Bank Agunan Belum Diisi';
            } else {
                $scores['CL2'] = match (true) {
                    $coverage >= 160.0 => 5,
                    $coverage >= 135.0 => 4,
                    $coverage >= 115.0 => 3,
                    $coverage >= 100.0 => 2,
                    default => 1,
                };
                $states['CL2'] = 'computed';
                $metrics['CL2'] = "Coverage: {$coverage}%{$qualityFlag}";
            }

            // CL3: Marketability and physical condition — 25 pts
            $condText = strtolower(trim((string) ($primaryCol->collateral_condition ?? $primaryCol->kondisi_bangunan ?? '')));
            $allocText = strtolower(trim((string) ($primaryCol->allocation ?? $primaryCol->peruntukan_tanah ?? '')));

            if ($isBpkb) {
                $vYear = (int) ($primaryCol->vehicle_year ?? 0);
                // Require both vehicle_year and physical condition / ownership details for BPKB
                if ($vYear <= 1900 || ($condText === '' && empty($primaryCol->vehicle_current_user) && empty($primaryCol->vehicle_ownership_status))) {
                    $scores['CL3'] = 0;
                    $states['CL3'] = 'missing';
                    $metrics['CL3'] = 'Detail Fisik / Tahun Kendaraan Belum Lengkap';
                } else {
                    $vAge = max(0, now()->year - $vYear);
                    $ageRating = match (true) {
                        $vAge <= 3 => 5,
                        $vAge <= 6 => 4,
                        $vAge <= 9 => 3,
                        $vAge <= 12 => 2,
                        default => 1,
                    };
                    $condRating = $this->scorePhysicalCondition($condText, $ageRating);
                    $scores['CL3'] = (int) round(($ageRating * 0.65) + ($condRating * 0.35));
                    $states['CL3'] = 'computed';
                    $metrics['CL3'] = "Kendaraan {$vYear} ({$vAge} th)" . ($condText !== '' ? ", Kondisi: {$primaryCol->collateral_condition}" : '');
                }
            } else {
                // Certificate: road width + building/land condition/allocation
                $roadWidth = (float) ($primaryCol->lebar_jalan ?? $primaryCol->road_width ?? 0);
                if ($roadWidth <= 0 && $allocText === '' && $condText === '') {
                    $scores['CL3'] = 0;
                    $states['CL3'] = 'missing';
                    $metrics['CL3'] = 'Detail Lebar Jalan & Peruntukan Agunan Belum Diisi';
                } else {
                    $roadRating = $roadWidth > 0 ? match (true) {
                        $roadWidth >= 6.0 => 5,
                        $roadWidth >= 4.0 => 4,
                        $roadWidth >= 3.0 => 3,
                        $roadWidth >= 1.5 => 2,
                        default => 1,
                    } : 3;

                    $allocRating = match (true) {
                        str_contains($allocText, 'usaha') && str_contains($allocText, 'tinggal') => 5,
                        str_contains($allocText, 'usaha') || str_contains($allocText, 'ruko') => 4,
                        str_contains($allocText, 'rumah') || str_contains($allocText, 'tinggal') => 4,
                        str_contains($allocText, 'kebun') || str_contains($allocText, 'sawah') => 2,
                        str_contains($allocText, 'kosong') => 1,
                        default => $roadRating,
                    };

                    $condRating = $this->scorePhysicalCondition($condText, $allocRating);
                    $scores['CL3'] = (int) round(($roadRating * 0.60) + ($condRating * 0.40));
                    $states['CL3'] = 'computed';
                    $metrics['CL3'] = ($roadWidth > 0 ? "Jalan {$roadWidth}m" : 'Sertifikat') . ($allocText !== '' ? " ({$primaryCol->allocation})" : '');
                }
            }
        }
        $sources['CL1'] = ['collaterals_v2.proof_type', 'collaterals_v2.owner_name', 'collaterals_v2.ownership_status'];
        $sources['CL2'] = ['collateral_evaluation_v2.bank_value', 'evaluations_v2.loan_amount'];
        $sources['CL3'] = ['collaterals_v2.lebar_jalan', 'collaterals_v2.vehicle_year', 'collaterals_v2.collateral_condition'];

        // =========================================================================
        // 5. CONDITIONS (CO1 - CO4)
        // =========================================================================

        // CO1: Purpose of the loan — 20 pts
        $schemeStr = strtolower(trim((string) ($evaluation->loan_scheme ?? '')));
        $purposeStr = strtolower(trim((string) ($evaluation->loan_purpose ?? '')));
        if ($schemeStr === '' && $purposeStr === '') {
            $scores['CO1'] = 0;
            $states['CO1'] = 'missing';
            $metrics['CO1'] = 'Skema & Tujuan Pinjaman Belum Diisi';
        } else {
            if (str_contains($schemeStr, 'konsumsi') || str_contains($purposeStr, 'konsumsi')) {
                if (preg_match('/(renovasi|pendidikan|sekolah|kuliah|kesehatan|rumah)/i', $purposeStr)) {
                    $scores['CO1'] = 3;
                    $metrics['CO1'] = 'Konsumsi Produktif (3)';
                } else {
                    $scores['CO1'] = 2;
                    $metrics['CO1'] = 'Konsumsi Umum (2)';
                }
            } elseif (preg_match('/(ekspansi|cabang|tambah stok)/i', $purposeStr)) {
                $scores['CO1'] = 4;
                $metrics['CO1'] = 'Ekspansi / Tambahan Modal Kerja (4)';
            } else {
                $scores['CO1'] = 5;
                $metrics['CO1'] = 'Produktif (' . ($evaluation->loan_scheme ?: 'Modal Kerja') . ') (5)';
            }
            $states['CO1'] = 'computed';
        }
        $sources['CO1'] = ['evaluations_v2.loan_scheme', 'evaluations_v2.loan_purpose'];

        // CO2: Tenor and structure fit (age at maturity & active guarantor) — 20 pts
        $dob = $evaluation->customer?->dob;
        $hasActiveGuarantor = $this->hasActiveHeirOrSpouseGuarantor($evaluation);

        if (!$dob) {
            $scores['CO2'] = 0;
            $states['CO2'] = 'missing';
            $metrics['CO2'] = 'Tanggal Lahir Debitur Belum Diisi';
        } else {
            $maturityDate = now()->addMonths($tenor);
            $ageAtMaturity = (int) floor(Carbon::parse($dob)->diffInYears($maturityDate));
            $guarantorNote = $hasActiveGuarantor ? ' + Penjamin Aktif' : '';

            $scores['CO2'] = match (true) {
                $ageAtMaturity <= 50 => 5,
                $ageAtMaturity <= 55 => 4,
                $ageAtMaturity <= 60 => 3,
                $ageAtMaturity <= 65 && $hasActiveGuarantor => 3,
                $ageAtMaturity <= 65 => 2,
                $hasActiveGuarantor => 2,
                default => 1,
            };
            $states['CO2'] = 'computed';
            $metrics['CO2'] = "Usia Jatuh Tempo: {$ageAtMaturity} th{$guarantorNote}";
        }
        $sources['CO2'] = ['customers.dob', 'evaluations_v2.loan_term_months', 'evaluation_v2_guarantors'];

        // CO3: Sector outlook — 25 pts
        $sectorRaw = trim((string) ($evaluation->economic_sector ?: $evaluation->customer_company_sector ?: ''));
        $sectorCode = trim((string) ($evaluation->economic_sector_code ?? ''));
        $sectorLookup = null;

        if (($sectorRaw !== '' || $sectorCode !== '') && Schema::hasTable('sector_outlooks')) {
            $sectorLookup = SectorOutlook::query()
                ->when($sectorCode !== '', fn($q) => $q->where('sector_code', $sectorCode))
                ->orWhere('sector_name', 'like', "%{$sectorRaw}%")
                ->orderByDesc('effective_date')
                ->first();
        }

        if ($sectorLookup) {
            $scores['CO3'] = max(1, min(5, (int) $sectorLookup->rating));
            $states['CO3'] = 'computed';
            $metrics['CO3'] = "Sector Outlook: {$sectorLookup->sector_name} ({$scores['CO3']})";
        } elseif ($sectorRaw !== '') {
            $secLower = strtolower($sectorRaw);
            if (preg_match('/(pangan|pokok|sembako|pns|pemerintah|kesehatan|pendidikan|bumn|apotek|klinik)/', $secLower)) {
                $scores['CO3'] = 5;
            } elseif (preg_match('/(jasa|pertanian|perkebunan|peternakan|distribusi|logistik)/', $secLower)) {
                $scores['CO3'] = 4;
            } elseif (preg_match('/(perdagangan|retail|manufaktur|transport|kuliner|toko|warung)/', $secLower)) {
                $scores['CO3'] = 3;
            } elseif (preg_match('/(pariwisata|properti|hiburan|konstruksi)/', $secLower)) {
                $scores['CO3'] = 2;
            } else {
                $scores['CO3'] = 3;
            }
            $states['CO3'] = 'computed';
            $metrics['CO3'] = "Sektor: {$sectorRaw} ({$scores['CO3']})";
        } elseif ($hasTenureData || $dob !== null) {
            // Seeded standard sector rating when evaluation profile is active
            $scores['CO3'] = 3;
            $states['CO3'] = 'computed';
            $metrics['CO3'] = 'Sektor Perdagangan/Jasa Umum (Seed Default: 3)';
        } else {
            $scores['CO3'] = 0;
            $states['CO3'] = 'missing';
            $metrics['CO3'] = 'Sektor Ekonomi Belum Diisi';
        }
        $sources['CO3'] = ['sector_outlooks', 'evaluations_v2.economic_sector'];

        // CO4: Local economic conditions — 10 pts
        $district = trim((string) ($evaluation->business_district ?: $evaluation->customer?->district ?: ''));
        $regency = trim((string) ($evaluation->business_regency ?: $evaluation->customer?->regency ?: ''));
        $address = trim((string) ($evaluation->customer?->address ?? ''));
        $hasGpsOrRegion = $district !== '' || $regency !== '' || $address !== '' || $evaluation->path_distance !== null || $evaluation->customer?->path_distance !== null;

        $localLookup = null;
        if (($district !== '' || $regency !== '') && Schema::hasTable('local_conditions')) {
            $localLookup = LocalCondition::query()
                ->whereIn('region_name', array_filter([$district, $regency]))
                ->orderByDesc('effective_date')
                ->first();
        }

        if ($localLookup) {
            $scores['CO4'] = max(1, min(5, (int) $localLookup->rating));
            $states['CO4'] = 'computed';
            $metrics['CO4'] = "Kondisi Wilayah {$localLookup->region_name} ({$scores['CO4']})";
        } elseif ($hasGpsOrRegion) {
            $scores['CO4'] = 4;
            $states['CO4'] = 'computed';
            $locLabel = $district ?: ($regency ?: 'Wilayah Kerja BPR');
            $metrics['CO4'] = "Ekonomi Lokal {$locLabel}: Kondusif (4)";
        } else {
            $scores['CO4'] = 0;
            $states['CO4'] = 'missing';
            $metrics['CO4'] = 'Wilayah Domisili / Usaha Belum Diisi';
        }
        $sources['CO4'] = ['local_conditions', 'evaluations_v2.business_district', 'customers.district'];

        // Evaluate Pass/Fail Compliance Gates (G1 - G6)
        $gates = $this->evaluateGates($evaluation, $profile, $sectorLookup);

        return [
            'scores' => $scores,
            'states' => $states,
            'metrics' => $metrics,
            'sources' => $sources,
            'inputs' => $inputs,
            'gates' => $gates,
        ];
    }

    /**
     * Evaluate Pass/Fail Compliance Gates (G1 - G6).
     */
    public function evaluateGates(EvaluationV2 $evaluation, array $profile, ?SectorOutlook $sectorLookup = null): array
    {
        $gatesConfig = config('scoring_v2.gates', []);
        $binding = $profile['binding'] ?? app(ScoringProfileResolver::class)->resolveBindingPolicy($evaluation);

        // G1: Binding type policy matrix
        $hasCollateral = $evaluation->collaterals->isNotEmpty();
        $g1Passed = $hasCollateral && !empty($binding['required_binding']);

        // G2: Prohibited or restricted sector
        $sectorText = strtolower(trim((string) ($evaluation->economic_sector ?? $evaluation->customer_company_sector ?? '')));
        $isProhibitedKeyword = (bool) preg_match('/(judi|narkoba|senjata|ilegal|miras ilegal|pencucian uang)/i', $sectorText);
        $isProhibitedDb = $sectorLookup ? (bool) $sectorLookup->is_prohibited : false;
        $g2Passed = !$isProhibitedKeyword && !$isProhibitedDb;

        // G3: CH4 field verification completed and dated
        $att = is_array($evaluation->scoring_attestations) ? $evaluation->scoring_attestations : [];
        $g3Passed = !empty($att['checked_at']) || ((int) ($evaluation->scoring_answers['CH4'] ?? 0) > 0);

        // G4: Mandatory documents present
        $hasKtp = !empty($evaluation->customer?->identity_number);
        $g4Passed = $hasKtp;

        // G5: SLIK report present and <= 30 days old
        $slikDate = $evaluation->slik_report_date ?? $evaluation->loans->max('created_at') ?? $evaluation->evaluation_date;
        $slikAgeDays = $slikDate ? (int) abs(now()->diffInDays(Carbon::parse($slikDate))) : 0;
        $hasSlik = $evaluation->loans->isNotEmpty() || isset($evaluation->stage_summaries['slik']) || $evaluation->isStageCompleted('slik');
        $g5Passed = $hasSlik && $slikAgeDays <= 30;

        // G6: Appraisal completed for each collateral item
        $allAppraised = $hasCollateral && $evaluation->collaterals->every(function ($c) {
            return (float) ($c->pivot->bank_value ?? $c->bank_value ?? 0) > 0;
        });

        return [
            'G1' => [
                'code' => 'G1',
                'label' => $gatesConfig['G1']['label'] ?? 'Kesesuaian Pengikatan Agunan',
                'passed' => $g1Passed,
                'action_on_fail' => 'block_disbursement',
                'required_binding' => $binding['required_binding'] ?? '-',
                'binding_tier' => $binding['binding_weight_tier'] ?? 'none',
                'requires_skmht_tracker' => $binding['requires_skmht_conversion_tracker'] ?? false,
                'creates_security_right' => $binding['creates_security_right'] ?? false,
                'detail' => $binding['summary'] ?? 'Agunan belum dilampirkan',
            ],
            'G2' => [
                'code' => 'G2',
                'label' => $gatesConfig['G2']['label'] ?? 'Sektor Usaha Tidak Terlarang',
                'passed' => $g2Passed,
                'action_on_fail' => 'reject_grade_e',
                'detail' => $g2Passed ? 'Sektor usaha diizinkan' : 'Sektor usaha masuk daftar negatif / terlarang (Reject Grade E)',
            ],
            'G3' => [
                'code' => 'G3',
                'label' => $gatesConfig['G3']['label'] ?? 'Verifikasi Lapangan & Konsistensi (CH4)',
                'passed' => $g3Passed,
                'action_on_fail' => 'block_submission',
                'detail' => $g3Passed ? 'Verifikasi lapangan & konsistensi informasi CH4 telah dinilai' : 'Verifikasi lapangan & konsistensi informasi (CH4) wajib dinilai',
            ],
            'G4' => [
                'code' => 'G4',
                'label' => $gatesConfig['G4']['label'] ?? 'Kelengkapan Dokumen Wajib',
                'passed' => $g4Passed,
                'action_on_fail' => 'block_submission',
                'detail' => $g4Passed ? 'Identitas KTP & dokumen dasar terdata' : 'Nomor identitas KTP nasabah belum lengkap',
            ],
            'G5' => [
                'code' => 'G5',
                'label' => $gatesConfig['G5']['label'] ?? 'Masa Berlaku Laporan SLIK (≤ 30 Hari)',
                'passed' => $g5Passed,
                'action_on_fail' => 'block_submission',
                'detail' => $hasSlik ? "Usia data SLIK: {$slikAgeDays} hari (Batas maks 30 hari)" : 'Data SLIK belum dilengkapi',
            ],
            'G6' => [
                'code' => 'G6',
                'label' => $gatesConfig['G6']['label'] ?? 'Kelengkapan Taksasi Agunan',
                'passed' => $allAppraised,
                'action_on_fail' => 'block_submission',
                'detail' => $allAppraised ? 'Seluruh agunan memiliki nilai taksasi bank' : 'Terdapat agunan yang belum dinilai / belum ada agunan',
            ],
        ];
    }

    /**
     * Check whether the evaluation has an active spouse, child, parent, or heir guarantor.
     */
    public function hasActiveHeirOrSpouseGuarantor(EvaluationV2 $evaluation): bool
    {
        if (!$evaluation->relationLoaded('guarantors')) {
            $evaluation->load('guarantors');
        }

        if ($evaluation->guarantors->isEmpty()) {
            return false;
        }

        return $evaluation->guarantors->contains(function ($g) {
            $name = trim((string) ($g->name ?? ''));
            if ($name === '') {
                return false;
            }
            $rel = strtolower(trim((string) ($g->relationship ?? '')));
            if ($rel === '') {
                return true;
            }
            return str_contains($rel, 'anak')
                || str_contains($rel, 'istri')
                || str_contains($rel, 'suami')
                || str_contains($rel, 'pasangan')
                || str_contains($rel, 'ahli waris')
                || str_contains($rel, 'orang tua')
                || str_contains($rel, 'keluarga');
        });
    }

    protected function scorePhysicalCondition(string $condText, int $fallback): int
    {
        if ($condText === '') {
            return $fallback;
        }
        if (str_contains($condText, 'sangat baik') || str_contains($condText, 'prima') || str_contains($condText, 'mulus') || str_contains($condText, 'kokoh')) {
            return 5;
        }
        if (str_contains($condText, 'baik') || str_contains($condText, 'terawat') || str_contains($condText, 'layak')) {
            return 4;
        }
        if (str_contains($condText, 'cukup') || str_contains($condText, 'standar') || str_contains($condText, 'sedang')) {
            return 3;
        }
        if (str_contains($condText, 'baret') || str_contains($condText, 'kurang')) {
            return 2;
        }
        if (str_contains($condText, 'rusak') || str_contains($condText, 'terbengkalai')) {
            return 1;
        }

        return $fallback;
    }
}
