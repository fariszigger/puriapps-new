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
        Schema::create('evaluation_v2_balance_sheets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('evaluation_v2_id')->unique()->constrained('evaluations_v2')->cascadeOnDelete();

            // Neraca - Aktiva (Assets)
            $table->decimal('gold_before', 15, 2)->default(0);
            $table->decimal('gold_after', 15, 2)->default(0);
            $table->decimal('receivables_before', 15, 2)->default(0);
            $table->decimal('receivables_after', 15, 2)->default(0);
            $table->decimal('other_assets_before', 15, 2)->default(0);
            $table->decimal('other_assets_after', 15, 2)->default(0);

            $table->decimal('kas_usaha', 15, 2)->default(0);
            $table->decimal('piutang_usaha', 15, 2)->default(0);
            $table->decimal('persediaan', 15, 2)->default(0);

            // Neraca - Pasiva (Liabilities)
            $table->decimal('liab_third_party_before', 15, 2)->default(0);
            $table->decimal('liab_third_party_after', 15, 2)->default(0);
            $table->decimal('liab_bpr_before', 15, 2)->default(0);
            $table->decimal('liab_bpr_after', 15, 2)->default(0);
            $table->decimal('liab_other_before', 15, 2)->default(0);
            $table->decimal('liab_other_after', 15, 2)->default(0);

            $table->decimal('kewajiban_lancar', 15, 2)->default(0);
            $table->decimal('kewajiban_jangka_panjang', 15, 2)->default(0);

            // Neraca - Modal (Equity & Profit)
            $table->decimal('equity_own_before', 15, 2)->default(0);
            $table->decimal('equity_own_after', 15, 2)->default(0);
            $table->decimal('profit_current_before', 15, 2)->default(0);
            $table->decimal('profit_current_after', 15, 2)->default(0);
            $table->decimal('profit_past_before', 15, 2)->default(0);
            $table->decimal('profit_past_after', 15, 2)->default(0);

            $table->decimal('modal_usaha', 15, 2)->default(0);

            // Calculated Fields
            $table->decimal('total_assets', 15, 2)->nullable();
            $table->decimal('dar', 6, 2)->nullable();
            $table->decimal('der', 6, 2)->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('evaluation_v2_balance_sheets');
    }
};
