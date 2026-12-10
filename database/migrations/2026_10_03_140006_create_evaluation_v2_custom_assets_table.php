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
        Schema::create('evaluation_v2_custom_assets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('evaluation_v2_id')->constrained('evaluations_v2')->cascadeOnDelete();
            $table->string('name');
            $table->string('type');
            $table->decimal('estimated_price', 15, 2)->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('evaluation_v2_custom_assets');
    }
};
