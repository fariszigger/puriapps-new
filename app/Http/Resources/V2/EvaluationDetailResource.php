<?php

namespace App\Http\Resources\V2;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EvaluationDetailResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'hash' => $this->hash,
            'customer_id' => $this->customer_id,
            'user_id' => $this->user_id,
            'evaluation_date' => $this->evaluation_date?->format('Y-m-d'),

            // Loan Request
            'loan_type' => $this->loan_type,
            'loan_amount' => (float) $this->loan_amount,
            'loan_term_months' => (int) $this->loan_term_months,
            'loan_interest_rate' => (float) $this->loan_interest_rate,
            'loan_scheme' => $this->loan_scheme,
            'loan_purpose' => $this->loan_purpose,
            'seasonal_loan_repayment_source' => $this->seasonal_loan_repayment_source,
            'investment_plan_cost' => $this->investment_plan_cost !== null ? (float) $this->investment_plan_cost : null,
            'investment_available_funds' => $this->investment_available_funds !== null ? (float) $this->investment_available_funds : null,
            'investment_required_funds' => $this->investment_required_funds !== null ? (float) $this->investment_required_funds : null,

            // Old Loan Details
            'old_loan_amount' => $this->old_loan_amount ? (float) $this->old_loan_amount : null,
            'old_loan_term_months' => $this->old_loan_term_months ? (int) $this->old_loan_term_months : null,
            'old_loan_interest_rate' => $this->old_loan_interest_rate ? (float) $this->old_loan_interest_rate : null,
            'old_loan_type' => $this->old_loan_type,
            'old_loan_purpose' => $this->old_loan_purpose,
            'old_seasonal_loan_repayment_source' => $this->old_seasonal_loan_repayment_source,
            'previous_loans' => $this->previous_loans,

            // Profile & Status
            'customer_type' => $this->customer_type,
            'customer_status' => $this->customer_status,
            'office_branch' => $this->office_branch,
            'customer_profile' => $this->customer_profile,
            'customer_dependents' => $this->customer_dependents,
            'economic_sector' => $this->economic_sector,
            'economic_sector_code' => $this->economic_sector_code,
            'non_bank_third_party' => $this->non_bank_third_party,
            'non_bank_third_party_code' => $this->non_bank_third_party_code,

            // Employment Details
            'customer_employment_status' => $this->customer_employment_status,
            'customer_employee_status' => $this->customer_employee_status,
            'customer_company_name' => $this->customer_company_name,
            'customer_company_address' => $this->customer_company_address,
            'customer_company_phone' => $this->customer_company_phone,
            'customer_company_position' => $this->customer_company_position,
            'customer_company_years' => $this->customer_company_years,
            'customer_company_sector' => $this->customer_company_sector,
            'customer_company_employee_count' => $this->customer_company_employee_count,
            'customer_company_salary_frequency' => $this->customer_company_salary_frequency,
            'customer_company_payday' => $this->customer_company_payday?->format('Y-m-d'),

            // Entrepreneurship Details
            'customer_entrepreneurship_status' => $this->customer_entrepreneurship_status,
            'customer_entreprenuership_type' => $this->customer_entreprenuership_type,
            'customer_entreprenuership_name' => $this->customer_entreprenuership_name,
            'customer_entreprenuership_legality' => $this->customer_entreprenuership_legality,
            'customer_entreprenuership_ownership' => $this->customer_entreprenuership_ownership,
            'customer_entreprenuership_year' => $this->customer_entreprenuership_year,
            'customer_entreprenuership_tax_id' => $this->customer_entreprenuership_tax_id,
            'customer_entreprenuership_legality_id' => $this->customer_entreprenuership_legality_id,
            'customer_entreprenuership_legality_register_id' => $this->customer_entreprenuership_legality_register_id,
            'customer_entreprenuership_description' => $this->customer_entreprenuership_description,
            'customer_entreprenuership_products' => $this->customer_entreprenuership_products,
            'customer_entreprenuership_place_status' => $this->customer_entreprenuership_place_status,
            'customer_entreprenuership_phone' => $this->customer_entreprenuership_phone,
            'customer_entreprenuership_employee_count' => $this->customer_entreprenuership_employee_count,

            // Location
            'business_latitude' => $this->business_latitude ? (float) $this->business_latitude : null,
            'business_longitude' => $this->business_longitude ? (float) $this->business_longitude : null,
            'business_village' => $this->business_village,
            'business_district' => $this->business_district,
            'business_regency' => $this->business_regency,
            'business_province' => $this->business_province,
            'path_distance' => $this->path_distance ? (float) $this->path_distance : null,
            'business_legality_path' => $this->business_legality_path,
            'business_detail_1_path' => $this->business_detail_1_path,
            'business_detail_2_path' => $this->business_detail_2_path,
            'business_location_image_path' => $this->business_location_image_path,

            // Scoring Core Summary
            'char_total_score' => $this->char_total_score ? (float) $this->char_total_score : null,
            'cap_total_score' => $this->cap_total_score ? (float) $this->cap_total_score : null,
            'capital_total_score' => $this->capital_total_score ? (float) $this->capital_total_score : null,
            'condition_total_score' => $this->condition_total_score ? (float) $this->condition_total_score : null,
            'col_total_score' => $this->col_total_score ? (float) $this->col_total_score : null,
            'final_score' => $this->final_score ? (float) $this->final_score : null,

            // Approval & State
            'approval_status' => $this->approval_status,
            'approval_note' => $this->approval_note,
            'rejection_reason' => $this->rejection_reason,
            'approved_amount' => $this->approved_amount ? (float) $this->approved_amount : null,
            'approved_tenor' => $this->approved_tenor ? (int) $this->approved_tenor : null,
            'approved_interest_rate' => $this->approved_interest_rate ? (float) $this->approved_interest_rate : null,
            'approval_user_id' => $this->approval_user_id,
            'decided_at' => $this->decided_at?->toISOString(),
            'current_stage' => $this->currentStage(),
            'stage_completed_at' => $this->stage_completed_at ?? [],
            'stage_warnings' => $this->stage_warnings ?? [],
            'stage_summaries' => $this->stage_summaries ?? [],
            'snapshot' => $this->snapshot,
            'renewed_from_id' => $this->renewed_from_id,

            // Relations
            'customer' => $this->customer ? [
                'id' => $this->customer->id,
                'name' => $this->customer->name,
                'ktp' => $this->customer->ktp,
                'phone' => $this->customer->phone,
                'address' => $this->customer->address,
            ] : null,
            'user' => $this->user ? [
                'id' => $this->user->id,
                'name' => $this->user->name,
            ] : null,
            'approval_user' => $this->approvalUser ? [
                'id' => $this->approvalUser->id,
                'name' => $this->approvalUser->name,
            ] : null,
            'guarantors' => $this->whenLoaded('guarantors', function () {
                return $this->guarantors->map(fn($g) => [
                    'id' => $g->id,
                    'name' => $g->name,
                    'relationship' => $g->relationship,
                ]);
            }),
            'custom_assets' => $this->whenLoaded('customAssets', function () {
                return $this->customAssets->map(fn($ca) => [
                    'id' => $ca->id,
                    'name' => $ca->name,
                    'type' => $ca->type,
                    'estimated_price' => (float) $ca->estimated_price,
                ]);
            }),
            'cashflow' => new CashflowResource($this->whenLoaded('cashflow')),
            'balance_sheet' => new BalanceSheetResource($this->whenLoaded('balanceSheet')),
            'loans' => LoanResource::collection($this->whenLoaded('loans')),
            'scores' => ScoreResource::collection($this->whenLoaded('scores')),
            'collaterals' => CollateralResource::collection($this->whenLoaded('collaterals')),
            'reviews' => ReviewResource::collection($this->whenLoaded('reviews')),

            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
