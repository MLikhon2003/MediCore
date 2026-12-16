<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admissions', function (Blueprint $table) {
            $table->id();
            $table->string('admission_code', 20)->unique();
            $table->foreignId('patient_id')->constrained('patients')->restrictOnDelete();
            $table->foreignId('admitting_doctor_id')->constrained('doctors')->restrictOnDelete();
            $table->foreignId('linked_appointment_id')->nullable()->constrained('appointments')->restrictOnDelete();
            $table->foreignId('current_bed_id')->nullable()->constrained('beds')->restrictOnDelete();
            $table->dateTime('admitted_at');
            $table->dateTime('discharged_at')->nullable();
            $table->enum('status', ['admitted', 'discharged'])->default('admitted')->index();
            $table->text('admission_reason');
            $table->text('discharge_summary')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admissions');
    }
};
