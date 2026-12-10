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
        Schema::table('evaluation_v2_balance_sheets', function (Blueprint $table) {
            $table->json('other_assets_details')->nullable()->after('other_assets_after');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('evaluation_v2_balance_sheets', function (Blueprint $table) {
            $table->dropColumn('other_assets_details');
        });
    }
};
