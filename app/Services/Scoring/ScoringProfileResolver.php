<?php

namespace App\Services\Scoring;

use App\Models\EvaluationV2;

class ScoringProfileResolver
{
    /**
     * Resolve the 500-Point 5C v2 scoring profile, segment details, binding policy, and active questions.
     */
    public function resolve(EvaluationV2 $evaluation): array
    {
        $evaluation->loadMissing(['customer', 'collaterals', 'cashflow']);

        $purpose = $this->resolvePurpose($evaluation);
        $repayment = $evaluation->isMusiman() ? 'musiman' : 'angsuran';
        $collateral = $this->resolveCollateralType($evaluation);
        $binding = $this->resolveBindingPolicy($evaluation);

        $isDual = $evaluation->isDualIncome();
        $salary = (float) ($evaluation->cashflow?->cash_in_salary_before ?? 0);
        $bizGross = (float) ($evaluation->cashflow?->cash_in_business_before ?? 0);
        $bizHpp = (float) ($evaluation->cashflow?->biz_hpp_before ?? 0);
        $bizProfit = max(0, $bizGross - $bizHpp);

        // 70% haircut on business profit for dual-income share assessment
        $effectiveBizIncome = $bizProfit * 0.70;
        $totalDualIncome = $salary + $effectiveBizIncome;

        $salaryShare = 1.0;
        $bizShare = 0.0;
        $isDualBlended = false;
        $dualIndependentCoverage = false;

        if ($isDual && $totalDualIncome > 0) {
            $salaryShare = round($salary / $totalDualIncome, 4);
            $bizShare = round($effectiveBizIncome / $totalDualIncome, 4);

            $installment = (float) ($evaluation->cashflow?->installment_proposed_total
                ?? $evaluation->cashflow?->installment_proposed_amount
                ?? $evaluation->installment_proposed_total
                ?? 0);

            if ($installment > 0 && $salary >= $installment && $effectiveBizIncome >= $installment) {
                $dualIndependentCoverage = true;
            } elseif ($installment > 0 && $salary >= (0.70 * $installment) && $effectiveBizIncome >= (0.70 * $installment)) {
                $dualIndependentCoverage = true;
            }

            if ($bizShare >= 0.30) {
                $isDualBlended = true;
                $segment = 'dual';
            } else {
                $segment = 'karyawan';
            }
        } elseif ($evaluation->isWirausaha()) {
            $segment = 'wirausaha';
            $salaryShare = 0.0;
            $bizShare = 1.0;
        } else {
            $segment = 'karyawan';
            $salaryShare = 1.0;
            $bizShare = 0.0;
        }

        $maxPoints = [
            'character' => 100,
            'capacity' => 150,
            'capital' => 100,
            'collateral' => 75,
            'condition' => 75,
        ];

        $weights = [
            'character' => 20,
            'capacity' => 30,
            'capital' => 20,
            'collateral' => 15,
            'condition' => 15,
        ];

        $questions = [
            'character' => ['CH1', 'CH2', 'CH3', 'CH4', 'CH5'],
            'capacity' => ['CP1', 'CP2', 'CP3', 'CP4', 'CP5', 'CP6'],
            'capital' => ['CA1', 'CA2', 'CA3', 'CA4'],
            'collateral' => ['CL1', 'CL2', 'CL3'],
            'condition' => ['CO1', 'CO2', 'CO3', 'CO4'],
        ];

        $purposeLabel = match ($purpose) {
            'investasi' => 'Investasi',
            'konsumsi' => 'Konsumsi',
            default => 'Modal Usaha',
        };
        $segmentLabel = match ($segment) {
            'dual' => 'Dual Income (' . round($salaryShare * 100) . '% Gaji / ' . round($bizShare * 100) . '% Usaha)',
            'wirausaha' => 'Wirausaha',
            default => 'Karyawan',
        };
        $colLabel = $collateral === 'bpkb' ? 'BPKB' : 'Sertifikat';

        $label = "5C 500-Point (v2.0) · {$purposeLabel} · " . ucfirst($repayment) . " · {$segmentLabel} · {$colLabel}";
        $key = "5c_v2_{$purpose}_{$repayment}_{$segment}_{$collateral}";

        return [
            'version' => config('scoring_v2.version', 'v2.0'),
            'key' => $key,
            'number' => 2,
            'label' => $label,
            'segment' => $segment,
            'purpose' => $purpose,
            'repayment' => $repayment,
            'income' => $segment,
            'collateral' => $collateral,
            'binding' => $binding,
            'is_dual_income' => $isDualBlended,
            'salary_share' => $salaryShare,
            'biz_share' => $bizShare,
            'bonus_applicable' => $dualIndependentCoverage,
            'total_max_points' => 500,
            'max_points' => $maxPoints,
            'weights' => $weights,
            'questions' => $questions,
        ];
    }

    /**
     * Resolve Gate G1 Binding Policy Matrix based on primary collateral proof_type and plafond.
     *
     * Rules:
     * - Sertifikat Elektronik -> APHT for all plafonds
     * - SHM or SHGB < 25,000,000 -> Waarmerking
     * - SHM or SHGB >= 25,000,000 and < 50,000,000 -> SKMHT (with conversion tracking to APHT)
     * - SHM or SHGB >= 50,000,000 -> APHT
     * - BPKB < 15,000,000 -> Waarmerking
     * - BPKB >= 15,000,000 -> Fidusia
     */
    public function resolveBindingPolicy(EvaluationV2 $evaluation): array
    {
        $plafond = (float) ($evaluation->loan_amount ?? 0);
        if ($evaluation->collaterals->isEmpty()) {
            return [
                'required_binding' => null,
                'binding_weight_tier' => 'none',
                'proof_type' => null,
                'plafond' => $plafond,
                'requires_skmht_conversion_tracker' => false,
                'creates_security_right' => false,
                'summary' => 'Agunan belum dilampirkan',
            ];
        }

        $primary = $evaluation->collaterals->sortByDesc(function ($c) {
            return (float) ($c->pivot->bank_value ?? $c->bank_value ?? 0);
        })->first();

        $type = strtolower(trim((string) ($primary->type ?? '')));
        $proofRaw = trim((string) ($primary->proof_type ?? ''));
        $proofUpper = strtoupper($proofRaw);

        // 1. Sertifikat Elektronik -> APHT for all plafonds
        if (str_contains($proofUpper, 'ELEKTRONIK') || str_contains($proofUpper, 'E-SERTIFIKAT') || str_contains($proofUpper, 'EL')) {
            return [
                'required_binding' => 'APHT',
                'binding_weight_tier' => 'high',
                'proof_type' => $proofRaw ?: 'Sertifikat Elektronik',
                'plafond' => $plafond,
                'requires_skmht_conversion_tracker' => false,
                'creates_security_right' => true,
                'summary' => 'APHT (Wajib untuk Sertifikat Elektronik pada seluruh plafon)',
            ];
        }

        // 2. BPKB / Vehicle
        if ($type === 'vehicle' || str_contains($type, 'bpkb') || str_contains($proofUpper, 'BPKB')) {
            if ($plafond >= 15000000) {
                return [
                    'required_binding' => 'Fidusia',
                    'binding_weight_tier' => 'medium',
                    'proof_type' => 'BPKB',
                    'plafond' => $plafond,
                    'requires_skmht_conversion_tracker' => false,
                    'creates_security_right' => true,
                    'summary' => 'Fidusia (BPKB dengan Plafon ≥ Rp 15 Juta)',
                ];
            }

            return [
                'required_binding' => 'Waarmerking',
                'binding_weight_tier' => 'low',
                'proof_type' => 'BPKB',
                'plafond' => $plafond,
                'requires_skmht_conversion_tracker' => false,
                'creates_security_right' => false,
                'summary' => 'Waarmerking (BPKB dengan Plafon < Rp 15 Juta — Catatan: Tidak melahirkan hak jaminan kebendaan)',
            ];
        }

        // 3. SHM or SHGB (Certificate)
        $certLabel = str_contains($proofUpper, 'SHGB') ? 'SHGB' : 'SHM';
        if ($plafond >= 50000000) {
            return [
                'required_binding' => 'APHT',
                'binding_weight_tier' => 'high',
                'proof_type' => $certLabel,
                'plafond' => $plafond,
                'requires_skmht_conversion_tracker' => false,
                'creates_security_right' => true,
                'summary' => "APHT ({$certLabel} dengan Plafon ≥ Rp 50 Juta)",
            ];
        }

        if ($plafond >= 25000000) {
            return [
                'required_binding' => 'SKMHT',
                'binding_weight_tier' => 'medium',
                'proof_type' => $certLabel,
                'plafond' => $plafond,
                'requires_skmht_conversion_tracker' => true,
                'creates_security_right' => true,
                'summary' => "SKMHT ({$certLabel} Plafon Rp 25 Juta s/d < Rp 50 Juta — Wajib pantau masa berlaku konversi ke APHT)",
            ];
        }

        return [
            'required_binding' => 'Waarmerking',
            'binding_weight_tier' => 'low',
            'proof_type' => $certLabel,
            'plafond' => $plafond,
            'requires_skmht_conversion_tracker' => false,
            'creates_security_right' => false,
            'summary' => "Waarmerking ({$certLabel} dengan Plafon < Rp 25 Juta — Catatan: Tidak melahirkan hak tanggungan)",
        ];
    }

    protected function resolvePurpose(EvaluationV2 $evaluation): string
    {
        $scheme = strtolower(trim((string) ($evaluation->loan_scheme ?? '')));
        $purpose = strtolower(trim((string) ($evaluation->loan_purpose ?? '')));

        if (str_contains($scheme, 'konsumsi') || str_contains($purpose, 'konsumsi')) {
            return 'konsumsi';
        }

        if (str_contains($scheme, 'investasi') || str_contains($purpose, 'investasi')) {
            return 'investasi';
        }

        return 'modal_usaha';
    }

    protected function resolveCollateralType(EvaluationV2 $evaluation): string
    {
        if ($evaluation->collaterals->isEmpty()) {
            return 'sertifikat';
        }

        $primary = $evaluation->collaterals->sortByDesc(function ($c) {
            return (float) ($c->pivot->bank_value ?? $c->bank_value ?? 0);
        })->first();

        $type = strtolower(trim((string) ($primary->type ?? '')));
        $proof = strtoupper(trim((string) ($primary->proof_type ?? '')));

        if ($type === 'vehicle' || str_contains($type, 'bpkb') || $proof === 'BPKB') {
            return 'bpkb';
        }

        return 'sertifikat';
    }
}
