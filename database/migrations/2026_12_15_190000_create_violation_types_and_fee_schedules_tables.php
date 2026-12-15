<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('violation_types', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('title');
            $table->enum('vehicle_type', ['car', 'bike', 'other'])->default('car')->index();
            $table->decimal('fine_amount', 10, 2);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('fee_schedules', function (Blueprint $table) {
            $table->id();
            $table->string('head_type', 40)->index();
            $table->string('label');
            $table->decimal('amount', 10, 2);
            $table->date('effective_from');
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fee_schedules');
        Schema::dropIfExists('violation_types');
    }
};
