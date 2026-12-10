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
        Schema::create('evaluation_v2_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('evaluation_v2_id')->constrained('evaluations_v2')->cascadeOnDelete();
            $table->foreignId('reviewer_id')->constrained('users');
            $table->string('decision'); // sent | pulled_back | approved | rejected | returned | revoked
            $table->decimal('approved_amount', 15, 2)->nullable();
            $table->integer('approved_tenor')->nullable();
            $table->decimal('approved_interest_rate', 5, 2)->nullable();
            $table->string('rejection_reason')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('evaluation_v2_reviews');
    }
};
