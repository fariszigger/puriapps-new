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
            $table->decimal('biz_seasonal_total_before', 15, 2)->default(0)->after('cash_in_seasonal_after');
            $table->decimal('biz_seasonal_total_after', 15, 2)->default(0)->after('biz_seasonal_total_before');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('evaluation_v2_cashflows', function (Blueprint $table) {
            $table->dropColumn(['biz_seasonal_total_before', 'biz_seasonal_total_after']);
        });
    }
};
