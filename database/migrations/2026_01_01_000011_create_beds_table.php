<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('beds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ward_id')->constrained('wards')->restrictOnDelete();
            $table->string('bed_number', 30);
            $table->enum('status', ['available', 'occupied', 'maintenance'])->default('available')->index();
            $table->unsignedBigInteger('current_admission_id')->nullable();
            $table->timestamps();

            $table->unique(['ward_id', 'bed_number'], 'bed_ward_number_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('beds');
    }
};
