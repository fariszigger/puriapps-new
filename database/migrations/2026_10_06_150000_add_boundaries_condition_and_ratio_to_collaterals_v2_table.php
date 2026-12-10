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
        Schema::table('collaterals_v2', function (Blueprint $table) {
            $table->decimal('liquidation_ratio', 5, 2)->nullable()->after('bank_value');
            $table->string('batas_utara')->nullable()->after('material_daun_pintu');
            $table->string('batas_selatan')->nullable()->after('batas_utara');
            $table->string('batas_timur')->nullable()->after('batas_selatan');
            $table->string('batas_barat')->nullable()->after('batas_timur');
            $table->text('collateral_condition')->nullable()->after('batas_barat');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('collaterals_v2', function (Blueprint $table) {
            $table->dropColumn([
                'liquidation_ratio',
                'batas_utara',
                'batas_selatan',
                'batas_timur',
                'batas_barat',
                'collateral_condition',
            ]);
        });
    }
};
