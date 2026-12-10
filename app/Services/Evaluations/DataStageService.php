<?php

namespace App\Services\Evaluations;

use App\Models\EvaluationV2;
use App\Services\StageWarningService;
use Illuminate\Support\Facades\DB;

class DataStageService
{
    public function __construct(
        protected StageWarningService $warningService
    ) {}

    public function save(EvaluationV2 $evaluation, array $validated, bool $markCompleted = true): StageResult
    {
        return DB::transaction(function () use ($evaluation, $validated, $markCompleted) {
            // Detect changed fields that affect downstream stages
            $trackedFields = [
                'loan_amount', 'loan_term_months', 'loan_interest_rate', 'loan_scheme',
                'investment_plan_cost', 'investment_available_funds', 'investment_required_funds',
                'customer_status', 'customer_entreprenuership_year', 'customer_company_years',
                'economic_sector', 'customer_entrepreneurship_status', 'customer_employment_status',
                'path_distance',
            ];
            $changedFields = [];
            foreach ($trackedFields as $field) {
                if (array_key_exists($field, $validated) && $evaluation->{$field} != $validated[$field]) {
                    $changedFields[] = $field;
                }
            }

            // Extract guarantors if provided
            $guarantors = $validated['guarantors'] ?? null;
            unset($validated['guarantors']);

            // Extract customer house address & location fields if provided
            $customerFields = [
                'customer_address' => 'address',
                'customer_village' => 'village',
                'customer_district' => 'district',
                'customer_regency' => 'regency',
                'customer_province' => 'province',
                'customer_latitude' => 'latitude',
                'customer_longitude' => 'longitude',
                'customer_path_distance' => 'path_distance',
            ];
            $customerUpdateData = [];
            foreach ($customerFields as $reqKey => $dbCol) {
                if (array_key_exists($reqKey, $validated)) {
                    $customerUpdateData[$dbCol] = $validated[$reqKey];
                    unset($validated[$reqKey]);
                }
            }

            if ($evaluation->customer && !empty($customerUpdateData)) {
                // If coordinates are set but path distance is not computed, calculate it from branch office
                if (!empty($customerUpdateData['latitude']) && !empty($customerUpdateData['longitude']) && empty($customerUpdateData['path_distance'])) {
                    $branch = $validated['office_branch'] ?? $evaluation->office_branch ?: 'Kantor Pusat';
                    $officeCoords = [
                        'Kantor Pusat' => ['lat' => -7.487391381663846, 'lon' => 112.44006721604295],
                        'Kantor Kas Mojosari' => ['lat' => -7.518635412777564, 'lon' => 112.55732458220886],
                    ];
                    $coords = $officeCoords[$branch] ?? $officeCoords['Kantor Pusat'];
                    $customerUpdateData['path_distance'] = self::calculateDistance(
                        (float) $customerUpdateData['latitude'],
                        (float) $customerUpdateData['longitude'],
                        $coords['lat'],
                        $coords['lon']
                    );
                }
                $evaluation->customer->update($customerUpdateData);
            }

            // Update evaluation data
            $evaluation->fill($validated);

            // Calculate Path Distance from Branch Office if coordinates are present
            if (!empty($evaluation->business_latitude) && !empty($evaluation->business_longitude)) {
                $branch = $evaluation->office_branch ?: 'Kantor Pusat';
                $officeCoords = [
                    'Kantor Pusat' => ['lat' => -7.487391381663846, 'lon' => 112.44006721604295],
                    'Kantor Kas Mojosari' => ['lat' => -7.518635412777564, 'lon' => 112.55732458220886],
                ];
                $coords = $officeCoords[$branch] ?? $officeCoords['Kantor Pusat'];
                $evaluation->path_distance = self::calculateDistance(
                    (float) $evaluation->business_latitude,
                    (float) $evaluation->business_longitude,
                    $coords['lat'],
                    $coords['lon']
                );
            }

            // Update stage completed at & summaries
            $completedAt = $evaluation->stage_completed_at ?? [];
            if ($markCompleted || isset($completedAt['data'])) {
                $completedAt['data'] = now()->toDateTimeString();
                $evaluation->stage_completed_at = $completedAt;
            }

            $photosCount = count(array_filter([
                $evaluation->business_legality_path,
                $evaluation->business_detail_1_path,
                $evaluation->business_detail_2_path,
                $evaluation->business_detail_3_path,
            ]));

            $summary = [
                'customer_name' => $evaluation->customer?->name ?? '',
                'loan_amount' => (float) ($evaluation->loan_amount ?? 0),
                'term_months' => (int) ($evaluation->loan_term_months ?? 0),
                'scheme' => (string) ($evaluation->loan_scheme ?? ''),
                'investment_plan_cost' => $evaluation->investment_plan_cost ? (float) $evaluation->investment_plan_cost : null,
                'investment_available_funds' => $evaluation->investment_available_funds !== null ? (float) $evaluation->investment_available_funds : null,
                'investment_required_funds' => $evaluation->investment_required_funds ? (float) $evaluation->investment_required_funds : null,
                'customer_status' => (string) ($evaluation->customer_status ?? 'Nasabah Baru'),
                'previous_loans_count' => is_array($evaluation->previous_loans) ? count($evaluation->previous_loans) : ($evaluation->old_loan_amount ? 1 : 0),
                'entrepreneurship_status' => (string) ($evaluation->customer_entrepreneurship_status ?? ''),
                'business_name' => (string) ($evaluation->customer_entreprenuership_name ?? ''),
                'employment_status' => (string) ($evaluation->customer_employment_status ?? ''),
                'company_name' => (string) ($evaluation->customer_company_name ?? ''),
                'primary_income_source' => (string) ($evaluation->primary_income_source ?? ''),
                'path_distance' => $evaluation->path_distance ? (float) $evaluation->path_distance : null,
                'photos_count' => $photosCount,
                'has_map_image' => !empty($evaluation->business_location_image_path),
                'photo_thumb' => $evaluation->business_legality_path ?: ($evaluation->business_detail_1_path ?: null),
            ];

            $summaries = $evaluation->stage_summaries ?? [];
            $summaries['data'] = $summary;
            $evaluation->stage_summaries = $summaries;

            $evaluation->save();

            // Sync guarantors
            if ($guarantors !== null) {
                $evaluation->guarantors()->delete();
                foreach ($guarantors as $g) {
                    if (!empty($g['name'])) {
                        $evaluation->guarantors()->create([
                            'name' => $g['name'],
                            'relationship' => $g['relationship'] ?? null,
                        ]);
                    }
                }
            }

            // Warnings
            if (!empty($changedFields)) {
                $this->warningService->setWarnings($evaluation, 'data', $changedFields);
            }
            $this->warningService->clearWarning($evaluation, 'data');

            activity()
                ->performedOn($evaluation)
                ->log('Evaluation data stage completed');

            return new StageResult($evaluation->fresh(['guarantors', 'customer']), $summary);
        });
    }

    public static function calculateDistance(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadius = 6371; // km
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat / 2) * sin($dLat / 2) +
             cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
             sin($dLon / 2) * sin($dLon / 2);
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
        return round($earthRadius * $c, 2);
    }
}
