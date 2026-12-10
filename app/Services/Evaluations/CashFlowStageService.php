<?php

namespace App\Services\Evaluations;

use App\Models\EvaluationV2;
use App\Models\EvaluationV2Cashflow;
use App\Services\LoanCalculatorService;
use App\Services\StageWarningService;
use Illuminate\Support\Facades\DB;

class CashFlowStageService
{
    public function __construct(
        protected LoanCalculatorService $calculator,
        protected StageWarningService $warningService
    ) {}

    public function save(EvaluationV2 $evaluation, array $validated, bool $markCompleted = true): StageResult
    {
        return DB::transaction(function () use ($evaluation, $validated, $markCompleted) {
            $isNotWirausaha = ($evaluation->customer_entrepreneurship_status !== null && $evaluation->customer_entrepreneurship_status !== '' && $evaluation->customer_entrepreneurship_status !== 'Wirausaha');
            $isWirausaha = !$isNotWirausaha;

            $isKaryawan = $evaluation->isKaryawan();
            if (!$isKaryawan) {
                $validated['cash_in_salary_before'] = 0;
                $validated['cash_in_salary_after'] = 0;
            }

            if (!$isWirausaha) {
                $validated['op_opening_balance_before'] = 0;
                $validated['op_opening_balance_after'] = 0;
                $validated['cash_in_business_before'] = 0;
                $validated['cash_in_business_after'] = 0;
                $validated['cash_in_seasonal_before'] = 0;
                $validated['cash_in_seasonal_after'] = 0;
                $validated['biz_hpp_before'] = 0;
                $validated['biz_hpp_after'] = 0;
                $validated['biz_labor_before'] = 0;
                $validated['biz_labor_after'] = 0;
                $validated['biz_telecom_before'] = 0;
                $validated['biz_telecom_after'] = 0;
                $validated['biz_transport_before'] = 0;
                $validated['biz_transport_after'] = 0;
                $validated['biz_utilities_before'] = 0;
                $validated['biz_utilities_after'] = 0;
                $validated['biz_rent_before'] = 0;
                $validated['biz_rent_after'] = 0;
                $validated['biz_other_before'] = 0;
                $validated['biz_other_after'] = 0;
            }

            // Recalculate cash in totals
            $cashInSalaryBefore = $isKaryawan ? (float) ($validated['cash_in_salary_before'] ?? 0) : 0;
            $cashInSalaryAfter = $isKaryawan ? (float) ($validated['cash_in_salary_after'] ?? 0) : 0;
            $validated['cash_in_salary_before'] = $cashInSalaryBefore;
            $validated['cash_in_salary_after'] = $cashInSalaryAfter;

            $hasSeasonalInput = ((float) ($validated['cash_in_seasonal_before'] ?? 0) > 0)
                || ((float) ($validated['cash_in_seasonal_after'] ?? 0) > 0);
            $isMusiman = $evaluation->isMusiman() && $hasSeasonalInput;
            if ($isMusiman && $isWirausaha) {
                $tenor = (int) ($evaluation->loan_term_months ?? 1);
                $tenorDivisor = $tenor > 0 ? $tenor : 1;
                $seasonalBefore = (float) ($validated['cash_in_seasonal_before'] ?? 0);
                $seasonalAfter = (float) ($validated['cash_in_seasonal_after'] ?? 0);
                $cashInBizBefore = (float) round($seasonalBefore / $tenorDivisor);
                $cashInBizAfter = (float) round($seasonalAfter / $tenorDivisor);
                $validated['cash_in_business_before'] = $cashInBizBefore;
                $validated['cash_in_business_after'] = $cashInBizAfter;
                $validated['cash_in_seasonal_before'] = $seasonalBefore;
                $validated['cash_in_seasonal_after'] = $seasonalAfter;
            } else {
                $validated['cash_in_seasonal_before'] = 0;
                $validated['cash_in_seasonal_after'] = 0;
                $cashInBizBefore = $isWirausaha ? (float) ($validated['cash_in_business_before'] ?? 0) : 0;
                $cashInBizAfter = $isWirausaha ? (float) ($validated['cash_in_business_after'] ?? 0) : 0;
            }

            // Handle other incomes array & details
            $otherIncomes = $validated['other_incomes'] ?? $validated['cash_in_other_details'] ?? null;
            unset($validated['other_incomes']);

            $cashInOtherDetails = null;
            if (is_array($otherIncomes) && count($otherIncomes) > 0) {
                $cleanDetails = [];
                $sumBefore = 0;
                $sumAfter = 0;
                foreach ($otherIncomes as $item) {
                    if (is_array($item)) {
                        $name = trim((string) ($item['name'] ?? ''));
                        $b = (float) ($item['before'] ?? 0);
                        $a = (float) ($item['after'] ?? 0);
                        if ($name !== '' || $b > 0 || $a > 0) {
                            $cleanDetails[] = [
                                'name' => $name,
                                'before' => $b,
                                'after' => $a,
                            ];
                            $sumBefore += $b;
                            $sumAfter += $a;
                        }
                    }
                }
                if (!empty($cleanDetails)) {
                    $cashInOtherDetails = $cleanDetails;
                    $cashInOtherBefore = $sumBefore;
                    $cashInOtherAfter = $sumAfter;
                } else {
                    $cashInOtherBefore = (float) ($validated['cash_in_other_before'] ?? 0);
                    $cashInOtherAfter = (float) ($validated['cash_in_other_after'] ?? 0);
                }
            } else {
                $cashInOtherBefore = (float) ($validated['cash_in_other_before'] ?? 0);
                $cashInOtherAfter = (float) ($validated['cash_in_other_after'] ?? 0);
            }

            $isModalKerja = method_exists($evaluation, 'isModalKerja')
                ? $evaluation->isModalKerja()
                : (strcasecmp(trim((string) ($evaluation->loan_scheme ?? '')), 'Modal Kerja') === 0);

            $capInjection = $isModalKerja ? (float) ($validated['capital_injection_amount'] ?? 0) : 0;
            $validated['capital_injection_amount'] = $capInjection;

            $cashInTotalBefore = $cashInSalaryBefore + $cashInBizBefore + $cashInOtherBefore;
            $cashInTotalAfter = $cashInSalaryAfter + $cashInBizAfter + $cashInOtherAfter + $capInjection;

            // Household expenses totals
            $hhBefore = (float) ($validated['hh_living_before'] ?? 0)
                + (float) ($validated['hh_utilities_before'] ?? 0)
                + (float) ($validated['hh_education_before'] ?? 0)
                + (float) ($validated['hh_telecom_before'] ?? 0)
                + (float) ($validated['hh_transport_before'] ?? 0)
                + (float) ($validated['hh_entertainment_before'] ?? 0)
                + (float) ($validated['hh_rent_before'] ?? 0)
                + (float) ($validated['hh_other_before'] ?? 0);

            $hhAfter = (float) ($validated['hh_living_after'] ?? 0)
                + (float) ($validated['hh_utilities_after'] ?? 0)
                + (float) ($validated['hh_education_after'] ?? 0)
                + (float) ($validated['hh_telecom_after'] ?? 0)
                + (float) ($validated['hh_transport_after'] ?? 0)
                + (float) ($validated['hh_entertainment_after'] ?? 0)
                + (float) ($validated['hh_rent_after'] ?? 0)
                + (float) ($validated['hh_other_after'] ?? 0);

            // Business expenses totals (ignored if not wirausaha)
            if ($isWirausaha) {
                $rawBizBefore = (float) ($validated['biz_hpp_before'] ?? 0)
                    + (float) ($validated['biz_labor_before'] ?? 0)
                    + (float) ($validated['biz_telecom_before'] ?? 0)
                    + (float) ($validated['biz_transport_before'] ?? 0)
                    + (float) ($validated['biz_utilities_before'] ?? 0)
                    + (float) ($validated['biz_rent_before'] ?? 0)
                    + (float) ($validated['biz_other_before'] ?? 0);

                $rawBizAfter = (float) ($validated['biz_hpp_after'] ?? 0)
                    + (float) ($validated['biz_labor_after'] ?? 0)
                    + (float) ($validated['biz_telecom_after'] ?? 0)
                    + (float) ($validated['biz_transport_after'] ?? 0)
                    + (float) ($validated['biz_utilities_after'] ?? 0)
                    + (float) ($validated['biz_rent_after'] ?? 0)
                    + (float) ($validated['biz_other_after'] ?? 0);

                if ($isMusiman) {
                    $tenor = (int) ($evaluation->loan_term_months ?? 1);
                    $tenorDivisor = $tenor > 0 ? $tenor : 1;
                    $bizSeasonalTotalBefore = $rawBizBefore;
                    $bizSeasonalTotalAfter = $rawBizAfter;
                    $bizBefore = (float) round($bizSeasonalTotalBefore / $tenorDivisor);
                    $bizAfter = (float) round($bizSeasonalTotalAfter / $tenorDivisor);
                    $validated['biz_seasonal_total_before'] = $bizSeasonalTotalBefore;
                    $validated['biz_seasonal_total_after'] = $bizSeasonalTotalAfter;
                } else {
                    $bizSeasonalTotalBefore = 0;
                    $bizSeasonalTotalAfter = 0;
                    $bizBefore = $rawBizBefore;
                    $bizAfter = $rawBizAfter;
                    $validated['biz_seasonal_total_before'] = 0;
                    $validated['biz_seasonal_total_after'] = 0;
                }
            } else {
                $bizSeasonalTotalBefore = 0;
                $bizSeasonalTotalAfter = 0;
                $bizBefore = 0;
                $bizAfter = 0;
                $validated['biz_seasonal_total_before'] = 0;
                $validated['biz_seasonal_total_after'] = 0;
            }

            // Bank installments come directly from external loans (SLIK OJK)
            $totalExternalInstallment = (float) $evaluation->loans()->sum('installment_amount');
            $otherBankBefore = $totalExternalInstallment;
            $otherBankAfter = $totalExternalInstallment;

            // Cash out totals
            $otherExpBefore = (float) ($validated['other_expenses_before'] ?? 0);
            $otherExpAfter = (float) ($validated['other_expenses_after'] ?? 0);

            $cashOutTotalBefore = $otherBankBefore + $hhBefore + $bizBefore + $otherExpBefore;
            $cashOutTotalAfter = $otherBankAfter + $hhAfter + $bizAfter + $otherExpAfter;

            if ($isMusiman) {
                // Musiman formula: (Omzet Musiman - Biaya Usaha Musiman) / Tenor = Laba Berjalan Usaha Bulanan
                // Cashflow Bulanan (Net Cash Flow) = Laba Berjalan Bulanan + Salary + OtherIn - Household - OtherExp
                // (SLIK and proposed loan installment are subtracted afterward for net surplus)
                $labaBerjalanBulananBefore = $cashInBizBefore - $bizBefore;
                $labaBerjalanBulananAfter = $cashInBizAfter - $bizAfter;

                $netCashFlowBefore = $labaBerjalanBulananBefore + $cashInSalaryBefore + $cashInOtherBefore - $hhBefore - $otherExpBefore;
                $netCashFlowAfter = $labaBerjalanBulananAfter + $cashInSalaryAfter + $cashInOtherAfter + $capInjection - $hhAfter - $otherExpAfter;
            } else {
                $netCashFlowBefore = $cashInTotalBefore - $cashOutTotalBefore;
                $netCashFlowAfter = $cashInTotalAfter - $cashOutTotalAfter;
            }

            $opOpeningBefore = 0;
            $opOpeningAfter = 0;
            $endOpBalanceBefore = $isWirausaha ? $netCashFlowBefore : 0;
            $endOpBalanceAfter = $isWirausaha ? $netCashFlowAfter : 0;

            // Realization costs
            $loanAmount = (float) ($evaluation->loan_amount ?? 0);
            $termMonths = (int) ($evaluation->loan_term_months ?? 0);
            $interestRate = (float) ($evaluation->loan_interest_rate ?? 0);
            $loanType = (string) ($evaluation->loan_type ?? 'Pinjaman Angsuran');
            if ($isMusiman) {
                $loanType = 'Pinjaman Musiman';
            }

            $costs = $this->calculator->calculateRealizationCosts(
                $loanAmount,
                $termMonths,
                isset($validated['loan_provision_rate']) ? (float) $validated['loan_provision_rate'] : null,
                isset($validated['loan_admin_rate']) ? (float) $validated['loan_admin_rate'] : null,
                (float) ($validated['loan_duty_stamp_cost'] ?? 0),
                (float) ($validated['loan_notary_public_cost'] ?? 0),
                (float) ($validated['loan_insurance_cost'] ?? 0),
                (float) ($validated['loan_other_cost'] ?? 0)
            );

            // Proposed installment
            $installmentData = $this->calculator->calculateInstallment(
                $loanAmount,
                $interestRate,
                $termMonths,
                $loanType
            );

            // Max loan
            $rpcRatio = (float) ($validated['rpc_ratio'] ?? $evaluation->rpc_ratio ?? 70);
            $maxLoan = $this->calculator->calculateMaxLoan(
                $netCashFlowBefore,
                $rpcRatio,
                $termMonths,
                $interestRate,
                $loanType,
                $isMusiman ? $seasonalBefore : 0.0
            );

            // DSR
            $dsr = $this->calculator->calculateDsr(
                $installmentData['installment'],
                $otherBankBefore,
                $netCashFlowBefore
            );

            // Final balances
            $cashBankTotalBefore = $endOpBalanceBefore - $costs['total_cost'] + $loanAmount;
            $cashBankTotalAfter = $endOpBalanceAfter - $installmentData['installment'];
            $loanRemBalanceBefore = $loanAmount;
            $loanRemBalanceAfter = $loanRemBalanceBefore - $installmentData['principal'];

            // Prepare record attributes
            $cashflowAttributes = array_merge($validated, [
                'cash_in_other_before' => $cashInOtherBefore,
                'cash_in_other_after' => $cashInOtherAfter,
                'cash_in_other_details' => $cashInOtherDetails,
                'cash_in_total_before' => $cashInTotalBefore,
                'cash_in_total_after' => $cashInTotalAfter,
                'hh_total_before' => $hhBefore,
                'hh_total_after' => $hhAfter,
                'biz_total_before' => $bizBefore,
                'biz_total_after' => $bizAfter,
                'biz_seasonal_total_before' => $bizSeasonalTotalBefore,
                'biz_seasonal_total_after' => $bizSeasonalTotalAfter,
                'other_bank_installments_before' => $otherBankBefore,
                'other_bank_installments_after' => $otherBankAfter,
                'cash_out_total_before' => $cashOutTotalBefore,
                'cash_out_total_after' => $cashOutTotalAfter,
                'net_cash_flow_before' => $netCashFlowBefore,
                'net_cash_flow_after' => $netCashFlowAfter,
                'end_op_balance_before' => $endOpBalanceBefore,
                'end_op_balance_after' => $endOpBalanceAfter,

                'loan_provision_rate' => $costs['provision_rate'],
                'loan_admin_rate' => $costs['admin_rate'],
                'loan_provision_cost' => $costs['provision_cost'],
                'loan_administration_cost' => $costs['admin_cost'],
                'loan_total_cost' => $costs['total_cost'],

                'installment_proposed_rate' => $interestRate,
                'installment_proposed_term' => $termMonths,
                'installment_proposed_principal' => $installmentData['principal'],
                'installment_proposed_interest' => $installmentData['interest'],
                'installment_proposed_total' => $installmentData['installment'],
                'installment_proposed_amount' => (float) ($validated['installment_proposed_amount'] ?? $installmentData['installment']),

                'cash_bank_total_before' => $cashBankTotalBefore,
                'cash_bank_total_after' => $cashBankTotalAfter,
                'loan_rem_balance_before' => $loanRemBalanceBefore,
                'loan_rem_balance_after' => $loanRemBalanceAfter,

                'rpc_ratio' => $rpcRatio,
                'net_cash_flow' => $netCashFlowBefore,
                'dsr' => $dsr,
                'max_loan' => $maxLoan,
                'proposed_installment' => $installmentData['installment'],
            ]);

            // Upsert cashflow
            $cashflow = $evaluation->cashflow()->updateOrCreate(
                ['evaluation_v2_id' => $evaluation->id],
                $cashflowAttributes
            );

            // Summary
            $summary = [
                'net_cash_flow' => (float) $netCashFlowBefore,
                'dsr' => (float) $dsr,
                'max_loan' => (float) $maxLoan,
            ];

            $completedAt = $evaluation->stage_completed_at ?? [];
            if ($markCompleted || isset($completedAt['cashflow'])) {
                $completedAt['cashflow'] = now()->toDateTimeString();
                $evaluation->stage_completed_at = $completedAt;
            }

            $summaries = $evaluation->stage_summaries ?? [];
            $summaries['cashflow'] = $summary;
            $evaluation->stage_summaries = $summaries;

            $evaluation->save();

            // Warnings
            $this->warningService->setWarnings($evaluation, 'cashflow');
            $this->warningService->clearWarning($evaluation, 'cashflow');

            activity()
                ->performedOn($evaluation)
                ->log('Evaluation Cashflow stage completed');

            return new StageResult($evaluation->fresh('cashflow'), $summary, [
                'cashflow' => $cashflow,
                'installment' => $installmentData,
                'costs' => $costs,
            ]);
        });
    }
}
