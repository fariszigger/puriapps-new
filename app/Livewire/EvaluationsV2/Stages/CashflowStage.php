<?php

namespace App\Livewire\EvaluationsV2\Stages;

use App\Http\Requests\EvaluationV2\SaveCashflowRequest;
use App\Models\EvaluationV2;
use App\Services\Evaluations\CashFlowStageService;
use App\Services\LoanCalculatorService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Component;

class CashflowStage extends Component
{
    use AuthorizesRequests;

    public EvaluationV2 $evaluation;
    public bool $isReadOnly = false;

    // Minimum Cash/Bank Balance
    public $min_monthly_cash_bank_balance = 0;

    // Operating Opening Balance
    public $op_opening_balance_before = 0;
    public $op_opening_balance_after = 0;

    // Cash In
    public $cash_in_salary_before = 0;
    public $cash_in_salary_after = 0;
    public $cash_in_business_before = 0;
    public $cash_in_business_after = 0;
    public $cash_in_seasonal_before = 0;
    public $cash_in_seasonal_after = 0;
    public $cash_in_other_before = 0;
    public $cash_in_other_after = 0;
    public array $other_incomes = [];
    public $capital_injection_amount = 0;

    // Household Expenses
    public $hh_living_before = 0;
    public $hh_living_after = 0;
    public $hh_utilities_before = 0;
    public $hh_utilities_after = 0;
    public $hh_education_before = 0;
    public $hh_education_after = 0;
    public $hh_telecom_before = 0;
    public $hh_telecom_after = 0;
    public $hh_transport_before = 0;
    public $hh_transport_after = 0;
    public $hh_entertainment_before = 0;
    public $hh_entertainment_after = 0;
    public $hh_rent_before = 0;
    public $hh_rent_after = 0;
    public $hh_other_before = 0;
    public $hh_other_after = 0;

    // Business Expenses
    public $biz_hpp_before = 0;
    public $biz_hpp_after = 0;
    public $biz_labor_before = 0;
    public $biz_labor_after = 0;
    public $biz_telecom_before = 0;
    public $biz_telecom_after = 0;
    public $biz_transport_before = 0;
    public $biz_transport_after = 0;
    public $biz_utilities_before = 0;
    public $biz_utilities_after = 0;
    public $biz_rent_before = 0;
    public $biz_rent_after = 0;
    public $biz_other_before = 0;
    public $biz_other_after = 0;

    // Other Expenses
    public $other_expenses_before = 0;
    public $other_expenses_after = 0;

    // Realization Costs / Fees
    public $loan_provision_rate = null;
    public $loan_admin_rate = null;
    public $loan_provision_cost = 0;
    public $loan_administration_cost = 0;
    public $loan_duty_stamp_cost = 0;
    public $loan_notary_public_cost = 0;
    public $loan_insurance_cost = 0;
    public $loan_other_cost = 0;

    // Proposed Installment & Ratios
    public $rpc_ratio = 70;
    public $installment_proposed_amount = null;

    public function mount(EvaluationV2 $evaluation, bool $isReadOnly = false): void
    {
        $this->evaluation = $evaluation->fresh(['cashflow', 'loans']) ?? $evaluation->load(['cashflow', 'loans']);
        $this->isReadOnly = $isReadOnly;

        $cf = $this->evaluation->cashflow;

        if ($cf) {
            $this->min_monthly_cash_bank_balance = (float) $cf->min_monthly_cash_bank_balance;
            $this->op_opening_balance_before = 0;
            $this->op_opening_balance_after = 0;

            $this->cash_in_salary_before = (float) $cf->cash_in_salary_before;
            $this->cash_in_salary_after = (float) $cf->cash_in_salary_after;
            $this->cash_in_business_before = (float) $cf->cash_in_business_before;
            $this->cash_in_business_after = (float) $cf->cash_in_business_after;
            $this->cash_in_seasonal_before = (float) ($cf->cash_in_seasonal_before ?? 0);
            $this->cash_in_seasonal_after = (float) ($cf->cash_in_seasonal_after ?? 0);
            $this->cash_in_other_before = (float) $cf->cash_in_other_before;
            $this->cash_in_other_after = (float) $cf->cash_in_other_after;
            $this->capital_injection_amount = $this->isModalKerja()
                ? (float) ($this->evaluation->loan_amount ?? 0)
                : 0;

            $details = $cf->cash_in_other_details;
            if (is_string($details)) {
                $details = json_decode($details, true);
            }

            if (!empty($details) && is_array($details)) {
                $this->other_incomes = array_values(array_map(function ($item) {
                    return [
                        'name' => (string) ($item['name'] ?? ''),
                        'before' => (float) ($item['before'] ?? 0),
                        'after' => (float) ($item['after'] ?? 0),
                    ];
                }, $details));
            } elseif ($this->cash_in_other_before > 0 || $this->cash_in_other_after > 0) {
                $this->other_incomes = [
                    [
                        'name' => 'Pendapatan Lain-lain',
                        'before' => $this->cash_in_other_before,
                        'after' => $this->cash_in_other_after,
                    ]
                ];
            } elseif ($this->isReadOnly) {
                $this->other_incomes = [];
            } else {
                $this->other_incomes = [
                    ['name' => '', 'before' => 0, 'after' => 0]
                ];
            }

            $this->hh_living_before = (float) $cf->hh_living_before;
            $this->hh_living_after = (float) $cf->hh_living_after;
            $this->hh_utilities_before = (float) $cf->hh_utilities_before;
            $this->hh_utilities_after = (float) $cf->hh_utilities_after;
            $this->hh_education_before = (float) $cf->hh_education_before;
            $this->hh_education_after = (float) $cf->hh_education_after;
            $this->hh_telecom_before = (float) $cf->hh_telecom_before;
            $this->hh_telecom_after = (float) $cf->hh_telecom_after;
            $this->hh_transport_before = (float) $cf->hh_transport_before;
            $this->hh_transport_after = (float) $cf->hh_transport_after;
            $this->hh_entertainment_before = (float) $cf->hh_entertainment_before;
            $this->hh_entertainment_after = (float) $cf->hh_entertainment_after;
            $this->hh_rent_before = (float) $cf->hh_rent_before;
            $this->hh_rent_after = (float) $cf->hh_rent_after;
            $this->hh_other_before = (float) $cf->hh_other_before;
            $this->hh_other_after = (float) $cf->hh_other_after;

            $this->biz_hpp_before = (float) $cf->biz_hpp_before;
            $this->biz_hpp_after = (float) $cf->biz_hpp_after;
            $this->biz_labor_before = (float) $cf->biz_labor_before;
            $this->biz_labor_after = (float) $cf->biz_labor_after;
            $this->biz_telecom_before = (float) $cf->biz_telecom_before;
            $this->biz_telecom_after = (float) $cf->biz_telecom_after;
            $this->biz_transport_before = (float) $cf->biz_transport_before;
            $this->biz_transport_after = (float) $cf->biz_transport_after;
            $this->biz_utilities_before = (float) $cf->biz_utilities_before;
            $this->biz_utilities_after = (float) $cf->biz_utilities_after;
            $this->biz_rent_before = (float) $cf->biz_rent_before;
            $this->biz_rent_after = (float) $cf->biz_rent_after;
            $this->biz_other_before = (float) $cf->biz_other_before;
            $this->biz_other_after = (float) $cf->biz_other_after;
            $this->other_expenses_before = (float) $cf->other_expenses_before;
            $this->other_expenses_after = (float) $cf->other_expenses_after;

            $this->loan_provision_rate = $cf->loan_provision_rate;
            $this->loan_admin_rate = $cf->loan_admin_rate;
            $this->loan_provision_cost = (float) $cf->loan_provision_cost;
            $this->loan_administration_cost = (float) $cf->loan_administration_cost;
            $this->loan_duty_stamp_cost = (float) $cf->loan_duty_stamp_cost;
            $this->loan_notary_public_cost = (float) $cf->loan_notary_public_cost;
            $this->loan_insurance_cost = (float) $cf->loan_insurance_cost;
            $this->loan_other_cost = (float) $cf->loan_other_cost;

            $this->rpc_ratio = (float) ($cf->rpc_ratio ?? 70);
            $this->installment_proposed_amount = $cf->installment_proposed_amount;
        } else {
            // Default initialization
            if ($this->isModalKerja()) {
                $this->capital_injection_amount = (float) ($this->evaluation->loan_amount ?? 0);
            } else {
                $this->capital_injection_amount = 0;
            }
            $this->other_incomes = $this->isReadOnly ? [] : [
                ['name' => '', 'before' => 0, 'after' => 0]
            ];
        }

        if (!$this->isKaryawan()) {
            $this->cash_in_salary_before = 0;
            $this->cash_in_salary_after = 0;
        }

        if (!$this->isWirausaha()) {
            $this->op_opening_balance_before = 0;
            $this->op_opening_balance_after = 0;
            $this->cash_in_business_before = 0;
            $this->cash_in_business_after = 0;
            $this->cash_in_seasonal_before = 0;
            $this->cash_in_seasonal_after = 0;
        }

        if ($this->isModalKerja()) {
            $this->capital_injection_amount = (float) ($this->evaluation->loan_amount ?? 0);
        } else {
            $this->capital_injection_amount = 0;
        }
    }

    public function isWirausaha(): bool
    {
        return ($this->evaluation->customer_entrepreneurship_status === 'Wirausaha');
    }

    public function isKaryawan(): bool
    {
        return method_exists($this->evaluation, 'isKaryawan')
            ? $this->evaluation->isKaryawan()
            : (!empty($this->evaluation->customer_employment_status) && $this->evaluation->customer_employment_status !== 'Bukan Karyawan');
    }

    public function isMusiman(): bool
    {
        return method_exists($this->evaluation, 'isMusiman')
            ? $this->evaluation->isMusiman()
            : (str_contains(strtolower($this->evaluation->loan_type ?? ''), 'musiman') || str_contains(strtolower($this->evaluation->loan_scheme ?? ''), 'musiman'));
    }

    public function isModalKerja(): bool
    {
        return method_exists($this->evaluation, 'isModalKerja')
            ? $this->evaluation->isModalKerja()
            : (strcasecmp(trim((string) ($this->evaluation->loan_scheme ?? '')), 'Modal Kerja') === 0);
    }

    public function addOtherIncome(): void
    {
        if ($this->isReadOnly) return;
        $this->other_incomes[] = [
            'name' => '',
            'before' => 0,
            'after' => 0,
        ];
    }

    public function removeOtherIncome(int $index): void
    {
        if ($this->isReadOnly) return;
        unset($this->other_incomes[$index]);
        $this->other_incomes = array_values($this->other_incomes);
    }

    public function copyBeforeToAfter(string $group): void
    {
        if ($this->isReadOnly) return;

        if ($group === 'income') {
            $this->cash_in_salary_after = $this->cash_in_salary_before;
            $this->cash_in_business_after = $this->cash_in_business_before;
            $this->cash_in_seasonal_after = $this->cash_in_seasonal_before;
            $this->cash_in_other_after = $this->cash_in_other_before;
            foreach ($this->other_incomes as $index => $income) {
                $this->other_incomes[$index]['after'] = $income['before'] ?? 0;
            }
            $this->dispatch('money-inputs-refresh');
        } elseif ($group === 'household') {
            $this->hh_living_after = $this->hh_living_before;
            $this->hh_utilities_after = $this->hh_utilities_before;
            $this->hh_education_after = $this->hh_education_before;
            $this->hh_telecom_after = $this->hh_telecom_before;
            $this->hh_transport_after = $this->hh_transport_before;
            $this->hh_entertainment_after = $this->hh_entertainment_before;
            $this->hh_rent_after = $this->hh_rent_before;
            $this->hh_other_after = $this->hh_other_before;
            $this->dispatch('money-inputs-refresh');
        } elseif ($group === 'business') {
            $this->biz_hpp_after = $this->biz_hpp_before;
            $this->biz_labor_after = $this->biz_labor_before;
            $this->biz_telecom_after = $this->biz_telecom_before;
            $this->biz_transport_after = $this->biz_transport_before;
            $this->biz_utilities_after = $this->biz_utilities_before;
            $this->biz_rent_after = $this->biz_rent_before;
            $this->biz_other_after = $this->biz_other_before;
            $this->dispatch('money-inputs-refresh');
        }
    }

    public function getCalculationsProperty(): array
    {
        $calculator = app(LoanCalculatorService::class);
        $isWirausaha = $this->isWirausaha();
        $isKaryawan = $this->isKaryawan();
        $isMusiman = $this->isMusiman();
        $tenor = (int) ($this->evaluation->loan_term_months ?? 0);
        $tenorDivisor = $tenor > 0 ? $tenor : 1;

        // Cash In Totals
        $otherBefore = 0;
        $otherAfter = 0;
        if (!empty($this->other_incomes)) {
            foreach ($this->other_incomes as $inc) {
                $otherBefore += (float) ($inc['before'] ?? 0);
                $otherAfter += (float) ($inc['after'] ?? 0);
            }
        } else {
            $otherBefore = (float) $this->cash_in_other_before;
            $otherAfter = (float) $this->cash_in_other_after;
        }

        $salaryBefore = $isKaryawan ? (float)$this->cash_in_salary_before : 0;
        $salaryAfter = $isKaryawan ? (float)$this->cash_in_salary_after : 0;

        $seasonalBefore = (float) $this->cash_in_seasonal_before;
        $seasonalAfter = (float) $this->cash_in_seasonal_after;
        $seasonalMonthlyBefore = $isMusiman ? (float) round($seasonalBefore / $tenorDivisor) : 0;
        $seasonalMonthlyAfter = $isMusiman ? (float) round($seasonalAfter / $tenorDivisor) : 0;

        if ($isMusiman) {
            $bizInBefore = $isWirausaha ? $seasonalMonthlyBefore : 0;
            $bizInAfter = $isWirausaha ? $seasonalMonthlyAfter : 0;
        } else {
            $bizInBefore = $isWirausaha ? (float)$this->cash_in_business_before : 0;
            $bizInAfter = $isWirausaha ? (float)$this->cash_in_business_after : 0;
        }
        $capInjection = $this->isModalKerja()
            ? (float) ($this->evaluation->loan_amount ?? $this->capital_injection_amount ?? 0)
            : 0;

        $cashInTotalBefore = $salaryBefore + $bizInBefore + $otherBefore;
        $cashInTotalAfter = $salaryAfter + $bizInAfter + $otherAfter + $capInjection;

        // Household Expenses Totals
        $hhTotalBefore = (float)$this->hh_living_before + (float)$this->hh_utilities_before + (float)$this->hh_education_before
            + (float)$this->hh_telecom_before + (float)$this->hh_transport_before + (float)$this->hh_entertainment_before
            + (float)$this->hh_rent_before + (float)$this->hh_other_before;

        $hhTotalAfter = (float)$this->hh_living_after + (float)$this->hh_utilities_after + (float)$this->hh_education_after
            + (float)$this->hh_telecom_after + (float)$this->hh_transport_after + (float)$this->hh_entertainment_after
            + (float)$this->hh_rent_after + (float)$this->hh_other_after;

        // Business Expenses Totals (ignored if not wirausaha)
        if ($isWirausaha) {
            $rawBizBefore = (float)$this->biz_hpp_before + (float)$this->biz_labor_before + (float)$this->biz_telecom_before
                + (float)$this->biz_transport_before + (float)$this->biz_utilities_before + (float)$this->biz_rent_before
                + (float)$this->biz_other_before;

            $rawBizAfter = (float)$this->biz_hpp_after + (float)$this->biz_labor_after + (float)$this->biz_telecom_after
                + (float)$this->biz_transport_after + (float)$this->biz_utilities_after + (float)$this->biz_rent_after
                + (float)$this->biz_other_after;

            if ($isMusiman) {
                $bizSeasonalTotalBefore = $rawBizBefore;
                $bizSeasonalTotalAfter = $rawBizAfter;
                $bizTotalBefore = (float) round($bizSeasonalTotalBefore / $tenorDivisor);
                $bizTotalAfter = (float) round($bizSeasonalTotalAfter / $tenorDivisor);
            } else {
                $bizSeasonalTotalBefore = 0;
                $bizSeasonalTotalAfter = 0;
                $bizTotalBefore = $rawBizBefore;
                $bizTotalAfter = $rawBizAfter;
            }
        } else {
            $bizSeasonalTotalBefore = 0;
            $bizSeasonalTotalAfter = 0;
            $bizTotalBefore = 0;
            $bizTotalAfter = 0;
        }

        $bizMonthlyProfitBefore = $bizInBefore - $bizTotalBefore;
        $bizMonthlyProfitAfter = $bizInAfter - $bizTotalAfter;

        // External SLIK Installments
        $slikInstallmentTotal = (float) $this->evaluation->loans()->sum('installment_amount');
        $otherBankBefore = $slikInstallmentTotal;
        $otherBankAfter = $slikInstallmentTotal;

        // Cash Out Totals
        $cashOutTotalBefore = $otherBankBefore + $hhTotalBefore + $bizTotalBefore + (float)$this->other_expenses_before;
        $cashOutTotalAfter = $otherBankAfter + $hhTotalAfter + $bizTotalAfter + (float)$this->other_expenses_after;

        // Net Cash Flow (For musiman: Cashflow Bulanan = Laba Berjalan Bulanan + Salary + OtherIn - Household - OtherExp)
        if ($isMusiman) {
            $netCashFlowBefore = $bizMonthlyProfitBefore + $salaryBefore + $otherBefore - $hhTotalBefore - (float)$this->other_expenses_before;
            $netCashFlowAfter = $bizMonthlyProfitAfter + $salaryAfter + $otherAfter + $capInjection - $hhTotalAfter - (float)$this->other_expenses_after;
        } else {
            $netCashFlowBefore = $cashInTotalBefore - $cashOutTotalBefore;
            $netCashFlowAfter = $cashInTotalAfter - $cashOutTotalAfter;
        }

        // Operating Balances (ignored if not wirausaha)
        $opOpenBefore = 0;
        $opOpenAfter = 0;
        $endOpBalanceBefore = $isWirausaha ? $netCashFlowBefore : 0;
        $endOpBalanceAfter = $isWirausaha ? $netCashFlowAfter : 0;

        // Loan Installment & Costs
        $loanAmount = (float) ($this->evaluation->loan_amount ?? 0);
        $termMonths = (int) ($this->evaluation->loan_term_months ?? 0);
        $interestRate = (float) ($this->evaluation->loan_interest_rate ?? 0);
        $loanType = (string) ($this->evaluation->loan_type ?? 'Pinjaman Angsuran');
        if ($isMusiman) {
            $loanType = 'Pinjaman Musiman';
        }

        $installment = $calculator->calculateInstallment($loanAmount, $interestRate, $termMonths, $loanType);
        $costs = $calculator->calculateRealizationCosts(
            $loanAmount,
            $termMonths,
            $this->loan_provision_rate !== null && $this->loan_provision_rate !== '' ? (float)$this->loan_provision_rate : null,
            $this->loan_admin_rate !== null && $this->loan_admin_rate !== '' ? (float)$this->loan_admin_rate : null,
            (float)$this->loan_duty_stamp_cost,
            (float)$this->loan_notary_public_cost,
            (float)$this->loan_insurance_cost,
            (float)$this->loan_other_cost
        );

        $netSurplusBefore = $netCashFlowBefore - $otherBankBefore;
        $netSurplusAfter = $netCashFlowAfter - $otherBankAfter - $installment['installment'];

        $dsr = $calculator->calculateDsr($installment['installment'], $otherBankBefore, $netCashFlowBefore);
        $dsrSalary = ($isKaryawan && $salaryBefore > 0)
            ? (float) round((($installment['installment'] + $otherBankBefore) / $salaryBefore) * 100, 2)
            : null;
        $maxLoanDetails = $calculator->calculateMaxLoanDetails(
            $netCashFlowBefore,
            (float)$this->rpc_ratio,
            $termMonths,
            $interestRate,
            $loanType,
            $isMusiman ? $seasonalBefore : 0.0
        );
        $maxLoan = $maxLoanDetails['max_loan'];

        $cashBankTotalBefore = $endOpBalanceBefore - $costs['total_cost'] + $loanAmount;
        $cashBankTotalAfter = $endOpBalanceAfter - $installment['installment'];

        $rpcRatio = (float)($this->rpc_ratio ?? 0);
        $rpcNominal = $rpcRatio > 0 ? round($netCashFlowBefore * ($rpcRatio / 100)) : 0.0;
        $isRpcDeficit = $installment['installment'] > 0 && $rpcNominal < $installment['installment'];
        $rpcDeficitAmount = $isRpcDeficit ? ($installment['installment'] - $rpcNominal) : 0.0;

        return [
            'otherInTotalBefore' => $otherBefore,
            'otherInTotalAfter' => $otherAfter,
            'cashInTotalBefore' => $cashInTotalBefore,
            'cashInTotalAfter' => $cashInTotalAfter,
            'hhTotalBefore' => $hhTotalBefore,
            'hhTotalAfter' => $hhTotalAfter,
            'bizTotalBefore' => $bizTotalBefore,
            'bizTotalAfter' => $bizTotalAfter,
            'bizSeasonalTotalBefore' => $bizSeasonalTotalBefore,
            'bizSeasonalTotalAfter' => $bizSeasonalTotalAfter,
            'bizMonthlyProfitBefore' => $bizMonthlyProfitBefore,
            'bizMonthlyProfitAfter' => $bizMonthlyProfitAfter,
            'slikInstallmentTotal' => $slikInstallmentTotal,
            'otherBankBefore' => $otherBankBefore,
            'otherBankAfter' => $otherBankAfter,
            'cashOutTotalBefore' => $cashOutTotalBefore,
            'cashOutTotalAfter' => $cashOutTotalAfter,
            'netCashFlowBefore' => $netCashFlowBefore,
            'netCashFlowAfter' => $netCashFlowAfter,
            'netSurplusBefore' => $netSurplusBefore,
            'netSurplusAfter' => $netSurplusAfter,
            'endOpBalanceBefore' => $endOpBalanceBefore,
            'endOpBalanceAfter' => $endOpBalanceAfter,
            'installment' => $installment,
            'costs' => $costs,
            'dsr' => $dsr,
            'dsrSalary' => $dsrSalary,
            'rpcNominal' => $rpcNominal,
            'isRpcDeficit' => $isRpcDeficit,
            'rpcDeficitAmount' => $rpcDeficitAmount,
            'maxLoan' => $maxLoan,
            'maxLoanDetails' => $maxLoanDetails,
            'cashBankTotalBefore' => $cashBankTotalBefore,
            'cashBankTotalAfter' => $cashBankTotalAfter,
            'isKaryawan' => $isKaryawan,
            'isMusiman' => $isMusiman,
            'salaryBefore' => $salaryBefore,
            'salaryAfter' => $salaryAfter,
            'seasonalBefore' => $seasonalBefore,
            'seasonalAfter' => $seasonalAfter,
            'seasonalMonthlyBefore' => $seasonalMonthlyBefore,
            'seasonalMonthlyAfter' => $seasonalMonthlyAfter,
            'bizInBefore' => $bizInBefore,
            'bizInAfter' => $bizInAfter,
        ];
    }

    public function save(CashFlowStageService $service): void
    {
        $this->performSave($service, markCompleted: true);
        $this->dispatch('stage-saved', stage: 'cashflow');
        session()->flash('message', 'Tahap Analisis Cash Flow berhasil disimpan.');
    }

    public function autoSave(string $targetStage, CashFlowStageService $service): void
    {
        if (!$this->isReadOnly) {
            try {
                $this->performSave($service, markCompleted: false);
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('CashflowStage autoSave error: ' . $e->getMessage());
            }
        }
        $this->dispatch('stage-switched', targetStage: $targetStage);
    }

    protected function performSave(CashFlowStageService $service, bool $markCompleted = true): void
    {
        $this->authorize('update', $this->evaluation);

        $otherBefore = 0;
        $otherAfter = 0;
        $cleanOtherIncomes = [];

        foreach ($this->other_incomes as $inc) {
            $name = trim((string) ($inc['name'] ?? ''));
            $b = (float) ($inc['before'] ?? 0);
            $a = (float) ($inc['after'] ?? 0);

            if ($name !== '' || $b > 0 || $a > 0) {
                $cleanOtherIncomes[] = [
                    'name' => $name,
                    'before' => $b,
                    'after' => $a,
                ];
                $otherBefore += $b;
                $otherAfter += $a;
            }
        }

        if (empty($cleanOtherIncomes) && ($this->cash_in_other_before > 0 || $this->cash_in_other_after > 0)) {
            $otherBefore = (float) $this->cash_in_other_before;
            $otherAfter = (float) $this->cash_in_other_after;
        }

        $this->cash_in_other_before = $otherBefore;
        $this->cash_in_other_after = $otherAfter;

        $isWirausaha = $this->isWirausaha();
        $isKaryawan = $this->isKaryawan();
        $isMusiman = $this->isMusiman();
        $isModalKerja = $this->isModalKerja();
        $this->capital_injection_amount = $isModalKerja
            ? (float) ($this->evaluation->loan_amount ?? 0)
            : 0;

        $tenor = (int) ($this->evaluation->loan_term_months ?? 0);
        $tenorDivisor = $tenor > 0 ? $tenor : 1;
        $seasonalBefore = (float) $this->cash_in_seasonal_before;
        $seasonalAfter = (float) $this->cash_in_seasonal_after;

        if ($isMusiman && $isWirausaha) {
            $bizInBefore = (float) round($seasonalBefore / $tenorDivisor);
            $bizInAfter = (float) round($seasonalAfter / $tenorDivisor);
        } else {
            $bizInBefore = $isWirausaha ? (float)$this->cash_in_business_before : 0;
            $bizInAfter = $isWirausaha ? (float)$this->cash_in_business_after : 0;
        }

        $payload = [
            'min_monthly_cash_bank_balance' => $this->min_monthly_cash_bank_balance,
            'op_opening_balance_before' => 0,
            'op_opening_balance_after' => 0,
            'cash_in_salary_before' => $isKaryawan ? (float)$this->cash_in_salary_before : 0,
            'cash_in_salary_after' => $isKaryawan ? (float)$this->cash_in_salary_after : 0,
            'cash_in_business_before' => $bizInBefore,
            'cash_in_business_after' => $bizInAfter,
            'cash_in_seasonal_before' => ($isMusiman && $isWirausaha) ? $seasonalBefore : 0,
            'cash_in_seasonal_after' => ($isMusiman && $isWirausaha) ? $seasonalAfter : 0,
            'cash_in_other_before' => $otherBefore,
            'cash_in_other_after' => $otherAfter,
            'other_incomes' => $cleanOtherIncomes,
            'cash_in_other_details' => $cleanOtherIncomes,
            'capital_injection_amount' => $this->capital_injection_amount,
            'hh_living_before' => $this->hh_living_before,
            'hh_living_after' => $this->hh_living_after,
            'hh_utilities_before' => $this->hh_utilities_before,
            'hh_utilities_after' => $this->hh_utilities_after,
            'hh_education_before' => $this->hh_education_before,
            'hh_education_after' => $this->hh_education_after,
            'hh_telecom_before' => $this->hh_telecom_before,
            'hh_telecom_after' => $this->hh_telecom_after,
            'hh_transport_before' => $this->hh_transport_before,
            'hh_transport_after' => $this->hh_transport_after,
            'hh_entertainment_before' => $this->hh_entertainment_before,
            'hh_entertainment_after' => $this->hh_entertainment_after,
            'hh_rent_before' => $this->hh_rent_before,
            'hh_rent_after' => $this->hh_rent_after,
            'hh_other_before' => $this->hh_other_before,
            'hh_other_after' => $this->hh_other_after,
            'biz_hpp_before' => $isWirausaha ? $this->biz_hpp_before : 0,
            'biz_hpp_after' => $isWirausaha ? $this->biz_hpp_after : 0,
            'biz_labor_before' => $isWirausaha ? $this->biz_labor_before : 0,
            'biz_labor_after' => $isWirausaha ? $this->biz_labor_after : 0,
            'biz_telecom_before' => $isWirausaha ? $this->biz_telecom_before : 0,
            'biz_telecom_after' => $isWirausaha ? $this->biz_telecom_after : 0,
            'biz_transport_before' => $isWirausaha ? $this->biz_transport_before : 0,
            'biz_transport_after' => $isWirausaha ? $this->biz_transport_after : 0,
            'biz_utilities_before' => $isWirausaha ? $this->biz_utilities_before : 0,
            'biz_utilities_after' => $isWirausaha ? $this->biz_utilities_after : 0,
            'biz_rent_before' => $isWirausaha ? $this->biz_rent_before : 0,
            'biz_rent_after' => $isWirausaha ? $this->biz_rent_after : 0,
            'biz_other_before' => $isWirausaha ? $this->biz_other_before : 0,
            'biz_other_after' => $isWirausaha ? $this->biz_other_after : 0,
            'biz_seasonal_total_before' => ($isMusiman && $isWirausaha) ? (
                (float)$this->biz_hpp_before + (float)$this->biz_labor_before + (float)$this->biz_telecom_before
                + (float)$this->biz_transport_before + (float)$this->biz_utilities_before + (float)$this->biz_rent_before
                + (float)$this->biz_other_before
            ) : 0,
            'biz_seasonal_total_after' => ($isMusiman && $isWirausaha) ? (
                (float)$this->biz_hpp_after + (float)$this->biz_labor_after + (float)$this->biz_telecom_after
                + (float)$this->biz_transport_after + (float)$this->biz_utilities_after + (float)$this->biz_rent_after
                + (float)$this->biz_other_after
            ) : 0,
            'other_bank_installments_before' => (float) $this->evaluation->loans()->sum('installment_amount'),
            'other_bank_installments_after' => (float) $this->evaluation->loans()->sum('installment_amount'),
            'other_expenses_before' => $this->other_expenses_before,
            'other_expenses_after' => $this->other_expenses_after,
            'loan_provision_rate' => $this->loan_provision_rate,
            'loan_admin_rate' => $this->loan_admin_rate,
            'loan_provision_cost' => $this->loan_provision_cost,
            'loan_administration_cost' => $this->loan_administration_cost,
            'loan_duty_stamp_cost' => $this->loan_duty_stamp_cost,
            'loan_notary_public_cost' => $this->loan_notary_public_cost,
            'loan_insurance_cost' => $this->loan_insurance_cost,
            'loan_other_cost' => $this->loan_other_cost,
            'rpc_ratio' => $this->rpc_ratio,
        ];

        $rules = (new SaveCashflowRequest())->rules();
        $validated = validator($payload, $rules)->validate();

        $service->save($this->evaluation, $validated, markCompleted: $markCompleted);
    }

    public function render()
    {
        return view('livewire.evaluations-v2.stages.cashflow-stage', [
            'calc' => $this->calculations,
        ]);
    }
}
