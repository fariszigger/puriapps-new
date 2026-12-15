<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('office_ao_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('office_id')->constrained('offices')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedSmallInteger('year');
            $table->unsignedTinyInteger('month');
            $table->unsignedInteger('customer_count')->default(0);
            $table->decimal('bakidebet', 18, 2)->default(0);
            $table->decimal('npl_amount', 18, 2)->default(0);
            $table->timestamps();

            $table->unique(['office_id', 'user_id', 'year', 'month'], 'office_ao_reports_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('office_ao_reports');
    }
};
