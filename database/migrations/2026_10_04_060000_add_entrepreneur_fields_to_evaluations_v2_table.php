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
        Schema::table('evaluations_v2', function (Blueprint $table) {
            $table->string('business_detail_3_path')->nullable()->after('business_detail_2_path');
            $table->string('primary_income_source')->nullable()->after('customer_employment_status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('evaluations_v2', function (Blueprint $table) {
            $table->dropColumn(['business_detail_3_path', 'primary_income_source']);
        });
    }
};
