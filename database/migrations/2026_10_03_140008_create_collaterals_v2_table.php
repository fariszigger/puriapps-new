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
        Schema::create('collaterals_v2', function (Blueprint $table) {
            $table->id();
            $table->uuid('client_uuid')->nullable()->unique(); // idempotent offline sync from Flutter
            $table->string('type'); // certificate | vehicle | deposit
            $table->string('owner_name')->index();
            $table->string('owner_ktp')->nullable();

            // Ownership & Proof
            $table->string('proof_type')->nullable(); // SHM, SHGB, BPKB, etc.
            $table->string('proof_number')->nullable();
            $table->string('proof_number_2')->nullable(); // Surat Ukur
            $table->date('proof_date')->nullable();
            $table->string('allocation')->nullable(); // Peruntukan / Penggunaan

            // Survey Valuation
            $table->decimal('market_value', 15, 2)->nullable();
            $table->decimal('bank_value', 15, 2)->nullable();

            // Vehicle Specifics
            $table->string('vehicle_brand')->nullable();
            $table->string('vehicle_model')->nullable();
            $table->string('vehicle_plate_number')->nullable();
            $table->string('vehicle_year')->nullable();
            $table->string('vehicle_color')->nullable();
            $table->string('vehicle_frame_number')->nullable();
            $table->string('vehicle_engine_number')->nullable();
            $table->integer('vehicle_cc')->nullable();

            // Property / Certificate Specifics
            $table->text('property_address')->nullable();
            $table->decimal('property_surface_area', 10, 2)->nullable();
            $table->decimal('property_building_area', 10, 2)->nullable();
            $table->string('peruntukan_tanah')->nullable();
            $table->decimal('lebar_jalan', 8, 2)->nullable();
            $table->string('kondisi_bangunan')->nullable();
            $table->string('material_pondasi')->nullable();
            $table->string('material_tembok')->nullable();
            $table->string('material_atap')->nullable();
            $table->string('material_kusen')->nullable();
            $table->string('material_daun_pintu')->nullable();

            // Geolocation & Address
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->text('location_address')->nullable();
            $table->string('village')->nullable();
            $table->string('district')->nullable();
            $table->string('regency')->nullable();
            $table->string('province')->nullable();
            $table->decimal('path_distance', 10, 2)->nullable();
            $table->string('location_image')->nullable();

            // Tax Valuation
            $table->string('tax_approach_method')->nullable();
            $table->text('tax_valuation_sources')->nullable();
            $table->decimal('tax_average_source_value', 15, 2)->default(0);
            $table->decimal('value_according_to_rule', 15, 2)->default(0);
            $table->decimal('value_according_to_liquidation', 15, 2)->default(0);
            $table->decimal('tax_final_value', 15, 2)->default(0);
            $table->text('notes')->nullable();

            // Survey Metadata
            $table->foreignId('surveyed_by')->constrained('users');
            $table->date('survey_date');
            $table->string('status')->default('draft'); // draft | surveyed

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('collaterals_v2');
    }
};
