<?php

namespace App\Http\Requests\EvaluationV2;

use Illuminate\Foundation\Http\FormRequest;

class SaveCashflowRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'min_monthly_cash_bank_balance' => 'nullable|numeric',
            'op_opening_balance_before' => 'nullable|numeric',
            'op_opening_balance_after' => 'nullable|numeric',

            // Incomes
            'cash_in_salary_before' => 'nullable|numeric',
            'cash_in_salary_after' => 'nullable|numeric',
            'cash_in_business_before' => 'nullable|numeric',
            'cash_in_business_after' => 'nullable|numeric',
            'cash_in_seasonal_before' => 'nullable|numeric',
            'cash_in_seasonal_after' => 'nullable|numeric',
            'cash_in_other_before' => 'nullable|numeric',
            'cash_in_other_after' => 'nullable|numeric',
            'other_incomes' => 'nullable|array',
            'other_incomes.*.name' => 'nullable|string',
            'other_incomes.*.before' => 'nullable|numeric',
            'other_incomes.*.after' => 'nullable|numeric',
            'cash_in_other_details' => 'nullable|array',
            'cash_in_other_details.*.name' => 'nullable|string',
            'cash_in_other_details.*.before' => 'nullable|numeric',
            'cash_in_other_details.*.after' => 'nullable|numeric',
            'capital_injection_amount' => 'nullable|numeric',

            // External bank installments override if any
            'other_bank_installments_before' => 'nullable|numeric',
            'other_bank_installments_after' => 'nullable|numeric',

            // Household expenses
            'hh_living_before' => 'nullable|numeric',
            'hh_living_after' => 'nullable|numeric',
            'hh_utilities_before' => 'nullable|numeric',
            'hh_utilities_after' => 'nullable|numeric',
            'hh_education_before' => 'nullable|numeric',
            'hh_education_after' => 'nullable|numeric',
            'hh_telecom_before' => 'nullable|numeric',
            'hh_telecom_after' => 'nullable|numeric',
            'hh_transport_before' => 'nullable|numeric',
            'hh_transport_after' => 'nullable|numeric',
            'hh_entertainment_before' => 'nullable|numeric',
            'hh_entertainment_after' => 'nullable|numeric',
            'hh_rent_before' => 'nullable|numeric',
            'hh_rent_after' => 'nullable|numeric',
            'hh_other_before' => 'nullable|numeric',
            'hh_other_after' => 'nullable|numeric',

            // Business expenses
            'biz_hpp_before' => 'nullable|numeric',
            'biz_hpp_after' => 'nullable|numeric',
            'biz_labor_before' => 'nullable|numeric',
            'biz_labor_after' => 'nullable|numeric',
            'biz_telecom_before' => 'nullable|numeric',
            'biz_telecom_after' => 'nullable|numeric',
            'biz_transport_before' => 'nullable|numeric',
            'biz_transport_after' => 'nullable|numeric',
            'biz_utilities_before' => 'nullable|numeric',
            'biz_utilities_after' => 'nullable|numeric',
            'biz_rent_before' => 'nullable|numeric',
            'biz_rent_after' => 'nullable|numeric',
            'biz_other_before' => 'nullable|numeric',
            'biz_other_after' => 'nullable|numeric',
            'biz_seasonal_total_before' => 'nullable|numeric',
            'biz_seasonal_total_after' => 'nullable|numeric',

            'other_expenses_before' => 'nullable|numeric',
            'other_expenses_after' => 'nullable|numeric',

            // Realization costs
            'loan_provision_cost' => 'nullable|numeric',
            'loan_administration_cost' => 'nullable|numeric',
            'loan_duty_stamp_cost' => 'nullable|numeric',
            'loan_notary_public_cost' => 'nullable|numeric',
            'loan_insurance_cost' => 'nullable|numeric',
            'loan_other_cost' => 'nullable|numeric',
            'loan_provision_rate' => 'nullable|numeric',
            'loan_admin_rate' => 'nullable|numeric',

            // Rekomendasi costs
            'rekomendasi_loan_provision_cost' => 'nullable|numeric',
            'rekomendasi_loan_administration_cost' => 'nullable|numeric',
            'rekomendasi_loan_duty_stamp_cost' => 'nullable|numeric',
            'rekomendasi_loan_notary_public_cost' => 'nullable|numeric',
            'rekomendasi_loan_insurance_cost' => 'nullable|numeric',
            'rekomendasi_loan_other_cost' => 'nullable|numeric',

            // Ratios and params
            'rpc_ratio' => 'nullable|numeric',
            'roi_percent' => 'nullable|numeric',
            'roe_percent' => 'nullable|numeric',
            'dscr' => 'nullable|numeric',
            'dti_percent' => 'nullable|numeric',
            'pm_percent' => 'nullable|numeric',
            'loan_installment' => 'nullable|numeric',
        ];
    }
}
