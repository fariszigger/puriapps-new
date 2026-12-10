<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('evaluation_v2_cashflows', function (Blueprint $table) {
            $table->id();
            $table->foreignId('evaluation_v2_id')->unique()->constrained('evaluations_v2')->cascadeOnDelete();

            // Operating Balance & Cash In
            $table->decimal('min_monthly_cash_bank_balance', 15, 2)->default(0);
            $table->decimal('op_opening_balance_before', 15, 2)->default(0);
            $table->decimal('op_opening_balance_after', 15, 2)->default(0);

            $table->decimal('cash_in_salary_before', 15, 2)->default(0);
            $table->decimal('cash_in_salary_after', 15, 2)->default(0);
            $table->decimal('cash_in_business_before', 15, 2)->default(0);
            $table->decimal('cash_in_business_after', 15, 2)->default(0);
            $table->decimal('cash_in_other_before', 15, 2)->default(0);
            $table->decimal('cash_in_other_after', 15, 2)->default(0);
            $table->json('cash_in_other_details')->nullable();

            $table->decimal('cash_in_total_before', 15, 2)->default(0);
            $table->decimal('cash_in_total_after', 15, 2)->default(0);

            // Installments & Living Expenses
            $table->decimal('other_bank_installments_before', 15, 2)->default(0);
            $table->decimal('other_bank_installments_after', 15, 2)->default(0);

            $table->decimal('hh_living_before', 15, 2)->default(0);
            $table->decimal('hh_living_after', 15, 2)->default(0);
            $table->decimal('hh_utilities_before', 15, 2)->default(0);
            $table->decimal('hh_utilities_after', 15, 2)->default(0);
            $table->decimal('hh_education_before', 15, 2)->default(0);
            $table->decimal('hh_education_after', 15, 2)->default(0);
            $table->decimal('hh_telecom_before', 15, 2)->default(0);
            $table->decimal('hh_telecom_after', 15, 2)->default(0);
            $table->decimal('hh_transport_before', 15, 2)->default(0);
            $table->decimal('hh_transport_after', 15, 2)->default(0);
            $table->decimal('hh_entertainment_before', 15, 2)->default(0);
            $table->decimal('hh_entertainment_after', 15, 2)->default(0);
            $table->decimal('hh_rent_before', 15, 2)->default(0);
            $table->decimal('hh_rent_after', 15, 2)->default(0);
            $table->decimal('hh_other_before', 15, 2)->default(0);
            $table->decimal('hh_other_after', 15, 2)->default(0);
            $table->decimal('hh_total_before', 15, 2)->default(0);
            $table->decimal('hh_total_after', 15, 2)->default(0);

            // Business Expenses
            $table->decimal('biz_hpp_before', 15, 2)->default(0);
            $table->decimal('biz_hpp_after', 15, 2)->default(0);
            $table->decimal('biz_labor_before', 15, 2)->default(0);
            $table->decimal('biz_labor_after', 15, 2)->default(0);
            $table->decimal('biz_telecom_before', 15, 2)->default(0);
            $table->decimal('biz_telecom_after', 15, 2)->default(0);
            $table->decimal('biz_transport_before', 15, 2)->default(0);
            $table->decimal('biz_transport_after', 15, 2)->default(0);
            $table->decimal('biz_utilities_before', 15, 2)->default(0);
            $table->decimal('biz_utilities_after', 15, 2)->default(0);
            $table->decimal('biz_rent_before', 15, 2)->default(0);
            $table->decimal('biz_rent_after', 15, 2)->default(0);
            $table->decimal('biz_other_before', 15, 2)->default(0);
            $table->decimal('biz_other_after', 15, 2)->default(0);
            $table->decimal('biz_total_before', 15, 2)->default(0);
            $table->decimal('biz_total_after', 15, 2)->default(0);

            // Other Expenses & Totals
            $table->decimal('other_expenses_before', 15, 2)->default(0);
            $table->decimal('other_expenses_after', 15, 2)->default(0);

            $table->decimal('cash_out_total_before', 15, 2)->default(0);
            $table->decimal('cash_out_total_after', 15, 2)->default(0);

            $table->decimal('net_cash_flow_before', 15, 2)->default(0);
            $table->decimal('net_cash_flow_after', 15, 2)->default(0);

            $table->decimal('end_op_balance_before', 15, 2)->default(0);
            $table->decimal('end_op_balance_after', 15, 2)->default(0);

            $table->decimal('capital_injection_amount', 15, 2)->default(0);

            // Realization Costs
            $table->decimal('loan_provision_cost', 15, 2)->default(0);
            $table->decimal('loan_administration_cost', 15, 2)->default(0);
            $table->decimal('loan_duty_stamp_cost', 15, 2)->default(0);
            $table->decimal('loan_notary_public_cost', 15, 2)->default(0);
            $table->decimal('loan_insurance_cost', 15, 2)->default(0);
            $table->decimal('loan_other_cost', 15, 2)->default(0);
            $table->decimal('loan_provision_rate', 5, 2)->nullable();
            $table->decimal('loan_admin_rate', 5, 2)->nullable();
            $table->decimal('loan_total_cost', 15, 2)->default(0);

            // Rekomendasi Costs
            $table->decimal('rekomendasi_loan_provision_cost', 15, 2)->default(0);
            $table->decimal('rekomendasi_loan_administration_cost', 15, 2)->default(0);
            $table->decimal('rekomendasi_loan_duty_stamp_cost', 15, 2)->default(0);
            $table->decimal('rekomendasi_loan_notary_public_cost', 15, 2)->default(0);
            $table->decimal('rekomendasi_loan_insurance_cost', 15, 2)->default(0);
            $table->decimal('rekomendasi_loan_other_cost', 15, 2)->default(0);

            // Proposed Installment details
            $table->decimal('rpc_ratio', 5, 2)->nullable();
            $table->decimal('installment_proposed_rate', 5, 2)->nullable();
            $table->integer('installment_proposed_term')->nullable();
            $table->decimal('installment_proposed_total', 15, 2)->default(0);
            $table->decimal('installment_proposed_interest', 15, 2)->default(0);
            $table->decimal('installment_proposed_principal', 15, 2)->default(0);
            $table->decimal('installment_proposed_amount', 15, 2)->default(0);

            // Balances & Financial Ratios
            $table->decimal('cash_bank_total_before', 15, 2)->default(0);
            $table->decimal('cash_bank_total_after', 15, 2)->default(0);
            $table->decimal('loan_rem_balance_before', 15, 2)->default(0);
            $table->decimal('loan_rem_balance_after', 15, 2)->default(0);

            $table->decimal('roi_percent', 8, 2)->default(0);
            $table->decimal('roe_percent', 8, 2)->default(0);
            $table->decimal('dscr', 8, 2)->default(0);
            $table->decimal('debt_to_income_ratio', 8, 2)->default(0);
            $table->decimal('net_profit_margin', 8, 2)->default(0);

            // Authoritative Calculated Fields (written by CashFlowStageService)
            $table->decimal('net_cash_flow', 15, 2)->nullable();
            $table->decimal('dsr', 6, 2)->nullable();
            $table->decimal('max_loan', 15, 2)->nullable();
            $table->decimal('proposed_installment', 15, 2)->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('evaluation_v2_cashflows');
    }
};
