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
        Schema::create('evaluations_v2', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete(); // Account Officer
            $table->string('application_id')->unique();
            $table->string('office_branch')->default('Kantor Pusat');
            $table->date('evaluation_date');

            // Loan Parameters
            $table->string('loan_type')->nullable(); // Pinjaman Angsuran / Musiman
            $table->decimal('loan_amount', 15, 2)->nullable();
            $table->integer('loan_term_months')->nullable();
            $table->decimal('loan_interest_rate', 5, 2)->nullable(); // stored as percent (e.g. 12.00 = 12%)
            $table->string('loan_scheme')->nullable();
            $table->text('loan_purpose')->nullable();
            $table->string('seasonal_loan_repayment_source')->nullable();

            // Old Loan Info (if any)
            $table->string('old_loan_type')->nullable();
            $table->decimal('old_loan_amount', 15, 2)->nullable();
            $table->integer('old_loan_term_months')->nullable();
            $table->decimal('old_loan_interest_rate', 5, 2)->nullable();
            $table->text('old_loan_purpose')->nullable();
            $table->string('old_seasonal_loan_repayment_source')->nullable();

            // Customer Info Snapshot
            $table->string('customer_type')->default('Lama'); // Lama / Baru
            $table->string('customer_status')->default('Wirausaha'); // Wirausaha / Karyawan / Profesional
            $table->text('customer_profile')->nullable();
            $table->integer('customer_dependents')->nullable();
            $table->string('economic_sector')->nullable();
            $table->string('economic_sector_code')->nullable();
            $table->string('non_bank_third_party')->nullable();
            $table->string('non_bank_third_party_code')->nullable();

            // Employee / Professional Specific
            $table->string('customer_employment_status')->nullable();
            $table->string('customer_employee_status')->nullable();
            $table->string('customer_company_sector')->nullable();
            $table->string('customer_company_employee_count')->nullable();
            $table->string('customer_company_salary_frequency')->nullable();
            $table->date('customer_company_payday')->nullable();
            $table->string('customer_company_name')->nullable();
            $table->text('customer_company_address')->nullable();
            $table->string('customer_company_phone')->nullable();
            $table->string('customer_company_position')->nullable();
            $table->string('customer_company_years')->nullable();

            // Business / Entrepreneurship Specific
            $table->string('customer_entrepreneurship_status')->nullable();
            $table->string('customer_entreprenuership_type')->nullable();
            $table->string('customer_entreprenuership_name')->nullable();
            $table->string('customer_entreprenuership_legality')->nullable();
            $table->string('customer_entreprenuership_ownership')->nullable();
            $table->integer('customer_entreprenuership_year')->nullable();
            $table->string('customer_entreprenuership_tax_id')->nullable();
            $table->string('customer_entreprenuership_legality_id')->nullable();
            $table->string('customer_entreprenuership_legality_register_id')->nullable();
            $table->text('customer_entreprenuership_description')->nullable();
            $table->string('customer_entreprenuership_products')->nullable();
            $table->string('customer_entreprenuership_place_status')->nullable();
            $table->string('customer_entreprenuership_phone')->nullable();
            $table->string('customer_entreprenuership_employee_count')->nullable();

            // Business Geolocation & Address
            $table->string('business_latitude')->nullable();
            $table->string('business_longitude')->nullable();
            $table->string('business_village')->nullable();
            $table->string('business_district')->nullable();
            $table->string('business_regency')->nullable();
            $table->string('business_province')->nullable();
            $table->decimal('path_distance', 8, 2)->nullable();

            // Photos / Images
            $table->string('business_legality_path')->nullable();
            $table->string('business_detail_1_path')->nullable();
            $table->string('business_detail_2_path')->nullable();
            $table->string('business_location_image_path')->nullable();

            // Document Checklist
            $table->json('document_checklist')->nullable();

            // 5C Scoring Summary Fields
            $table->integer('char_credit_bureau')->default(0);
            $table->integer('char_info_consistency')->default(0);
            $table->integer('char_relationship')->default(0);
            $table->integer('char_stability')->default(0);
            $table->integer('char_reputation')->default(0);
            $table->decimal('char_total_score', 5, 2)->default(0);

            $table->integer('cap_rpc')->default(0);
            $table->integer('cap_lama_usaha')->default(0);
            $table->integer('cap_usia')->default(0);
            $table->integer('cap_pengelolaan')->default(0);
            $table->decimal('cap_total_score', 5, 2)->default(0);

            $table->integer('capital_dar')->default(0);
            $table->integer('capital_der')->default(0);
            $table->decimal('capital_total_score', 5, 2)->default(0);

            $table->integer('cond_lokasi')->default(0);
            $table->integer('cond_profit')->default(0);
            $table->integer('cond_dscr')->default(0);
            $table->decimal('condition_total_score', 5, 2)->default(0);

            $table->integer('col_kepemilikan')->default(0);
            $table->integer('col_peruntukan')->default(0);
            $table->integer('col_lebar_jalan')->default(0);
            $table->integer('col_coverage')->default(0);
            $table->integer('col_marketable')->default(0);
            $table->decimal('col_total_score', 5, 2)->default(0);

            $table->decimal('final_score', 4, 2)->default(0);

            // Stage Tracking
            $table->json('stage_completed_at')->nullable();
            $table->json('stage_warnings')->nullable();
            $table->json('stage_summaries')->nullable();

            // Status & Submission
            $table->string('approval_status')->default('draft')->index();
            $table->timestamp('submitted_at')->nullable();
            $table->json('submitted_snapshot')->nullable();

            // Decision
            $table->text('approval_note')->nullable();
            $table->decimal('approved_amount', 15, 2)->nullable();
            $table->integer('approved_tenor')->nullable();
            $table->decimal('approved_interest_rate', 5, 2)->nullable();
            $table->foreignId('approval_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->string('rejection_reason')->nullable();

            // Renewal
            $table->foreignId('renewed_from_id')->nullable()->constrained('evaluations_v2')->nullOnDelete();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['user_id', 'approval_status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('evaluations_v2');
    }
};
