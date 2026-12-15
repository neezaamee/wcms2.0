<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('medical_assessments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('medical_request_id')->unique()->constrained('medical_requests')->cascadeOnDelete();
            $table->string('certificate_number', 40)->nullable()->unique();
            $table->string('verification_code', 30)->unique();
            $table->string('vision_left', 20)->default('6/6');
            $table->string('vision_right', 20)->default('6/6');
            $table->boolean('glasses_required')->default(false);
            $table->enum('color_vision', ['normal', 'deficient'])->default('normal');
            $table->enum('hearing', ['normal', 'impaired'])->default('normal');
            $table->string('blood_pressure', 20)->nullable();
            $table->string('blood_group', 10)->nullable();
            $table->boolean('physical_deformity')->default(false);
            $table->text('remarks')->nullable();
            $table->foreignId('assessed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('assessed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('medical_assessments');
    }
};
