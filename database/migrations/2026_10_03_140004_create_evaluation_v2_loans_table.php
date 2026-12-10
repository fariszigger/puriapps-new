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
        Schema::create('evaluation_v2_loans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('evaluation_v2_id')->constrained('evaluations_v2')->cascadeOnDelete();
            $table->string('bank_name');
            $table->decimal('original_amount', 15, 2)->default(0);
            $table->decimal('outstanding_balance', 15, 2)->default(0);
            $table->string('collectibility')->default('Lancar');
            $table->decimal('interest_rate', 5, 2)->default(0);
            $table->string('interest_method')->nullable()->default('Flat');
            $table->integer('term_months')->default(0);
            $table->date('realization_date')->nullable();
            $table->date('maturity_date')->nullable();
            $table->decimal('installment_amount', 15, 2)->default(0);
            $table->boolean('is_verified')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('evaluation_v2_loans');
    }
};
