<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EvaluationV2Cashflow extends Model
{
    use HasFactory;

    protected $table = 'evaluation_v2_cashflows';

    protected $guarded = ['id'];

    protected $casts = [
        'cash_in_other_details' => 'array',
        'min_monthly_cash_bank_balance' => 'float',
        'op_opening_balance_before' => 'float',
        'op_opening_balance_after' => 'float',
        'cash_in_salary_before' => 'float',
        'cash_in_salary_after' => 'float',
        'cash_in_business_before' => 'float',
        'cash_in_business_after' => 'float',
        'cash_in_seasonal_before' => 'float',
        'cash_in_seasonal_after' => 'float',
        'biz_seasonal_total_before' => 'float',
        'biz_seasonal_total_after' => 'float',
        'cash_in_other_before' => 'float',
        'cash_in_other_after' => 'float',
        'cash_in_total_before' => 'float',
        'cash_in_total_after' => 'float',
        'other_bank_installments_before' => 'float',
        'other_bank_installments_after' => 'float',
        'hh_total_before' => 'float',
        'hh_total_after' => 'float',
        'biz_total_before' => 'float',
        'biz_total_after' => 'float',
        'cash_out_total_before' => 'float',
        'cash_out_total_after' => 'float',
        'net_cash_flow_before' => 'float',
        'net_cash_flow_after' => 'float',
        'end_op_balance_before' => 'float',
        'end_op_balance_after' => 'float',
        'capital_injection_amount' => 'float',
        'loan_provision_cost' => 'float',
        'loan_administration_cost' => 'float',
        'loan_provision_rate' => 'float',
        'loan_admin_rate' => 'float',
        'loan_duty_stamp_cost' => 'float',
        'loan_notary_public_cost' => 'float',
        'loan_insurance_cost' => 'float',
        'loan_other_cost' => 'float',
        'loan_total_cost' => 'float',
        'rekomendasi_loan_provision_cost' => 'float',
        'rekomendasi_loan_administration_cost' => 'float',
        'rekomendasi_loan_duty_stamp_cost' => 'float',
        'rekomendasi_loan_notary_public_cost' => 'float',
        'rekomendasi_loan_insurance_cost' => 'float',
        'rekomendasi_loan_other_cost' => 'float',
        'rpc_ratio' => 'float',
        'installment_proposed_rate' => 'float',
        'installment_proposed_term' => 'integer',
        'installment_proposed_total' => 'float',
        'installment_proposed_interest' => 'float',
        'installment_proposed_principal' => 'float',
        'installment_proposed_amount' => 'float',
        'cash_bank_total_before' => 'float',
        'cash_bank_total_after' => 'float',
        'loan_rem_balance_before' => 'float',
        'loan_rem_balance_after' => 'float',
        'roi_percent' => 'float',
        'roe_percent' => 'float',
        'dscr' => 'float',
        'debt_to_income_ratio' => 'float',
        'net_profit_margin' => 'float',
        'net_cash_flow' => 'float',
        'dsr' => 'float',
        'max_loan' => 'float',
        'proposed_installment' => 'float',
    ];

    public function evaluation(): BelongsTo
    {
        return $this->belongsTo(EvaluationV2::class, 'evaluation_v2_id');
    }
}
