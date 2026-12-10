<?php

namespace App\Services\Evaluations;

use App\Models\EvaluationV2;
use Carbon\Carbon;

class PrudentialRuleService
{
    /**
     * Collectibility hierarchy and labels
     */
    public const COLLECTIBILITY_MAP = [
        1 => 'Lancar',
        2 => 'DPK',
        3 => 'Kurang Lancar',
        4 => 'Diragukan',
        5 => 'Macet',
    ];

    /**
     * Evaluate all BPR prudential and regulatory rules for an evaluation.
     *
     * @param EvaluationV2 $evaluation
     * @return array
     */
    public function evaluateRules(EvaluationV2 $evaluation): array
    {
        $slikRule = $this->checkSlikRule($evaluation);
        $dsrRule = $this->checkDsrRule($evaluation);
        $coverageRule = $this->checkCoverageRule($evaluation);
        $ageRule = $this->checkAgeRule($evaluation);
        $capitalRule = $this->checkCapitalRule($evaluation);
        $scoringRule = $this->checkScoringRule($evaluation);

        $rules = [
            'slik' => $slikRule,
            'dsr' => $dsrRule,
            'coverage' => $coverageRule,
            'age' => $ageRule,
            'capital' => $capitalRule,
            'scoring' => $scoringRule,
        ];

        $hasKnockout = collect($rules)->contains(fn($r) => $r['status'] === 'knockout');
        $hasWarning = collect($rules)->contains(fn($r) => $r['status'] === 'warning');

        return [
            'rules' => $rules,
            'has_knockout' => $hasKnockout,
            'has_warning' => $hasWarning,
            'overall_status' => $hasKnockout ? 'knockout' : ($hasWarning ? 'warning' : 'pass'),
            'summary_badge' => match (true) {
                $hasKnockout => '⛔ Terdapat Pelanggaran Batas Kepatuhan (Knock-Out)',
                $hasWarning => '⚠️ Memerlukan Perhatian & Mitigasi Risiko Khusus',
                default => '✅ Memenuhi Seluruh Ketentuan Kehati-hatian BPR (Pass)',
            },
        ];
    }

    /**
     * 1. SLIK History Rule (NPL Knock-Out Check)
     */
    public function checkSlikRule(EvaluationV2 $evaluation): array
    {
        $worstRank = 1;
        $worstLabel = 'Lancar';

        $hierarchy = [
            'macet' => 5,
            'diragukan' => 4,
            'kurang lancar' => 3,
            'kurang' => 3,
            'dpk' => 2,
            'perhatian khusus' => 2,
            'dalam perhatian' => 2,
            'lancar' => 1,
        ];

        $loans = $evaluation->loans ?? [];
        foreach ($loans as $loan) {
            $colStr = strtolower(trim((string) $loan->collectibility));
            $rank = 1;
            foreach ($hierarchy as $needle => $r) {
                if (str_contains($colStr, $needle)) {
                    $rank = max($rank, $r);
                    break;
                }
            }
            if ($rank > $worstRank) {
                $worstRank = $rank;
                $worstLabel = self::COLLECTIBILITY_MAP[$rank] ?? $loan->collectibility;
            }
        }

        if ($worstRank === 1 && isset($evaluation->stage_summaries['slik']['worst_collectibility'])) {
            $summaryCol = strtolower((string) $evaluation->stage_summaries['slik']['worst_collectibility']);
            foreach ($hierarchy as $needle => $r) {
                if (str_contains($summaryCol, $needle) && $r > $worstRank) {
                    $worstRank = $r;
                    $worstLabel = self::COLLECTIBILITY_MAP[$r] ?? $evaluation->stage_summaries['slik']['worst_collectibility'];
                    break;
                }
            }
        }

        if ($worstRank >= 4) {
            return [
                'name' => 'Riwayat SLIK (Kolektibilitas / NPL)',
                'category' => 'Character / Credit Bureau',
                'status' => 'knockout',
                'value' => "Kol {$worstRank} ({$worstLabel})",
                'message' => "Debitur tercatat NPL ({$worstLabel}) pada SLIK OJK. Menurut Kebijakan BPR & POJK, permohonan kredit dengan Kol 4-5 tidak boleh disetujui tanpa rekomendasi eskalasi khusus Direksi.",
            ];
        }

        if ($worstRank === 3) {
            return [
                'name' => 'Riwayat SLIK (Kolektibilitas / NPL)',
                'category' => 'Character / Credit Bureau',
                'status' => 'warning',
                'value' => "Kol 3 ({$worstLabel})",
                'message' => "Debitur tercatat Kurang Lancar (Kol 3). Memerlukan analisis mitigasi risiko tambahan dan verifikasi riwayat pelunasan.",
            ];
        }

        return [
            'name' => 'Riwayat SLIK (Kolektibilitas / NPL)',
            'category' => 'Character / Credit Bureau',
            'status' => 'pass',
            'value' => "Kol {$worstRank} ({$worstLabel})",
            'message' => "Riwayat pinjaman biro kredit lancar dan memenuhi kriteria penerimaan.",
        ];
    }

    /**
     * 2. Repayment Capacity / DSR Limit Check
     */
    public function checkDsrRule(EvaluationV2 $evaluation): array
    {
        $cf = $evaluation->cashflow;
        $dsr = $cf ? (float) $cf->dsr : (float) ($evaluation->stage_summaries['cashflow']['dsr'] ?? 0);
        $netCashFlow = $cf ? (float) $cf->net_cash_flow_before : (float) ($evaluation->stage_summaries['cashflow']['net_cash_flow'] ?? 0);

        if ($netCashFlow < 0) {
            return [
                'name' => 'Kapasitas Bayar (DSR & Arus Kas Bersih)',
                'category' => 'Capacity / Cashflow',
                'status' => 'knockout',
                'value' => 'Arus Kas Defisit (Rp ' . number_format($netCashFlow, 0, ',', '.') . ')',
                'message' => 'Arus kas bulanan debitur bernilai negatif (defisit). Debitur tidak memiliki kemampuan bayar untuk mengangsur pinjaman.',
            ];
        }

        if ($dsr > 80.0) {
            return [
                'name' => 'Kapasitas Bayar (DSR & Arus Kas Bersih)',
                'category' => 'Capacity / Cashflow',
                'status' => 'knockout',
                'value' => 'DSR ' . number_format($dsr, 1) . '%',
                'message' => 'DSR sebesar ' . number_format($dsr, 1) . '% melampaui batas maksimal BPR (80%). Beban angsuran terlalu tinggi dibanding pendapatan.',
            ];
        }

        if ($dsr > 70.0) {
            return [
                'name' => 'Kapasitas Bayar (DSR & Arus Kas Bersih)',
                'category' => 'Capacity / Cashflow',
                'status' => 'warning',
                'value' => 'DSR ' . number_format($dsr, 1) . '%',
                'message' => 'DSR berada di zona waspada (70% - 80%). Mendekati batas maksimum kapasitas angsuran debitur.',
            ];
        }

        return [
            'name' => 'Kapasitas Bayar (DSR & Arus Kas Bersih)',
            'category' => 'Capacity / Cashflow',
            'status' => 'pass',
            'value' => 'DSR ' . number_format($dsr, 1) . '%',
            'message' => 'DSR debitur sehat dan berada dalam batas aman (< 70%).',
        ];
    }

    /**
     * 3. Collateral Coverage Ratio Check
     */
    public function checkCoverageRule(EvaluationV2 $evaluation): array
    {
        $loanAmount = (float) $evaluation->loan_amount;
        $totalBankValue = (float) $evaluation->collaterals->sum(fn($c) => $c->pivot->bank_value ?? $c->bank_value ?? 0);
        
        $coverage = $loanAmount > 0 ? ($totalBankValue / $loanAmount) * 100 : (float) ($evaluation->stage_summaries['agunan']['coverage_ratio'] ?? 0);

        if ($coverage < 100.0) {
            return [
                'name' => 'Coverage Agunan (Nilai Bank / Plafon)',
                'category' => 'Collateral',
                'status' => 'knockout',
                'value' => number_format($coverage, 1) . '%',
                'message' => 'Coverage agunan sebesar ' . number_format($coverage, 1) . '% di bawah 100% plafon kredit. Nilai likuidasi agunan tidak menutup jumlah pinjaman.',
            ];
        }

        if ($coverage < 110.0) {
            return [
                'name' => 'Coverage Agunan (Nilai Bank / Plafon)',
                'category' => 'Collateral',
                'status' => 'warning',
                'value' => number_format($coverage, 1) . '%',
                'message' => 'Coverage agunan ' . number_format($coverage, 1) . '% berada di bawah batas ideal (110% - 120%). Disarankan menambah agunan tambahan.',
            ];
        }

        return [
            'name' => 'Coverage Agunan (Nilai Bank / Plafon)',
            'category' => 'Collateral',
            'status' => 'pass',
            'value' => number_format($coverage, 1) . '%',
            'message' => 'Coverage agunan memenuhi ketentuan minimum dan memberikan mitigasi risiko yang memadai.',
        ];
    }

    /**
     * 4. Age at Maturity (Usia Debitur saat Jatuh Tempo)
     */
    public function checkAgeRule(EvaluationV2 $evaluation): array
    {
        $dob = $evaluation->customer?->dob;
        if (!$dob) {
            return [
                'name' => 'Batas Usia Saat Jatuh Tempo Kredit',
                'category' => 'Capacity / Demographics',
                'status' => 'pass',
                'value' => 'Data tgl lahir belum terisi',
                'message' => 'Tanggal lahir debitur belum terdata secara lengkap.',
            ];
        }

        $tenor = (int) ($evaluation->loan_term_months ?? 12);
        $maturityDate = now()->addMonths($tenor);
        $dobCarbon = Carbon::parse($dob);
        $ageAtMaturity = $dobCarbon->diffInYears($maturityDate);

        $diff = $dobCarbon->diff($maturityDate);
        $ageFormattedParts = [];
        if ($diff->y > 0) {
            $ageFormattedParts[] = $diff->y . ' tahun';
        }
        if ($diff->m > 0) {
            $ageFormattedParts[] = $diff->m . ' bulan';
        }
        $ageFormatted = !empty($ageFormattedParts) ? implode(' ', $ageFormattedParts) : '0 bulan';

        $isKaryawan = $evaluation->isKaryawan();
        $hasActiveGuarantor = app(\App\Services\Scoring\AutoAnswerResolver::class)->hasActiveHeirOrSpouseGuarantor($evaluation);

        if ($isKaryawan && $ageAtMaturity > 60) {
            if ($hasActiveGuarantor) {
                return [
                    'name' => 'Batas Usia Saat Jatuh Tempo Kredit',
                    'category' => 'Capacity / Demographics',
                    'status' => 'pass',
                    'value' => "{$ageFormatted} (Dimitigasi Penjamin)",
                    'message' => "Usia debitur saat kredit jatuh tempo ({$ageFormatted}) melampaui 60 tahun, namun telah dimitigasi dengan penjamin aktif (pasangan/ahli waris).",
                ];
            }
            return [
                'name' => 'Batas Usia Saat Jatuh Tempo Kredit',
                'category' => 'Capacity / Demographics',
                'status' => 'warning',
                'value' => $ageFormatted,
                'message' => "Usia debitur saat kredit jatuh tempo ({$ageFormatted}) melampaui usia pensiun normal karyawan (60 tahun). Diperlukan konfirmasi kepastian sumber penghasilan saat masa pensiun.",
            ];
        }

        if (!$isKaryawan && $ageAtMaturity > 65) {
            if ($hasActiveGuarantor) {
                return [
                    'name' => 'Batas Usia Saat Jatuh Tempo Kredit',
                    'category' => 'Capacity / Demographics',
                    'status' => 'pass',
                    'value' => "{$ageFormatted} (Dimitigasi Penjamin)",
                    'message' => "Usia debitur saat kredit jatuh tempo ({$ageFormatted}) melampaui 65 tahun, namun telah dimitigasi dengan penjamin aktif (pasangan/ahli waris).",
                ];
            }
            return [
                'name' => 'Batas Usia Saat Jatuh Tempo Kredit',
                'category' => 'Capacity / Demographics',
                'status' => 'warning',
                'value' => $ageFormatted,
                'message' => "Usia debitur saat kredit jatuh tempo ({$ageFormatted}) melampaui 65 tahun. Disarankan menyertakan ahli waris sebagai penjamin aktif.",
            ];
        }

        return [
            'name' => 'Batas Usia Saat Jatuh Tempo Kredit',
            'category' => 'Capacity / Demographics',
            'status' => 'pass',
            'value' => $ageFormatted,
            'message' => "Usia debitur saat kredit lunas ({$ageFormatted}) masih dalam rentang usia produktif.",
        ];
    }

    /**
     * 5. Permodalan (Solvabilitas DAR/DER untuk Wirausaha)
     */
    public function checkCapitalRule(EvaluationV2 $evaluation): array
    {
        if (!$evaluation->isWirausaha()) {
            return [
                'name' => 'Solvabilitas Permodalan (DAR & DER)',
                'category' => 'Capital',
                'status' => 'pass',
                'value' => 'Bukan Wirausaha (Karyawan)',
                'message' => 'Debitur berstatus karyawan/non-wirausaha, analisis rasio neraca usaha dikecualikan.',
            ];
        }

        $bs = $evaluation->balanceSheet;
        if (!$bs) {
            return [
                'name' => 'Solvabilitas Permodalan (DAR & DER)',
                'category' => 'Capital',
                'status' => 'pass',
                'value' => 'Belum Dianalisis',
                'message' => 'Neraca usaha debitur belum selesai diinput.',
            ];
        }

        $dar = (float) $bs->dar;
        $der = (float) $bs->der;

        if ($dar > 50.0 || $der > 250.0) {
            return [
                'name' => 'Solvabilitas Permodalan (DAR & DER)',
                'category' => 'Capital',
                'status' => 'warning',
                'value' => 'DAR ' . number_format($dar, 1) . '%, DER ' . number_format($der, 1) . '%',
                'message' => "Tingkat hutang usaha debitur tinggi (DAR > 50% atau DER > 250%). Usaha didanai mayoritas dari hutang eksternal.",
            ];
        }

        return [
            'name' => 'Solvabilitas Permodalan (DAR & DER)',
            'category' => 'Capital',
            'status' => 'pass',
            'value' => 'DAR ' . number_format($dar, 1) . '%, DER ' . number_format($der, 1) . '%',
            'message' => 'Struktur permodalan usaha sehat dan rasio hutang seimbang.',
        ];
    }

    /**
     * 6. Credit Scoring 5C Minimum Threshold Check
     */
    public function checkScoringRule(EvaluationV2 $evaluation): array
    {
        $finalScore = (float) ($evaluation->final_score ?? 0);
        $formattedScore = number_format($finalScore, 2);

        if ($finalScore <= 0) {
            return [
                'name' => 'Hasil Credit Scoring (5C)',
                'category' => 'Composite Scoring',
                'status' => 'pass',
                'value' => 'Belum Dinilai',
                'message' => 'Penilaian credit scoring 5C belum disimpan.',
            ];
        }

        $baseLabel = $evaluation->stage_summaries['scoring']['base_label'] ?? match (true) {
            $finalScore >= 4.61 => 'Sangat Layak',
            $finalScore >= 3.60 => 'Layak',
            $finalScore >= 2.81 => 'Cukup Layak',
            $finalScore >= 1.81 => 'Kurang Layak',
            default => 'Tidak Layak',
        };

        $label = $evaluation->stage_summaries['scoring']['label'] ?? $baseLabel;
        $hasScenarioKnockout = (bool) ($evaluation->stage_summaries['scoring']['has_knockout'] ?? !empty($evaluation->scoring_knockouts));
        $knockoutNames = collect($evaluation->scoring_knockouts ?? [])->pluck('name')->filter()->implode(', ');

        if ($finalScore < 2.81) {
            return [
                'name' => 'Hasil Credit Scoring (5C)',
                'category' => 'Composite Scoring',
                'status' => 'knockout',
                'value' => "{$formattedScore} ({$baseLabel})",
                'message' => "Total skor 5C ({$formattedScore}/5.00) berkategori '{$baseLabel}'. Tidak memenuhi kriteria minimal kelayakan kredit BPR (>= 2.81).",
            ];
        }

        if ($hasScenarioKnockout || ($label === 'Tidak Layak' && $baseLabel !== 'Tidak Layak')) {
            $koReasonText = $knockoutNames !== '' ? " ({$knockoutNames})" : '';
            return [
                'name' => 'Hasil Credit Scoring (5C)',
                'category' => 'Composite Scoring',
                'status' => 'warning',
                'value' => "{$formattedScore} (Layak dengan Perhatian!)",
                'message' => "Skor murni 5C ({$formattedScore}/5.00) memenuhi batas '{$baseLabel}', namun status akhir menjadi 'Tidak Layak' karena terkena aturan Knock-Out skenario{$koReasonText}.",
            ];
        }

        if ($finalScore < 3.60) {
            return [
                'name' => 'Hasil Credit Scoring (5C)',
                'category' => 'Composite Scoring',
                'status' => 'warning',
                'value' => "{$formattedScore} ({$baseLabel})",
                'message' => "Total skor 5C ({$formattedScore}/5.00) berkategori '{$baseLabel}'. Diperlukan syarat pencairan yang ketat.",
            ];
        }

        return [
            'name' => 'Hasil Credit Scoring (5C)',
            'category' => 'Composite Scoring',
            'status' => 'pass',
            'value' => "{$formattedScore} ({$baseLabel})",
            'message' => "Total skor 5C ({$formattedScore}/5.00) memenuhi batas kelayakan kredit BPR ({$baseLabel}).",
        ];
    }
}
