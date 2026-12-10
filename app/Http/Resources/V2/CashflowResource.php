<?php

namespace App\Http\Resources\V2;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CashflowResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'evaluation_v2_id' => $this->evaluation_v2_id,

            // Balances & Cash In
            'min_monthly_cash_bank_balance' => (float) $this->min_monthly_cash_bank_balance,
            'op_opening_balance_before' => (float) $this->op_opening_balance_before,
            'op_opening_balance_after' => (float) $this->op_opening_balance_after,
            'cash_in_salary_before' => (float) $this->cash_in_salary_before,
            'cash_in_salary_after' => (float) $this->cash_in_salary_after,
            'cash_in_business_before' => (float) $this->cash_in_business_before,
            'cash_in_business_after' => (float) $this->cash_in_business_after,
            'cash_in_other_before' => (float) $this->cash_in_other_before,
            'cash_in_other_after' => (float) $this->cash_in_other_after,
            'cash_in_other_details' => $this->cash_in_other_details,
            'cash_in_total_before' => (float) $this->cash_in_total_before,
            'cash_in_total_after' => (float) $this->cash_in_total_after,

            // Installments & Household
            'other_bank_installments_before' => (float) $this->other_bank_installments_before,
            'other_bank_installments_after' => (float) $this->other_bank_installments_after,
            'hh_living_before' => (float) $this->hh_living_before,
            'hh_living_after' => (float) $this->hh_living_after,
            'hh_utilities_before' => (float) $this->hh_utilities_before,
            'hh_utilities_after' => (float) $this->hh_utilities_after,
            'hh_education_before' => (float) $this->hh_education_before,
            'hh_education_after' => (float) $this->hh_education_after,
            'hh_telecom_before' => (float) $this->hh_telecom_before,
            'hh_telecom_after' => (float) $this->hh_telecom_after,
            'hh_transport_before' => (float) $this->hh_transport_before,
            'hh_transport_after' => (float) $this->hh_transport_after,
            'hh_entertainment_before' => (float) $this->hh_entertainment_before,
            'hh_entertainment_after' => (float) $this->hh_entertainment_after,
            'hh_rent_before' => (float) $this->hh_rent_before,
            'hh_rent_after' => (float) $this->hh_rent_after,
            'hh_other_before' => (float) $this->hh_other_before,
            'hh_other_after' => (float) $this->hh_other_after,
            'hh_total_before' => (float) $this->hh_total_before,
            'hh_total_after' => (float) $this->hh_total_after,

            // Business Expenses
            'biz_hpp_before' => (float) $this->biz_hpp_before,
            'biz_hpp_after' => (float) $this->biz_hpp_after,
            'biz_labor_before' => (float) $this->biz_labor_before,
            'biz_labor_after' => (float) $this->biz_labor_after,
            'biz_telecom_before' => (float) $this->biz_telecom_before,
            'biz_telecom_after' => (float) $this->biz_telecom_after,
            'biz_transport_before' => (float) $this->biz_transport_before,
            'biz_transport_after' => (float) $this->biz_transport_after,
            'biz_utilities_before' => (float) $this->biz_utilities_before,
            'biz_utilities_after' => (float) $this->biz_utilities_after,
            'biz_rent_before' => (float) $this->biz_rent_before,
            'biz_rent_after' => (float) $this->biz_rent_after,
            'biz_other_before' => (float) $this->biz_other_before,
            'biz_other_after' => (float) $this->biz_other_after,
            'biz_total_before' => (float) $this->biz_total_before,
            'biz_total_after' => (float) $this->biz_total_after,

            'other_expenses_before' => (float) $this->other_expenses_before,
            'other_expenses_after' => (float) $this->other_expenses_after,
            'cash_out_total_before' => (float) $this->cash_out_total_before,
            'cash_out_total_after' => (float) $this->cash_out_total_after,

            'net_cash_flow_before' => (float) $this->net_cash_flow_before,
            'net_cash_flow_after' => (float) $this->net_cash_flow_after,
            'end_op_balance_before' => (float) $this->end_op_balance_before,
            'end_op_balance_after' => (float) $this->end_op_balance_after,
            'capital_injection_amount' => (float) $this->capital_injection_amount,

            // Realization Costs
            'loan_provision_cost' => (float) $this->loan_provision_cost,
            'loan_administration_cost' => (float) $this->loan_administration_cost,
            'loan_duty_stamp_cost' => (float) $this->loan_duty_stamp_cost,
            'loan_notary_public_cost' => (float) $this->loan_notary_public_cost,
            'loan_insurance_cost' => (float) $this->loan_insurance_cost,
            'loan_other_cost' => (float) $this->loan_other_cost,
            'loan_provision_rate' => $this->loan_provision_rate ? (float) $this->loan_provision_rate : null,
            'loan_admin_rate' => $this->loan_admin_rate ? (float) $this->loan_admin_rate : null,
            'loan_total_cost' => (float) $this->loan_total_cost,

            // Rekomendasi Costs
            'rekomendasi_loan_provision_cost' => (float) $this->rekomendasi_loan_provision_cost,
            'rekomendasi_loan_administration_cost' => (float) $this->rekomendasi_loan_administration_cost,
            'rekomendasi_loan_duty_stamp_cost' => (float) $this->rekomendasi_loan_duty_stamp_cost,
            'rekomendasi_loan_notary_public_cost' => (float) $this->rekomendasi_loan_notary_public_cost,
            'rekomendasi_loan_insurance_cost' => (float) $this->rekomendasi_loan_insurance_cost,
            'rekomendasi_loan_other_cost' => (float) $this->rekomendasi_loan_other_cost,

            // Proposed details & ratios
            'rpc_ratio' => $this->rpc_ratio ? (float) $this->rpc_ratio : null,
            'installment_proposed_rate' => $this->installment_proposed_rate ? (float) $this->installment_proposed_rate : null,
            'installment_proposed_term' => $this->installment_proposed_term ? (int) $this->installment_proposed_term : null,
            'installment_proposed_total' => (float) $this->installment_proposed_total,
            'installment_proposed_interest' => (float) $this->installment_proposed_interest,
            'installment_proposed_principal' => (float) $this->installment_proposed_principal,
            'installment_proposed_amount' => (float) $this->installment_proposed_amount,

            'cash_bank_total_before' => (float) $this->cash_bank_total_before,
            'cash_bank_total_after' => (float) $this->cash_bank_total_after,
            'loan_rem_balance_before' => (float) $this->loan_rem_balance_before,
            'loan_rem_balance_after' => (float) $this->loan_rem_balance_after,

            'roi_percent' => (float) $this->roi_percent,
            'roe_percent' => (float) $this->roe_percent,
            'dscr' => (float) $this->dscr,
            'debt_to_income_ratio' => (float) $this->debt_to_income_ratio,
            'net_profit_margin' => (float) $this->net_profit_margin,

            // Authoritative Calculated Fields
            'net_cash_flow' => $this->net_cash_flow ? (float) $this->net_cash_flow : null,
            'dsr' => $this->dsr ? (float) $this->dsr : null,
            'max_loan' => $this->max_loan ? (float) $this->max_loan : null,
            'proposed_installment' => $this->proposed_installment ? (float) $this->proposed_installment : null,

            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
