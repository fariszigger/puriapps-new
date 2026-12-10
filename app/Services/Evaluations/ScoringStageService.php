<?php

namespace App\Services\Evaluations;

use App\Models\EvaluationScoreParameter;
use App\Models\EvaluationV2;
use App\Models\EvaluationV2Score;
use App\Services\CreditScoringService;
use App\Services\Scoring\ScenarioScoringService;
use App\Services\StageWarningService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ScoringStageService
{
    protected ScenarioScoringService $scenarioScoringService;

    public function __construct(
        protected CreditScoringService $scoringService,
        protected StageWarningService $warningService,
        ?ScenarioScoringService $scenarioScoringService = null
    ) {
        $this->scenarioScoringService = $scenarioScoringService ?? app(ScenarioScoringService::class);
    }

    public function save(EvaluationV2 $evaluation, array $validated): StageResult
    {
        return DB::transaction(function () use ($evaluation, $validated) {
            // If scenario answers are provided (V2 500-Point 5C Scoring)
            if (isset($validated['answers'])) {
                $rawAnswers = $validated['answers'];
                $notes = $validated['notes'] ?? [];

                if (array_key_exists('references', $validated)) {
                    $evaluation->scoring_references = $validated['references'];
                }
                if (array_key_exists('attestations', $validated)) {
                    $evaluation->scoring_attestations = $validated['attestations'];
                }

                $scenarioResult = $this->scenarioScoringService->calculate($evaluation, $rawAnswers, $notes);

                // Update 5C calculated scores on core model
                $evaluation->char_total_score = $scenarioResult['character']['total100'];
                $evaluation->cap_total_score = $scenarioResult['capacity']['total100'];
                $evaluation->capital_total_score = $scenarioResult['capital']['total100'] ?? 0.0;
                $evaluation->condition_total_score = $scenarioResult['condition']['total100'];
                $evaluation->col_total_score = $scenarioResult['collateral']['total100'];
                $evaluation->final_score = $scenarioResult['final_score'];

                $evaluation->scoring_profile = $scenarioResult['profile']['key'];
                $evaluation->scoring_answers = $scenarioResult['answers'];
                $evaluation->scoring_knockouts = $scenarioResult['knockouts'];
                $evaluation->scoring_version = 2;

                if (Schema::hasColumn('evaluations_v2', 'scoring_grade')) {
                    $evaluation->scoring_grade = $scenarioResult['final_grade'];
                    $evaluation->scoring_base_grade = $scenarioResult['base_grade'];
                    $evaluation->scoring_points = $scenarioResult['total_points'];
                    $evaluation->scoring_percentage = $scenarioResult['percentage'];
                    $evaluation->scoring_gates = $scenarioResult['gates'] ?? null;
                }

                // Sync known legacy columns for backward compatibility
                $answers = $scenarioResult['answers'];
                if (isset($answers['CH1'])) $evaluation->char_credit_bureau = (int) round($answers['CH1']);
                if (isset($answers['CH2'])) $evaluation->char_info_consistency = (int) round($answers['CH2']);
                if (isset($answers['CH3'])) {
                    $ch3 = (int) round($answers['CH3']);
                    $evaluation->char_relationship = $ch3 >= 4 ? 2 : ($ch3 > 0 ? 1 : 0);
                }
                if (isset($answers['CH4'])) $evaluation->char_stability = (int) round($answers['CH4']);
                if (isset($answers['CH5'])) $evaluation->char_reputation = (int) round($answers['CH5']);
                if (isset($answers['CP1'])) $evaluation->cap_rpc = (int) round($answers['CP1']);
                if (isset($answers['CP2'])) $evaluation->cap_usia = (int) round($answers['CP2']);
                if (isset($answers['CP4'])) $evaluation->cap_lama_usaha = (int) round($answers['CP4']);
                if (isset($answers['CP5'])) $evaluation->cap_pengelolaan = (int) round($answers['CP5']);
                if (isset($answers['CO1'])) $evaluation->cond_lokasi = (int) round($answers['CO1']);
                if (isset($answers['CO2'])) $evaluation->cond_profit = (int) round($answers['CO2']);
                if (isset($answers['CL2'])) $evaluation->col_coverage = (int) round($answers['CL2']);
                if (isset($answers['CL1'])) $evaluation->col_kepemilikan = (int) round($answers['CL1']);
                if (isset($answers['CL3'])) $evaluation->col_marketable = (int) round($answers['CL3']);

                // Upsert detailed component rows in evaluation_v2_scores
                $groupWeights = $scenarioResult['profile']['weights'];
                $components = [
                    'character' => ['weight' => $groupWeights['character'] ?? 20],
                    'capacity' => ['weight' => $groupWeights['capacity'] ?? 30],
                    'capital' => ['weight' => $groupWeights['capital'] ?? 20],
                    'condition' => ['weight' => $groupWeights['condition'] ?? 15],
                    'collateral' => ['weight' => $groupWeights['collateral'] ?? 15],
                ];

                foreach ($components as $component => $meta) {
                    $compData = $scenarioResult[$component] ?? null;
                    $evaluation->scores()->updateOrCreate(
                        [
                            'evaluation_v2_id' => $evaluation->id,
                            'component' => $component,
                        ],
                        [
                            'score' => $compData['nilai'] ?? 0.0,
                            'weight' => $meta['weight'],
                            'weighted_score' => $compData['skala'] ?? 0.0,
                            'notes' => $notes[$component] ?? $validated["{$component}_notes"] ?? null,
                        ]
                    );
                }

                // Upsert structured parameter rows in evaluation_score_parameters
                if (Schema::hasTable('evaluation_score_parameters')) {
                    foreach (['character', 'capacity', 'capital', 'condition', 'collateral'] as $groupKey) {
                        $items = $scenarioResult[$groupKey]['items'] ?? [];
                        foreach ($items as $item) {
                            EvaluationScoreParameter::updateOrCreate(
                                [
                                    'evaluation_v2_id' => $evaluation->id,
                                    'code' => $item['code'],
                                ],
                                [
                                    'state' => (string) ($item['state'] ?? 'computed'),
                                    'system_rating' => (int) ($item['system_score'] ?? 0),
                                    'final_rating' => (int) ($item['score'] ?? 0),
                                    'max_points' => (float) ($item['max_points'] ?? 0),
                                    'points' => (float) ($item['points'] ?? 0),
                                    'source_fields' => $item['sources'] ?? null,
                                    'metric' => $item['metric'] ?? null,
                                ]
                            );
                        }
                    }
                }

                $summary = [
                    'final_score' => (float) $scenarioResult['final_score'],
                    'max_score' => 5.0,
                    'total_points' => (float) $scenarioResult['total_points'],
                    'max_points' => (float) $scenarioResult['max_points'],
                    'percentage' => (float) $scenarioResult['percentage'],
                    'grade' => (string) $scenarioResult['final_grade'],
                    'base_grade' => (string) $scenarioResult['base_grade'],
                    'grade_category' => (string) ($scenarioResult['grade_info']['category'] ?? ''),
                    'typical_decision' => (string) ($scenarioResult['grade_info']['decision'] ?? ''),
                    'required_binding' => (string) ($scenarioResult['profile']['binding']['required_binding'] ?? ''),
                    'label' => (string) $scenarioResult['kelayakan'],
                    'base_label' => (string) ($scenarioResult['base_kelayakan'] ?? $scenarioResult['kelayakan']),
                    'scenario' => $scenarioResult['profile']['label'],
                    'has_knockout' => $scenarioResult['has_knockout'],
                    'has_bonus' => $scenarioResult['has_bonus'],
                    'completeness' => $scenarioResult['completeness'] ?? null,
                    'gates_passed' => $scenarioResult['gates']['all_passed'] ?? true,
                ];

                $completedAt = $evaluation->stage_completed_at ?? [];
                $completedAt['scoring'] = now()->toDateTimeString();
                $evaluation->stage_completed_at = $completedAt;

                $summaries = $evaluation->stage_summaries ?? [];
                $summaries['scoring'] = $summary;
                $evaluation->stage_summaries = $summaries;

                $evaluation->save();

                $this->warningService->clearWarning($evaluation, 'scoring');

                activity()
                    ->performedOn($evaluation)
                    ->log('Evaluation Scoring stage completed (500-Point 5C V2)');

                return new StageResult($evaluation->fresh('scores'), $summary, $scenarioResult);
            }

            // Fallback for legacy v1 / parity callers
            $evaluation->fill($validated);
            $evaluationData = $evaluation->toArray();
            $scoringResult = $this->scoringService->calculateScores($evaluationData);

            $evaluation->char_total_score = $scoringResult['character']['total100'];
            $evaluation->cap_total_score = $scoringResult['capacity']['total100'];
            $evaluation->capital_total_score = $scoringResult['capital']['total100'];
            $evaluation->condition_total_score = $scoringResult['condition']['total100'];
            $evaluation->col_total_score = $scoringResult['collateral']['total100'];
            $evaluation->final_score = $scoringResult['final_score'];

            $components = [
                'character' => ['weight' => 30],
                'capacity' => ['weight' => 20],
                'capital' => ['weight' => 20],
                'condition' => ['weight' => 10],
                'collateral' => ['weight' => 20],
            ];

            foreach ($components as $component => $meta) {
                $compData = $scoringResult[$component] ?? null;
                if ($compData) {
                    $evaluation->scores()->updateOrCreate(
                        [
                            'evaluation_v2_id' => $evaluation->id,
                            'component' => $component,
                        ],
                        [
                            'score' => $compData['nilai'],
                            'weight' => $meta['weight'],
                            'weighted_score' => $compData['skala'],
                            'notes' => $validated["{$component}_notes"] ?? null,
                        ]
                    );
                }
            }

            $summary = [
                'final_score' => (float) $scoringResult['final_score'],
                'max_score' => 5.0,
                'label' => (string) $scoringResult['kelayakan'],
            ];

            $completedAt = $evaluation->stage_completed_at ?? [];
            $completedAt['scoring'] = now()->toDateTimeString();
            $evaluation->stage_completed_at = $completedAt;

            $summaries = $evaluation->stage_summaries ?? [];
            $summaries['scoring'] = $summary;
            $evaluation->stage_summaries = $summaries;

            $evaluation->save();

            $this->warningService->clearWarning($evaluation, 'scoring');

            activity()
                ->performedOn($evaluation)
                ->log('Evaluation Scoring stage completed');

            return new StageResult($evaluation->fresh('scores'), $summary, $scoringResult);
        });
    }
}
