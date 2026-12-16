<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('doctor_shifts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('doctor_id')->constrained('doctors')->restrictOnDelete();
            $table->unsignedTinyInteger('day_of_week');
            $table->string('shift_name');
            $table->time('start_time');
            $table->time('end_time');
            $table->unsignedSmallInteger('default_patient_limit')->default(20);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['doctor_id', 'day_of_week', 'is_active'], 'ds_doc_day_active_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('doctor_shifts');
    }
};
