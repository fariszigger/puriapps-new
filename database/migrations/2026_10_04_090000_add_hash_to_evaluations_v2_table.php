<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('evaluations_v2', function (Blueprint $table) {
            $table->string('hash', 32)->nullable()->unique()->after('id');
        });

        // Populate unique hash for existing evaluations
        $evaluations = DB::table('evaluations_v2')->select('id')->get();
        foreach ($evaluations as $e) {
            do {
                $hash = strtolower(Str::random(12));
            } while (DB::table('evaluations_v2')->where('hash', $hash)->exists());

            DB::table('evaluations_v2')->where('id', $e->id)->update(['hash' => $hash]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('evaluations_v2', function (Blueprint $table) {
            $table->dropColumn('hash');
        });
    }
};
