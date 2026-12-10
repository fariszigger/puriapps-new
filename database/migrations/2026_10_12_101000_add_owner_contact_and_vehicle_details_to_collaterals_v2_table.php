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
            $table->string('owner_phone', 50)->nullable()->after('owner_ktp');
            $table->text('owner_address')->nullable()->after('owner_phone');
            $table->string('vehicle_type', 100)->nullable()->after('vehicle_cc');
            $table->string('vehicle_ownership_status', 100)->nullable()->after('vehicle_type');
            $table->string('vehicle_current_user', 100)->nullable()->after('vehicle_ownership_status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('collaterals_v2', function (Blueprint $table) {
            $table->dropColumn([
                'owner_phone',
                'owner_address',
                'vehicle_type',
                'vehicle_ownership_status',
                'vehicle_current_user',
            ]);
        });
    }
};
