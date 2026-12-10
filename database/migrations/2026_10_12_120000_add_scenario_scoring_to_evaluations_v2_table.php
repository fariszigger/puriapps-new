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
            $table->string('scoring_profile')->nullable()->after('final_score');
            $table->json('scoring_answers')->nullable()->after('scoring_profile');
            $table->json('scoring_knockouts')->nullable()->after('scoring_answers');
            $table->tinyInteger('scoring_version')->default(2)->after('scoring_knockouts');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('evaluations_v2', function (Blueprint $table) {
            $table->dropColumn([
                'scoring_profile',
                'scoring_answers',
                'scoring_knockouts',
                'scoring_version',
            ]);
        });
    }
};
