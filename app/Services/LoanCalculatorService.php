<?php

namespace App\Services;

class LoanCalculatorService
{
    /**
     * Calculate proposed loan installment components.
     * Ported from v1 form-script.blade.php (lines 1297-1310, 1557-1571) & EvaluationController@store.
     *
     * @return array{principal: float, interest: float, installment: float}
     */
    public function calculateInstallment(
        float $principal,
        float $annualRatePercent,
        int $termMonths,
        string $loanType = 'Pinjaman Angsuran'
    ): array {
        if ($principal <= 0 || $termMonths <= 0) {
            return [
                'principal' => 0.0,
                'interest' => 0.0,
                'installment' => 0.0,
            ];
        }

        $monthlyRate = ($annualRatePercent / 100) / 12;

        if (trim($loanType) === 'Pinjaman Musiman') {
            $monthlyInterest = round($principal * $monthlyRate);
            $monthlyPrincipal = 0.0;
            $monthlyInstallment = $monthlyInterest;
        } elseif (trim($loanType) === 'Pinjaman Anuitas') {
            if ($monthlyRate == 0) {
                $monthlyInstallment = round($principal / $termMonths);
                $monthlyInterest = 0.0;
                $monthlyPrincipal = $monthlyInstallment;
            } else {
                // Standard PMT = P * r * (1+r)^n / ((1+r)^n - 1)
                $numerator = $principal * $monthlyRate * pow(1 + $monthlyRate, $termMonths);
                $denominator = pow(1 + $monthlyRate, $termMonths) - 1;
                $monthlyInstallment = round($numerator / $denominator);
                // First month interest & principal breakdown
                $monthlyInterest = round($principal * $monthlyRate);
                $monthlyPrincipal = round($monthlyInstallment - $monthlyInterest, 2);
            }
        } else {
            // Standard Flat (Pinjaman Angsuran)
            $monthlyInterest = round($principal * $monthlyRate);
            $tenor = $termMonths > 0 ? $termMonths : 1;
            $monthlyPrincipal = round($principal / $tenor, 2);
            $monthlyInstallment = round($monthlyInterest + $monthlyPrincipal);
        }

        return [
            'principal' => (float) $monthlyPrincipal,
            'interest' => (float) $monthlyInterest,
            'installment' => (float) $monthlyInstallment,
        ];
    }

    /**
     * Calculate maximum loan capacity based on Net Income and RPC Ratio.
     * Ported from v1 form-script.blade.php lines 1214-1267.
     */
    public function calculateMaxLoan(
        float $netCashFlowBefore,
        float $rpcRatioPercent,
        int $termMonths,
        float $annualRatePercent,
        string $loanType = 'Pinjaman Angsuran',
        float $seasonalRevenue = 0.0
    ): float {
        return $this->calculateMaxLoanDetails(
            $netCashFlowBefore,
            $rpcRatioPercent,
            $termMonths,
            $annualRatePercent,
            $loanType,
            $seasonalRevenue
        )['max_loan'];
    }

    /**
     * Calculate maximum loan capacity and detailed step-by-step breakdown.
     *
     * @return array{
     *     net_cash_flow: float,
     *     rpc_ratio: float,
     *     monthly_capacity: float,
     *     term_months: int,
     *     annual_rate: float,
     *     monthly_rate: float,
     *     loan_type: string,
     *     formula_name: string,
     *     seasonal_revenue: float,
     *     is_capped_by_seasonal: bool,
     *     raw_max_loan: float,
     *     max_loan: float
     * }
     */
    public function calculateMaxLoanDetails(
        float $netCashFlowBefore,
        float $rpcRatioPercent,
        int $termMonths,
        float $annualRatePercent,
        string $loanType = 'Pinjaman Angsuran',
        float $seasonalRevenue = 0.0
    ): array {
        $loanTypeClean = trim($loanType);
        $isMusiman = str_contains(strtolower($loanTypeClean), 'musiman');
        $isAnuitas = str_contains(strtolower($loanTypeClean), 'anuitas');

        $formulaName = match (true) {
            $isAnuitas => 'Pinjaman Anuitas (Present Value Factor)',
            $isMusiman => 'Pinjaman Musiman (Akumulasi Kapasitas Panen)',
            default => 'Pinjaman Angsuran (Flat Installment Model)',
        };

        if ($termMonths <= 0 || $netCashFlowBefore <= 0) {
            return [
                'net_cash_flow' => max(0.0, $netCashFlowBefore),
                'rpc_ratio' => $rpcRatioPercent,
                'monthly_capacity' => 0.0,
                'term_months' => $termMonths,
                'annual_rate' => $annualRatePercent,
                'monthly_rate' => round($annualRatePercent / 12, 4),
                'loan_type' => $loanTypeClean,
                'formula_name' => $formulaName,
                'seasonal_revenue' => $seasonalRevenue,
                'is_capped_by_seasonal' => false,
                'raw_max_loan' => 0.0,
                'max_loan' => 0.0,
            ];
        }

        $rpcValue = $rpcRatioPercent / 100;
        $monthlyCapacity = $netCashFlowBefore * $rpcValue;
        $numerator = min($netCashFlowBefore, $monthlyCapacity);

        $ratePerMonth = $annualRatePercent / 1200; // (% / 1200)
        $limit = 0.0;
        $isCappedBySeasonal = false;

        if ($isAnuitas) {
            if ($ratePerMonth == 0) {
                $limit = $numerator * $termMonths;
            } else {
                $pvFactor = (1 - pow(1 + $ratePerMonth, -$termMonths)) / $ratePerMonth;
                $limit = $numerator * $pvFactor;
            }
        } elseif ($isMusiman) {
            // Opsi Rekomendasi A: Akumulasi Kapasitas Pembayaran Bersih (Cashflow-based Harvest Capacity)
            // Seluruh porsi kapasitas kas bersih selama masa panen dialokasikan untuk melunasi pokok + bunga di akhir musim
            $limit = ($numerator * $termMonths) / (1 + ($ratePerMonth * $termMonths));

            // Sebagai batas atas pengaman, plafon tidak boleh melampaui Omset Musiman
            if ($seasonalRevenue > 0 && $limit > $seasonalRevenue) {
                $limit = $seasonalRevenue;
                $isCappedBySeasonal = true;
            }
        } else {
            // Default / Pinjaman Angsuran
            $limit = ($numerator * $termMonths) / (1 + ($ratePerMonth * $termMonths));
        }

        $rounded = (float) (floor($limit / 1000000) * 1000000);

        return [
            'net_cash_flow' => $netCashFlowBefore,
            'rpc_ratio' => $rpcRatioPercent,
            'monthly_capacity' => (float) round($monthlyCapacity),
            'term_months' => $termMonths,
            'annual_rate' => $annualRatePercent,
            'monthly_rate' => round($annualRatePercent / 12, 4),
            'loan_type' => $loanTypeClean,
            'formula_name' => $formulaName,
            'seasonal_revenue' => $seasonalRevenue,
            'is_capped_by_seasonal' => $isCappedBySeasonal,
            'raw_max_loan' => (float) round($limit),
            'max_loan' => $rounded,
        ];
    }

    /**
     * Calculate realization costs and fee rates.
     * Ported from v1 form-script.blade.php lines 1270-1294 & EvaluationController@store.
     */
    public function calculateRealizationCosts(
        float $loanAmount,
        int $termMonths,
        ?float $provisionRate = null,
        ?float $adminRate = null,
        float $dutyStamp = 0,
        float $notary = 0,
        float $insurance = 0,
        float $other = 0
    ): array {
        $defaultRate = ($termMonths < 3) ? 0.5 : 1.0;
        $provRate = $provisionRate !== null ? $provisionRate : $defaultRate;
        $admRate = $adminRate !== null ? $adminRate : $defaultRate;

        $provisionCost = round($loanAmount * ($provRate / 100));
        $adminCost = round($loanAmount * ($admRate / 100));
        $totalCost = $provisionCost + $adminCost + $dutyStamp + $notary + $insurance + $other;

        return [
            'provision_rate' => (float) $provRate,
            'admin_rate' => (float) $admRate,
            'provision_cost' => (float) $provisionCost,
            'admin_cost' => (float) $adminCost,
            'duty_stamp_cost' => (float) $dutyStamp,
            'notary_cost' => (float) $notary,
            'insurance_cost' => (float) $insurance,
            'other_cost' => (float) $other,
            'total_cost' => (float) $totalCost,
        ];
    }

    /**
     * Calculate Debt Service Ratio (DSR).
     * DSR = ((Proposed Installment + Other Bank Installments) / Net Cash Flow) * 100
     * Ported from v1 form-script.blade.php lines 449-460.
     */
    public function calculateDsr(
        float $proposedMonthlyInstallment,
        float $otherBankInstallments,
        float $netCashFlowBefore
    ): float {
        if ($netCashFlowBefore <= 0) {
            return 0.0;
        }

        return (float) round((($proposedMonthlyInstallment + $otherBankInstallments) / $netCashFlowBefore) * 100, 2);
    }

    /**
     * Calculate Debt to Asset Ratio (DAR).
     * DAR = (Total External Loans / Total Assets) * 100
     * Ported from v1 form-script.blade.php lines 462-475.
     */
    public function calculateDar(float $totalExternalLoansOutstanding, float $totalAssets): float
    {
        if ($totalAssets <= 0) {
            return 0.0;
        }

        return (float) round(($totalExternalLoansOutstanding / $totalAssets) * 100, 2);
    }

    /**
     * Calculate Debt to Equity Ratio (DER).
     * DER = (Total External Loans / Modal Usaha) * 100
     * Ported from v1 form-script.blade.php lines 477-490.
     */
    public function calculateDer(float $totalExternalLoansOutstanding, float $modalUsaha): float
    {
        if ($modalUsaha <= 0) {
            return 0.0;
        }

        return (float) round(($totalExternalLoansOutstanding / $modalUsaha) * 100, 2);
    }

    /**
     * Calculate bank value based on collateral type.
     * Certificate: 80%, Vehicle: 50%, Others: 100%
     * Ported from v1 form-script.blade.php lines 1496-1504.
     */
    public function calculateCollateralBankValue(string $type, float $marketValue, ?float $ratioPercent = null): float
    {
        if ($ratioPercent !== null && $ratioPercent > 0) {
            return (float) round($marketValue * ($ratioPercent / 100));
        }

        $normalizedType = strtolower(trim($type));

        if (
            $normalizedType === 'certificate' ||
            str_contains($normalizedType, 'shm') ||
            str_contains($normalizedType, 'shgb') ||
            str_contains($normalizedType, 'sertifikat') ||
            str_contains($normalizedType, 'tanah') ||
            str_contains($normalizedType, 'properti') ||
            str_contains($normalizedType, 'property')
        ) {
            return (float) round($marketValue * 0.8);
        }

        if (
            $normalizedType === 'vehicle' ||
            str_contains($normalizedType, 'kendaraan') ||
            str_contains($normalizedType, 'bpkb') ||
            str_contains($normalizedType, 'motor') ||
            str_contains($normalizedType, 'mobil')
        ) {
            return (float) round($marketValue * 0.5);
        }

        return 0.0;
    }
}
