<?php

namespace App\Services;

use Carbon\Carbon;

class SlikCalculatorService
{
    /**
     * Calculate monthly installment based on interest method.
     * Ported exactly from v1 form-script.blade.php lines 1388-1437.
     */
    public function calculateInstallment(
        float $originalAmount,
        float $outstandingBalance,
        float $annualRatePercent,
        int $termMonths,
        string $interestMethod = 'Flat'
    ): float {
        if ($termMonths <= 0) {
            return 0;
        }

        $monthlyRate = ($annualRatePercent / 100) / 12;
        $installment = 0;

        switch (strtolower(trim($interestMethod))) {
            case 'flat':
                // (Original / Term) + (Original * Rate / 12)
                $principal = $originalAmount / $termMonths;
                $interest = $originalAmount * $monthlyRate;
                $installment = $principal + $interest;
                break;

            case 'anuitas':
                // PMT = P * r * (1 + r)^n / ((1 + r)^n - 1)
                if ($monthlyRate == 0) {
                    $installment = $originalAmount / $termMonths;
                } else {
                    $numerator = $originalAmount * $monthlyRate * pow(1 + $monthlyRate, $termMonths);
                    $denominator = pow(1 + $monthlyRate, $termMonths) - 1;
                    $installment = $denominator != 0 ? ($numerator / $denominator) : 0;
                }
                break;

            case 'efektif':
                // Principal = Original / Term, Interest = Outstanding * Rate / 12
                $principalPortion = $originalAmount / $termMonths;
                $interestPortion = $outstandingBalance * $monthlyRate;
                $installment = $principalPortion + $interestPortion;
                break;

            case 'musiman':
                // Seasonal: Interest only monthly, principal at maturity
                $installment = $originalAmount * $monthlyRate;
                break;

            default:
                // Default to Flat calculation if unrecognized
                $principal = $originalAmount / $termMonths;
                $interest = $originalAmount * $monthlyRate;
                $installment = $principal + $interest;
                break;
        }

        return (float) round($installment);
    }

    /**
     * Calculate difference in months between realization date and maturity date.
     * Ported from v1 form-script.blade.php lines 1439-1470.
     */
    public function calculateTenorMonths(?string $realizationDate, ?string $maturityDate): ?int
    {
        if (empty($realizationDate) || empty($maturityDate)) {
            return null;
        }

        try {
            $start = Carbon::parse($realizationDate);
            $end = Carbon::parse($maturityDate);

            if ($end->lessThanOrEqualTo($start)) {
                return 0;
            }

            $months = ($end->year - $start->year) * 12 - $start->month + $end->month;

            return $months >= 0 ? $months : 0;
        } catch (\Throwable $e) {
            return null;
        }
    }
}
