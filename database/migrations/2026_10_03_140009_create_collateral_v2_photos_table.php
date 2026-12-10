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
        Schema::create('collateral_v2_photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('collateral_v2_id')->constrained('collaterals_v2')->cascadeOnDelete();
            $table->uuid('client_uuid')->nullable()->unique(); // idempotent upload retry
            $table->string('kind'); // proof | property | vehicle | owner
            $table->string('path');
            $table->string('thumbnail_path')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('collateral_v2_photos');
    }
};
