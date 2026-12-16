<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appointments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained('patients')->restrictOnDelete();
            $table->foreignId('doctor_id')->constrained('doctors')->restrictOnDelete();
            $table->foreignId('doctor_shift_id')->constrained('doctor_shifts')->restrictOnDelete();
            $table->foreignId('shift_counter_id')->constrained('doctor_shift_counters')->restrictOnDelete();
            $table->date('appointment_date');
            $table->unsignedSmallInteger('serial_number');
            $table->unsignedInteger('queue_order');
            $table->enum('booking_source', ['online', 'walk_in']);
            $table->enum('status', ['booked', 'checked_in', 'in_consultation', 'completed', 'cancelled', 'no_show'])
                ->default('booked');
            $table->text('reason_for_visit')->nullable();
            $table->timestamp('checked_in_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();

            $table->unique(['shift_counter_id', 'serial_number'], 'appt_counter_serial_unique');
            $table->index(['doctor_id', 'appointment_date', 'status', 'queue_order'], 'appt_queue_idx');
            $table->index(['patient_id', 'appointment_date'], 'appt_patient_date_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appointments');
    }
};
