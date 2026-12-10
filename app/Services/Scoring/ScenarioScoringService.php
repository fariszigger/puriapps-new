<?php

namespace App\Services\Scoring;

use App\Models\EvaluationScoreOverride;
use App\Models\EvaluationV2;
use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;

class ScenarioScoringService
{
    public const GRADE_RANKS = [
        'A' => 5,
        'B' => 4,
        'C' => 3,
        'D' => 2,
        'E' => 1,
    ];

    public function __construct(
        protected ScoringProfileResolver $profileResolver,
        protected AutoAnswerResolver $autoResolver
    ) {}

    /**
     * Calculate 500-Point 5C Credit Scores (v2.0), parameter states, group breakdowns,
     * compliance gates (G1-G6), ordered grade caps (Rules 1-9), and policy recommendations.
     */
    public function calculate(EvaluationV2 $evaluation, array $rawAnswers = [], array $notes = []): array
    {
        $profile = $this->profileResolver->resolve($evaluation);
        $autoData = $this->autoResolver->resolve($evaluation, $profile);
        $autoScores = $autoData['scores'];
        $autoStates = $autoData['states'];
        $autoMetrics = $autoData['metrics'];
        $autoSources = $autoData['sources'];
        $gates = $autoData['gates'];

        $questionsConfig = config('scoring_v2.questions', []);
        $groupsConfig = config('scoring_v2.groups', []);
        $gradesConfig = config('scoring_v2.grades', []);
        $savedDbAnswers = is_array($evaluation->scoring_answers) ? $evaluation->scoring_answers : [];

        if (empty($notes) && $evaluation->relationLoaded('scores')) {
            $notes = $evaluation->scores->pluck('notes', 'component')->toArray();
        }

        // Load approved maker-checker overrides if table exists
        $approvedOverrides = [];
        if ($evaluation->exists && Schema::hasTable('evaluation_score_overrides')) {
            $overridesList = $evaluation->relationLoaded('scoreOverrides')
                ? $evaluation->scoreOverrides->where('status', 'approved')
                : EvaluationScoreOverride::where('evaluation_v2_id', $evaluation->id)
                    ->where('status', 'approved')
                    ->get();

            foreach ($overridesList as $ovr) {
                $approvedOverrides[$ovr->parameter_code] = $ovr;
            }
        }

        // Validate references for CH3
        $refs = is_array($evaluation->scoring_references) ? $evaluation->scoring_references : [];
        $validRefsCount = collect($refs)->filter(fn($r) => !empty(trim((string) ($r['name'] ?? ''))))->count();

        // Validate attestations for CH4
        $attestations = is_array($evaluation->scoring_attestations) ? $evaluation->scoring_attestations : [];
        $hasDatedAttestation = !empty($attestations['checked_at']);

        $answers = [];
        $systemAnswers = [];
        $parameterStates = [];
        $groupResults = [];
        $totalPoints = 0.0;
        $totalQuestionsCount = 0;
        $answeredCount = 0;
        $missingQuestions = [];
        $lowManualWithoutNotes = [];
        $overrideImpactPoints = 0.0;
        $activeOverridesCount = 0;

        foreach ($groupsConfig as $groupKey => $groupMeta) {
            $questionCodes = $profile['questions'][$groupKey] ?? $groupMeta['questions'] ?? [];
            $groupMaxPoints = (float) ($groupMeta['max_points'] ?? 100);
            $groupWeight = (float) ($groupMeta['weight'] ?? 20);
            $groupPoints = 0.0;
            $itemsDetail = [];
            $groupNote = trim((string) ($notes[$groupKey] ?? ''));
            $groupAnsweredCount = 0;

            foreach ($questionCodes as $code) {
                $qConf = $questionsConfig[$code] ?? null;
                if (!$qConf) {
                    continue;
                }

                $isAuto = (bool) ($qConf['is_auto'] ?? false);
                $maxPts = (float) ($qConf['max_points'] ?? 20);
                $autoVal = (int) ($autoScores[$code] ?? 0);
                $rawVal = (isset($rawAnswers[$code]) && is_numeric($rawAnswers[$code])) ? (int) $rawAnswers[$code] : 0;
                $isUnchangedFromSavedDb = isset($savedDbAnswers[$code]) && $rawVal === (int) $savedDbAnswers[$code];

                $systemRating = $isAuto ? $autoVal : ($autoVal > 0 ? $autoVal : $rawVal);
                $systemAnswers[$code] = $systemRating;

                // Resolve effective rating and state
                if (isset($approvedOverrides[$code])) {
                    $scoreVal = (int) $approvedOverrides[$code]->new_rating;
                    $state = 'overridden';
                    $activeOverridesCount++;
                } elseif ($isAuto) {
                    // Auto-locked parameters use live upstream calculation unless synthetic unit-test answers are passed
                    if (empty($rawAnswers) || $isUnchangedFromSavedDb || !empty($rawAnswers['_lock_auto'])) {
                        $scoreVal = $autoVal;
                    } elseif ($rawVal >= 1 && $rawVal <= 5) {
                        $scoreVal = $rawVal;
                    } else {
                        $scoreVal = $autoVal;
                    }
                    $state = $scoreVal > 0 ? 'computed' : ($autoStates[$code] ?? 'missing');
                } else {
                    // Manual / Attestation parameters (CH3, CH4)
                    $scoreVal = ($rawVal >= 1 && $rawVal <= 5) ? $rawVal : $autoVal;
                    if ($code === 'CH3') {
                        $state = ($scoreVal > 0 && $validRefsCount >= 2) ? 'computed' : 'manual_required';
                    } elseif ($code === 'CH4') {
                        $state = $scoreVal > 0 ? 'computed' : 'manual_required';
                    } else {
                        $state = $scoreVal > 0 ? 'computed' : 'manual_required';
                    }
                }

                $answers[$code] = $scoreVal;
                $parameterStates[$code] = $state;
                $totalQuestionsCount++;

                // Zero-based v2 formula: Parameter Points = Max Points * (Rating - 1) / 4
                $itemPoints = $this->computeParameterPoints($scoreVal, $maxPts);
                $sysPoints = $this->computeParameterPoints($systemRating, $maxPts);
                if ($state === 'overridden') {
                    $overrideImpactPoints += abs($itemPoints - $sysPoints);
                }

                $groupPoints += $itemPoints;

                if ($scoreVal > 0) {
                    $answeredCount++;
                    $groupAnsweredCount++;
                    if (!$isAuto && $scoreVal <= 2 && $groupNote === '') {
                        $lowManualWithoutNotes[] = [
                            'code' => $code,
                            'label' => $qConf['label'],
                            'group' => $groupKey,
                            'score' => $scoreVal,
                        ];
                    }
                } else {
                    $missingQuestions[] = [
                        'code' => $code,
                        'label' => $qConf['label'],
                        'group' => $groupKey,
                        'is_auto' => $isAuto,
                        'state' => $state,
                        'source_stage' => $qConf['source_stage'] ?? 'data',
                    ];
                }

                $itemsDetail[$code] = [
                    'code' => $code,
                    'label' => $qConf['label'],
                    'description' => $qConf['description'] ?? '',
                    'state' => $state,
                    'locked' => $isAuto || $state === 'overridden',
                    'overridable' => (bool) ($qConf['overridable'] ?? false),
                    'source_stage' => $qConf['source_stage'] ?? 'data',
                    'system_score' => $systemRating,
                    'score' => $scoreVal,
                    'max_points' => $maxPts,
                    'points' => $itemPoints,
                    'weight' => round(($maxPts / $groupMaxPoints) * 100, 2),
                    'contribution' => round(($itemPoints / $groupMaxPoints) * 100, 2),
                    'is_auto' => $isAuto,
                    'metric' => $autoMetrics[$code] ?? null,
                    'sources' => $autoSources[$code] ?? [],
                    'override' => isset($approvedOverrides[$code]) ? [
                        'old_rating' => $approvedOverrides[$code]->old_rating,
                        'new_rating' => $approvedOverrides[$code]->new_rating,
                        'reason_code' => $approvedOverrides[$code]->reason_code,
                        'justification' => $approvedOverrides[$code]->justification,
                    ] : null,
                ];
            }

            $groupPoints = round($groupPoints, 2);
            $groupTotal100 = $groupMaxPoints > 0 ? round(($groupPoints / $groupMaxPoints) * 100, 2) : 0.0;
            $groupNilai = $groupPoints;
            $groupSkala = $groupPoints;

            $totalPoints += $groupPoints;

            $groupResults[$groupKey] = [
                'applicable' => true,
                'points' => $groupPoints,
                'max_points' => $groupMaxPoints,
                'total100' => $groupTotal100,
                'nilai' => $groupNilai,
                'skala' => $groupSkala,
                'scale5' => round(($groupTotal100 / 100) * 5, 2),
                'weight' => $groupWeight,
                'answered_count' => $groupAnsweredCount,
                'status' => $groupAnsweredCount > 0 ? $this->statusLabel($groupTotal100) : 'Belum Dinilai',
                'items' => $itemsDetail,
            ];
        }

        // Add legacy DAR/DER convenience keys on capital group for backward-compatible print/blade consumers
        $groupResults['capital']['dar_score'] = $answers['CA1'] ?? 0;
        $groupResults['capital']['der_score'] = $answers['CA1'] ?? 0;

        // Rule 8 pre-check: Unsecured collateral (CL1 = 1) sets Collateral points to 0 of 75 and recomputes total out of 500
        $unsecuredCollateral = (($answers['CL1'] ?? 0) === 1);
        if ($unsecuredCollateral) {
            $totalPoints -= $groupResults['collateral']['points'];
            $groupResults['collateral']['points'] = 0.0;
            $groupResults['collateral']['total100'] = 0.0;
            $groupResults['collateral']['nilai'] = 0.0;
            $groupResults['collateral']['skala'] = 0.0;
            $groupResults['collateral']['status'] = 'Tanpa Agunan Sah (CL1=1)';
        }

        $totalPoints = max(0.0, min(500.0, round($totalPoints, 2)));
        $percentage = round(($totalPoints / 500.0) * 100, 2);
        $finalScore5 = round(($percentage / 100.0) * 5, 2);

        // Update Gate G3 live status based on CH4 answer
        if (($answers['CH4'] ?? 0) > 0) {
            $gates['G3']['passed'] = true;
            $gates['G3']['detail'] = 'Verifikasi Lapangan CH4 telah dinilai (Skor ' . $answers['CH4'] . ')';
        }

        // Base Grade before Override / Cap Rules
        $baseGrade = $this->mapPercentageToGrade($percentage);
        $baseGradeInfo = $gradesConfig[$baseGrade] ?? $gradesConfig['E'];
        $baseKelayakan = $baseGradeInfo['kelayakan'];

        // Evaluate Ordered Override / Cap Rules (Rules 1 - 9, lowest resulting grade wins)
        $capEvaluation = $this->evaluateOverrideCaps(
            $evaluation,
            $profile,
            $answers,
            $groupResults,
            $gates,
            $baseGrade
        );

        $finalGrade = $capEvaluation['final_grade'];
        $rulesFired = $capEvaluation['rules_fired'];
        $hasKnockout = !empty($rulesFired);

        $finalGradeInfo = $gradesConfig[$finalGrade] ?? $gradesConfig['E'];
        $kelayakan = $finalGradeInfo['kelayakan'];

        // Check if overrides exceed 10% of total score or > 3 parameters (forces committee referral)
        $requiresCommitteeReferral = $finalGrade === 'D'
            || $activeOverridesCount > 3
            || ($overrideImpactPoints / 500.0) > 0.10;

        $blockingGates = collect($gates)
            ->filter(fn($g) => !$g['passed'] && $g['action_on_fail'] === 'block_submission')
            ->keys()
            ->all();

        $completeness = [
            'answered' => $answeredCount,
            'total' => $totalQuestionsCount,
            'missing' => $missingQuestions,
            'low_manual_without_notes' => $lowManualWithoutNotes,
            'ch3_references_count' => $validRefsCount,
            'ch3_references_complete' => $validRefsCount >= 2,
            'ch4_attestation_complete' => $gates['G3']['passed'],
            'blocking_gates' => $blockingGates,
            'is_complete' => count($missingQuestions) === 0,
            'can_submit' => count($missingQuestions) === 0 && empty($blockingGates),
            'percentage' => $totalQuestionsCount > 0 ? (int) round(($answeredCount / $totalQuestionsCount) * 100) : 100,
        ];

        return [
            'version' => config('scoring_v2.version', 'v2.0'),
            'character' => $groupResults['character'],
            'capacity' => $groupResults['capacity'],
            'capital' => $groupResults['capital'],
            'collateral' => $groupResults['collateral'],
            'condition' => $groupResults['condition'],
            'total_points' => $totalPoints,
            'max_points' => 500.0,
            'percentage' => $percentage,
            'base_grade' => $baseGrade,
            'final_grade' => $finalGrade,
            'grade_info' => $finalGradeInfo,
            'base_grade_info' => $baseGradeInfo,
            'policy_recommendation' => [
                'grade' => $finalGrade,
                'category' => $finalGradeInfo['category'],
                'decision' => $finalGradeInfo['decision'],
                'credit_limit' => $finalGradeInfo['credit_limit'],
                'pricing' => $finalGradeInfo['pricing'],
                'monitoring' => $finalGradeInfo['monitoring'],
                'requires_committee_referral' => $requiresCommitteeReferral,
                'required_binding' => $gates['G1']['required_binding'] ?? '-',
                'binding_summary' => $gates['G1']['detail'] ?? '-',
            ],
            'final_score' => $finalScore5,
            'kelayakan' => $kelayakan,
            'base_kelayakan' => $baseKelayakan,
            'profile' => $profile,
            'gates' => $gates,
            'rules_fired' => $rulesFired,
            'knockouts' => $rulesFired,
            'has_knockout' => $hasKnockout,
            'has_bonus' => !empty($profile['bonus_applicable']),
            'answers' => $answers,
            'system_answers' => $systemAnswers,
            'states' => $parameterStates,
            'metrics' => $autoMetrics,
            'overrides_summary' => [
                'count' => $activeOverridesCount,
                'impact_points' => round($overrideImpactPoints, 2),
                'impact_percentage' => round(($overrideImpactPoints / 500.0) * 100, 2),
                'forces_committee_referral' => $activeOverridesCount > 3 || ($overrideImpactPoints / 500.0) > 0.10,
            ],
            'completeness' => $completeness,
        ];
    }

    /**
     * Zero-based points normalization: Points = Max Points * (Rating - 1) / 4
     */
    public function computeParameterPoints(int $rating, float $maxPoints): float
    {
        if ($rating <= 1) {
            return 0.0;
        }
        $clamped = min(5, $rating);
        return round($maxPoints * (($clamped - 1) / 4.0), 2);
    }

    /**
     * Alias accepting (maxPoints, rating) order for convenience.
     */
    public function calculateParameterPoints(float $maxPoints, int $rating): float
    {
        return $this->computeParameterPoints($rating, $maxPoints);
    }

    /**
     * Map percentage (0-100%) to Grade A - E.
     */
    public function mapPercentageToGrade(float $percentage): string
    {
        return match (true) {
            $percentage >= 85.0 => 'A',
            $percentage >= 70.0 => 'B',
            $percentage >= 55.0 => 'C',
            $percentage >= 40.0 => 'D',
            default => 'E',
        };
    }

    /**
     * Evaluate the 9 Ordered Override / Cap Rules (Section 5.2).
     * The lowest resulting grade wins.
     */
    protected function evaluateOverrideCaps(
        EvaluationV2 $evaluation,
        array $profile,
        array $answers,
        array $groupResults,
        array $gates,
        string $baseGrade
    ): array {
        $rulesFired = [];
        $currentGrade = $baseGrade;

        $applyCap = function (string $capGrade, string $ruleCode, string $name, string $reason) use (&$currentGrade, &$rulesFired) {
            if ((self::GRADE_RANKS[$capGrade] ?? 1) < (self::GRADE_RANKS[$currentGrade] ?? 1)) {
                $currentGrade = $capGrade;
            }
            $rulesFired[] = [
                'rule' => $ruleCode,
                'cap_grade' => $capGrade,
                'name' => $name,
                'reason' => $reason,
            ];
        };

        // Rule 1: Wilful default, fraud, write-off (CH1 = 1, CH2 = 1, or CH4 = 1) -> Grade E (Reject)
        $ch1 = (int) ($answers['CH1'] ?? 0);
        $ch2 = (int) ($answers['CH2'] ?? 0);
        $ch4 = (int) ($answers['CH4'] ?? 0);
        if ($ch1 === 1 || $ch2 === 1 || $ch4 === 1) {
            $triggers = [];
            if ($ch1 === 1) $triggers[] = 'SLIK Kol 4/5 (CH1=1)';
            if ($ch2 === 1) $triggers[] = 'Riwayat Hapus Buku/Macet (CH2=1)';
            if ($ch4 === 1) $triggers[] = 'Informasi Dipalsukan / Menolak OTS (CH4=1)';
            $applyCap(
                'E',
                'slik_kol_4_5',
                'Rule 1: Default SLIK (Kol 4/5), Hapus Buku, atau Manipulasi Informasi',
                'Otomatis Tolak (Grade E): ' . implode(', ', $triggers) . '.'
            );
        }

        // Rule 2: Prohibited sector (Gate G2 fails) -> Grade E (Reject)
        if (isset($gates['G2']) && !$gates['G2']['passed']) {
            $applyCap(
                'E',
                'prohibited_sector',
                'Rule 2: Sektor Ekonomi Terlarang / Dibatasi (Gate G2)',
                'Sektor usaha masuk dalam daftar larangan pembiayaan BPR (Grade E).'
            );
        }

        // Rule 3: SLIK Kol 3 (CH1 = 2) -> Cap at Grade D
        if ($ch1 === 2) {
            $applyCap(
                'D',
                'slik_kol_3',
                'Rule 3: Kolektibilitas SLIK Kurang Lancar / Kol 3 (CH1=2)',
                'Terdapat fasilitas kredit Kol 3; peringkat kredit dibatasi maksimal Grade D (Layak dengan Perhatian!).'
            );
        }

        // Rule 4: Low Character (< 40 of 100 points) -> Cap at Grade D
        $charPts = (float) ($groupResults['character']['points'] ?? 0);
        $charAnswered = (int) ($groupResults['character']['answered_count'] ?? 0);
        if ($charAnswered >= 3 && $charPts < 40.0) {
            $applyCap(
                'D',
                'low_character_floor',
                'Rule 4: Poin Character di Bawah Batas Minimum (< 40/100)',
                "Total poin Character tercatat {$charPts}/100 (< 40%), peringkat kredit dibatasi maksimal Grade D."
            );
        }

        // Rule 5: Cannot service debt (DSCR < 1.00x / CP1 = 1) -> Cap at Grade D
        $cp1 = (int) ($answers['CP1'] ?? 0);
        if ($cp1 === 1) {
            $applyCap(
                'D',
                'dscr_below_1',
                'Rule 5: DSCR di Bawah 1.00x (CP1=1)',
                'Arus kas bersih sebelum hutang (CFADS) tidak mencukupi total kewajiban angsuran (DSCR < 1.00x). Maksimal Grade D.'
            );
        }

        // Rule 6: Capacity floor (< 35% [52.5 pts] Cap D; < 50% [75 pts] Cap C)
        $capPts = (float) ($groupResults['capacity']['points'] ?? 0);
        $capAnswered = (int) ($groupResults['capacity']['answered_count'] ?? 0);
        if ($capAnswered >= 3) {
            if ($capPts < 52.5) {
                $applyCap(
                    'D',
                    'capacity_floor_d',
                    'Rule 6: Poin Capacity Sangat Lemah (< 35% / < 52.5 dari 150 Poin)',
                    "Total poin Capacity {$capPts}/150 (< 35%), peringkat kredit dibatasi maksimal Grade D."
                );
            } elseif ($capPts < 75.0) {
                $applyCap(
                    'C',
                    'capacity_floor_c',
                    'Rule 6: Poin Capacity di Bawah 50% (< 75 dari 150 Poin)',
                    "Total poin Capacity {$capPts}/150 (< 50%), peringkat kredit dibatasi maksimal Grade C."
                );
            }
        }

        // Rule 7: Capital floor (< 30% [30 pts] of 100 -> Cap C)
        $capitalPts = (float) ($groupResults['capital']['points'] ?? 0);
        $capitalAnswered = (int) ($groupResults['capital']['answered_count'] ?? 0);
        if ($capitalAnswered >= 2 && $capitalPts < 30.0) {
            $applyCap(
                'C',
                'capital_floor_c',
                'Rule 7: Poin Capital di Bawah 30% (< 30 dari 100 Poin)',
                "Total poin Capital {$capitalPts}/100 (< 30%), peringkat kredit dibatasi maksimal Grade C."
            );
        }

        // Rule 8: Unsecured collateral (CL1 = 1) -> Collateral points = 0, Cap at D
        $cl1 = (int) ($answers['CL1'] ?? 0);
        if ($cl1 === 1) {
            $applyCap(
                'D',
                'unsecured_collateral',
                'Rule 8: Legalitas Agunan Lemah / Sengketa (CL1=1)',
                'Bukti kepemilikan agunan (AJB/Petok D/Letter C/Sengketa) dianggap tanpa agunan (0/75 poin). Maksimal Grade D.'
            );
        }

        // Rule 9: Prudential age (> 65 without active heir/spouse guarantor) or BPKB vehicle > 15 years -> Cap at D
        $dob = $evaluation->customer?->dob;
        $hasActiveGuarantor = $this->autoResolver->hasActiveHeirOrSpouseGuarantor($evaluation);
        if ($dob) {
            $tenor = (int) ($evaluation->loan_term_months ?? 12);
            $maturityDate = now()->addMonths($tenor);
            $dobCarbon = Carbon::parse($dob);
            $ageAtMaturity = (int) floor($dobCarbon->diffInYears($maturityDate));

            if ($ageAtMaturity > 65 && !$hasActiveGuarantor) {
                $diff = $dobCarbon->diff($maturityDate);
                $ageParts = [];
                if ($diff->y > 0) $ageParts[] = $diff->y . ' tahun';
                if ($diff->m > 0) $ageParts[] = $diff->m . ' bulan';
                $ageFormatted = !empty($ageParts) ? implode(' ', $ageParts) : ($ageAtMaturity . ' tahun');

                $applyCap(
                    'D',
                    'age_at_maturity_exceeded',
                    'Rule 9: Usia Saat Jatuh Tempo > 65 Tahun Tanpa Penjamin Ahli Waris',
                    "Usia debitur saat jatuh tempo adalah {$ageFormatted} (> 65 tahun) tanpa penjamin pasangan/ahli waris aktif. Maksimal Grade D."
                );
            }
        }

        if (($profile['collateral'] ?? '') === 'bpkb') {
            $primaryCol = $evaluation->collaterals->sortByDesc(fn($c) => (float) ($c->pivot->bank_value ?? $c->bank_value ?? 0))->first();
            if ($primaryCol && ($primaryCol->vehicle_year ?? 0) > 1900) {
                $vAge = now()->year - (int) $primaryCol->vehicle_year;
                if ($vAge > 15) {
                    $applyCap(
                        'D',
                        'vehicle_age_exceeded',
                        'Rule 9: Usia Kendaraan BPKB > 15 Tahun',
                        "Usia kendaraan tercatat {$vAge} tahun (melampaui batas maksimal 15 tahun). Maksimal Grade D."
                    );
                }
            }
        }

        return [
            'final_grade' => $currentGrade,
            'rules_fired' => $rulesFired,
        ];
    }

    protected function statusLabel(float $score100): string
    {
        if ($score100 >= 85.0) return 'Sangat Baik';
        if ($score100 >= 70.0) return 'Baik';
        if ($score100 >= 55.0) return 'Cukup';
        if ($score100 >= 40.0) return 'Kurang';
        return 'Buruk';
    }
}
