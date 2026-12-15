<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('office_saving_products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('office_id')->constrained('offices')->cascadeOnDelete();
            $table->string('name');
            $table->timestamps();

            $table->unique(['office_id', 'name'], 'office_saving_products_unique');
        });

        Schema::dropIfExists('office_saving_reports');
        Schema::create('office_saving_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('office_id')->constrained('offices')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('product_name');
            $table->unsignedSmallInteger('year');
            $table->unsignedTinyInteger('month');
            $table->unsignedInteger('account_count')->default(0);
            $table->decimal('amount', 18, 2)->default(0);
            $table->timestamps();

            $table->unique(['office_id', 'user_id', 'product_name', 'year', 'month'], 'office_saving_reports_prod_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('office_saving_reports');
        Schema::dropIfExists('office_saving_products');
    }
};
