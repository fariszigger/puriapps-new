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
        Schema::table('evaluations_v2', function (Blueprint $table) {
            if (!Schema::hasColumn('evaluations_v2', 'investment_plan_cost')) {
                $table->decimal('investment_plan_cost', 15, 2)->nullable()->after('seasonal_loan_repayment_source');
            }
            if (!Schema::hasColumn('evaluations_v2', 'investment_available_funds')) {
                $table->decimal('investment_available_funds', 15, 2)->nullable()->after('investment_plan_cost');
            }
            if (!Schema::hasColumn('evaluations_v2', 'investment_required_funds')) {
                $table->decimal('investment_required_funds', 15, 2)->nullable()->after('investment_available_funds');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('evaluations_v2', function (Blueprint $table) {
            $columnsToDrop = [];
            if (Schema::hasColumn('evaluations_v2', 'investment_plan_cost')) {
                $columnsToDrop[] = 'investment_plan_cost';
            }
            if (Schema::hasColumn('evaluations_v2', 'investment_available_funds')) {
                $columnsToDrop[] = 'investment_available_funds';
            }
            if (Schema::hasColumn('evaluations_v2', 'investment_required_funds')) {
                $columnsToDrop[] = 'investment_required_funds';
            }
            if (!empty($columnsToDrop)) {
                $table->dropColumn($columnsToDrop);
            }
        });
    }
};
