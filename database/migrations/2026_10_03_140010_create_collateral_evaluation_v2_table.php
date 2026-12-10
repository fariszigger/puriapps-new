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
        Schema::create('collateral_evaluation_v2', function (Blueprint $table) {
            $table->foreignId('evaluation_v2_id')->constrained('evaluations_v2')->cascadeOnDelete();
            $table->foreignId('collateral_v2_id')->constrained('collaterals_v2')->cascadeOnDelete();
            $table->decimal('market_value', 15, 2)->nullable();
            $table->decimal('bank_value', 15, 2)->nullable();
            $table->timestamps();

            $table->primary(['evaluation_v2_id', 'collateral_v2_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('collateral_evaluation_v2');
    }
};
