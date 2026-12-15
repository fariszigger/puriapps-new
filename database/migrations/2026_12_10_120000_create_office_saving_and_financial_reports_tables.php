<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('office_saving_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('office_id')->constrained('offices')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedSmallInteger('year');
            $table->unsignedTinyInteger('month');
            $table->unsignedInteger('saving_count')->default(0);
            $table->decimal('saving_amount', 18, 2)->default(0);
            $table->unsignedInteger('deposit_count')->default(0);
            $table->decimal('deposit_amount', 18, 2)->default(0);
            $table->timestamps();

            $table->unique(['office_id', 'user_id', 'year', 'month'], 'office_saving_reports_unique');
        });

        Schema::create('office_financial_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('office_id')->constrained('offices')->cascadeOnDelete();
            $table->string('category'); // 'revenue' or 'cost'
            $table->unsignedSmallInteger('year');
            $table->unsignedTinyInteger('month');
            $table->string('item_name');
            $table->decimal('amount', 18, 2)->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('office_financial_reports');
        Schema::dropIfExists('office_saving_reports');
    }
};
