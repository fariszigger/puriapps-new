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
        Schema::table('evaluation_v2_cashflows', function (Blueprint $table) {
            $table->decimal('cash_in_seasonal_before', 15, 2)->default(0)->after('cash_in_business_after');
            $table->decimal('cash_in_seasonal_after', 15, 2)->default(0)->after('cash_in_seasonal_before');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('evaluation_v2_cashflows', function (Blueprint $table) {
            $table->dropColumn(['cash_in_seasonal_before', 'cash_in_seasonal_after']);
        });
    }
};
