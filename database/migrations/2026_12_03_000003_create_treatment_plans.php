<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dental_treatment_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained()->cascadeOnDelete();
            $table->foreignId('dentist_id')->constrained()->restrictOnDelete();
            $table->foreignId('source_appointment_id')->nullable()->constrained('dental_appointments')->nullOnDelete();
            $table->foreignId('procedure_id')->constrained()->restrictOnDelete();
            $table->unsignedTinyInteger('tooth_number')->nullable();
            $table->decimal('estimated_cost', 10, 2);
            $table->text('treatment_notes')->nullable();
            $table->string('status', 30)->default('proposed')->index();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('scheduled_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('declined_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dental_treatment_plans');
    }
};
