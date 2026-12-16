<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('doctor_shift_counters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('doctor_id')->constrained('doctors')->restrictOnDelete();
            $table->foreignId('doctor_shift_id')->constrained('doctor_shifts')->restrictOnDelete();
            $table->date('shift_date');
            $table->unsignedSmallInteger('patient_limit');
            $table->unsignedSmallInteger('last_issued_serial')->default(0);
            $table->unsignedSmallInteger('active_bookings_count')->default(0);
            $table->enum('status', ['open', 'closed', 'cancelled'])->default('open');
            $table->timestamps();

            $table->unique(['doctor_id', 'doctor_shift_id', 'shift_date'], 'dsc_doctor_shift_date_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('doctor_shift_counters');
    }
};
