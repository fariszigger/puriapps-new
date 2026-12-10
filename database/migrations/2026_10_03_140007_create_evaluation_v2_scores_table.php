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
        Schema::create('evaluation_v2_scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('evaluation_v2_id')->constrained('evaluations_v2')->cascadeOnDelete();
            $table->string('component'); // character | capacity | capital | condition | collateral
            $table->decimal('score', 5, 2)->default(0);
            $table->decimal('weight', 5, 2)->default(0);
            $table->decimal('weighted_score', 5, 2)->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['evaluation_v2_id', 'component']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('evaluation_v2_scores');
    }
};
