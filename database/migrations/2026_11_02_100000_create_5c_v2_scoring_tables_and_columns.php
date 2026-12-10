<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Add v2 500-point scoring columns to evaluations_v2
        Schema::table('evaluations_v2', function (Blueprint $table) {
            if (!Schema::hasColumn('evaluations_v2', 'residence_years')) {
                $table->integer('residence_years')->nullable()->after('customer_dependents');
            }
            if (!Schema::hasColumn('evaluations_v2', 'customer_declared_income')) {
                $table->decimal('customer_declared_income', 15, 2)->nullable()->after('residence_years');
            }
            if (!Schema::hasColumn('evaluations_v2', 'slik_report_date')) {
                $table->date('slik_report_date')->nullable()->after('evaluation_date');
            }
            if (!Schema::hasColumn('evaluations_v2', 'scoring_references')) {
                $table->json('scoring_references')->nullable()->after('scoring_knockouts');
            }
            if (!Schema::hasColumn('evaluations_v2', 'scoring_attestations')) {
                $table->json('scoring_attestations')->nullable()->after('scoring_references');
            }
            if (!Schema::hasColumn('evaluations_v2', 'scoring_grade')) {
                $table->string('scoring_grade', 5)->nullable()->after('scoring_attestations');
            }
            if (!Schema::hasColumn('evaluations_v2', 'scoring_base_grade')) {
                $table->string('scoring_base_grade', 5)->nullable()->after('scoring_grade');
            }
            if (!Schema::hasColumn('evaluations_v2', 'scoring_points')) {
                $table->decimal('scoring_points', 6, 2)->default(0)->after('scoring_base_grade');
            }
            if (!Schema::hasColumn('evaluations_v2', 'scoring_percentage')) {
                $table->decimal('scoring_percentage', 5, 2)->default(0)->after('scoring_points');
            }
            if (!Schema::hasColumn('evaluations_v2', 'scoring_gates')) {
                $table->json('scoring_gates')->nullable()->after('scoring_percentage');
            }
        });

        // 2. Add historical repayment pattern columns to evaluation_v2_loans for CH2
        Schema::table('evaluation_v2_loans', function (Blueprint $table) {
            if (!Schema::hasColumn('evaluation_v2_loans', 'max_dpd_12m')) {
                $table->integer('max_dpd_12m')->default(0)->after('collectibility');
            }
            if (!Schema::hasColumn('evaluation_v2_loans', 'is_restructured')) {
                $table->boolean('is_restructured')->default(false)->after('max_dpd_12m');
            }
            if (!Schema::hasColumn('evaluation_v2_loans', 'has_writeoff_history')) {
                $table->boolean('has_writeoff_history')->default(false)->after('is_restructured');
            }
        });

        // 3. Scorecard versions table
        if (!Schema::hasTable('scorecard_versions')) {
            Schema::create('scorecard_versions', function (Blueprint $table) {
                $table->id();
                $table->string('version', 32)->unique();
                $table->date('effective_date');
                $table->json('config');
                $table->string('approval_reference')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        // 4. Committee-maintained Sector Outlook table (CO3 & Gate G2)
        if (!Schema::hasTable('sector_outlooks')) {
            Schema::create('sector_outlooks', function (Blueprint $table) {
                $table->id();
                $table->string('sector_code', 32)->nullable()->index();
                $table->string('sector_name')->index();
                $table->unsignedTinyInteger('rating')->default(3); // 1-5
                $table->boolean('is_prohibited')->default(false);
                $table->date('effective_date');
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }

        // 5. Committee-maintained Local Conditions table (CO4)
        if (!Schema::hasTable('local_conditions')) {
            Schema::create('local_conditions', function (Blueprint $table) {
                $table->id();
                $table->string('region_type', 32)->default('district'); // district, regency, commodity
                $table->string('region_name')->index();
                $table->unsignedTinyInteger('rating')->default(4); // 1-5
                $table->date('effective_date');
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }

        // 6. Per-evaluation parameter state & score audit table
        if (!Schema::hasTable('evaluation_score_parameters')) {
            Schema::create('evaluation_score_parameters', function (Blueprint $table) {
                $table->id();
                $table->foreignId('evaluation_v2_id')->constrained('evaluations_v2')->cascadeOnDelete();
                $table->string('code', 16);
                $table->string('state', 32)->default('missing'); // computed, missing, manual_required, overridden
                $table->unsignedTinyInteger('system_rating')->default(0);
                $table->unsignedTinyInteger('final_rating')->default(0);
                $table->decimal('max_points', 6, 2)->default(0);
                $table->decimal('points', 6, 2)->default(0);
                $table->json('source_fields')->nullable();
                $table->json('input_values')->nullable();
                $table->string('metric')->nullable();
                $table->timestamps();

                $table->unique(['evaluation_v2_id', 'code']);
            });
        }

        // 7. Maker-checker controlled overrides table
        if (!Schema::hasTable('evaluation_score_overrides')) {
            Schema::create('evaluation_score_overrides', function (Blueprint $table) {
                $table->id();
                $table->foreignId('evaluation_v2_id')->constrained('evaluations_v2')->cascadeOnDelete();
                $table->string('parameter_code', 16);
                $table->unsignedTinyInteger('old_rating');
                $table->unsignedTinyInteger('new_rating');
                $table->string('reason_code', 64);
                $table->text('justification');
                $table->string('evidence_link')->nullable();
                $table->foreignId('maker_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('checker_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('status', 24)->default('pending'); // pending, approved, rejected
                $table->text('checker_note')->nullable();
                $table->timestamp('decided_at')->nullable();
                $table->timestamps();

                $table->index(['evaluation_v2_id', 'parameter_code', 'status'], 'eval_score_ovr_idx');
            });
        }

        // 8. Immutable evaluation score snapshots table
        if (!Schema::hasTable('evaluation_score_snapshots')) {
            Schema::create('evaluation_score_snapshots', function (Blueprint $table) {
                $table->id();
                $table->foreignId('evaluation_v2_id')->constrained('evaluations_v2')->cascadeOnDelete();
                $table->string('scorecard_version', 32)->default('v2.0');
                $table->string('base_grade', 5);
                $table->string('final_grade', 5);
                $table->decimal('total_points', 6, 2);
                $table->decimal('percentage', 5, 2);
                $table->json('snapshot_data');
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('evaluation_score_snapshots');
        Schema::dropIfExists('evaluation_score_overrides');
        Schema::dropIfExists('evaluation_score_parameters');
        Schema::dropIfExists('local_conditions');
        Schema::dropIfExists('sector_outlooks');
        Schema::dropIfExists('scorecard_versions');

        Schema::table('evaluation_v2_loans', function (Blueprint $table) {
            $cols = array_filter(['max_dpd_12m', 'is_restructured', 'has_writeoff_history'], fn($c) => Schema::hasColumn('evaluation_v2_loans', $c));
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });

        Schema::table('evaluations_v2', function (Blueprint $table) {
            $cols = array_filter([
                'residence_years',
                'customer_declared_income',
                'slik_report_date',
                'scoring_references',
                'scoring_attestations',
                'scoring_grade',
                'scoring_base_grade',
                'scoring_points',
                'scoring_percentage',
                'scoring_gates',
            ], fn($c) => Schema::hasColumn('evaluations_v2', $c));
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};

