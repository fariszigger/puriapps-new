<?php

namespace App\Services;

use App\Models\EvaluationV2;

class StageWarningService
{
    /**
     * Dependency map: changed stage => [field (or '*') => affected downstream stages].
     * ⚠️ Never compare stage names as strings ('agunan' < 'cashflow' alphabetically).
     */
    public const DEPENDENCIES = [
        'data' => [
            'loan_amount' => ['cashflow', 'scoring'],
            'loan_term_months' => ['cashflow', 'scoring'],
            'loan_interest_rate' => ['cashflow', 'scoring'],
            'loan_scheme' => ['cashflow', 'scoring'],
            'customer_status' => ['scoring'],
            'customer_entreprenuership_year' => ['scoring'],
            'customer_company_years' => ['scoring'],
            'economic_sector' => ['scoring'],
            'customer_entrepreneurship_status' => ['cashflow', 'scoring'],
            'customer_employment_status' => ['cashflow', 'scoring'],
            'path_distance' => ['scoring'],
        ],
        'slik' => ['*' => ['cashflow', 'neraca', 'scoring']],
        'cashflow' => ['*' => ['scoring']],
        'neraca' => ['*' => ['scoring']],
        'agunan' => ['*' => ['scoring']],
    ];

    /**
     * Check if a specific stage has an active warning.
     */
    public function hasWarning(EvaluationV2 $evaluation, string $stage): bool
    {
        return in_array($stage, $evaluation->stage_warnings ?? [], true);
    }

    /**
     * Set warnings for downstream completed stages based on changed fields.
     */
    public function setWarnings(EvaluationV2 $evaluation, string $changedStage, array $changedFields = []): void
    {
        $rules = self::DEPENDENCIES[$changedStage] ?? [];
        $affected = $rules['*'] ?? [];

        if (empty($changedFields)) {
            foreach ($rules as $stages) {
                $affected = array_merge($affected, $stages);
            }
        } else {
            foreach ($changedFields as $field) {
                $affected = array_merge($affected, $rules[$field] ?? []);
            }
        }

        $warnings = $evaluation->stage_warnings ?? [];
        foreach (array_unique($affected) as $stage) {
            if ($evaluation->isStageCompleted($stage)) {
                $warnings[] = $stage;
            }
        }

        $newWarnings = array_values(array_unique($warnings));
        if (!$evaluation->isWirausaha()) {
            $newWarnings = array_values(array_filter($newWarnings, fn($s) => $s !== 'neraca'));
        }
        $evaluation->stage_warnings = $newWarnings;

        if ($evaluation->exists) {
            $evaluation->save();
        }
    }

    /**
     * Add warning for a specific stage directly.
     */
    public function addWarning(EvaluationV2 $evaluation, string $stage, ?string $message = null): void
    {
        $currentWarnings = $evaluation->stage_warnings ?? [];
        if (!in_array($stage, $currentWarnings, true)) {
            $currentWarnings[] = $stage;
            $evaluation->stage_warnings = array_values(array_unique($currentWarnings));

            if ($evaluation->exists) {
                $evaluation->save();
            }
        }
    }

    /**
     * Clear warning for a specific stage when it is re-saved.
     */
    public function clearWarning(EvaluationV2 $evaluation, string $stage): void
    {
        $currentWarnings = $evaluation->stage_warnings ?? [];
        $newWarnings = array_values(array_diff($currentWarnings, [$stage]));

        $evaluation->stage_warnings = $newWarnings;

        if ($evaluation->exists) {
            $evaluation->save();
        }
    }
}
