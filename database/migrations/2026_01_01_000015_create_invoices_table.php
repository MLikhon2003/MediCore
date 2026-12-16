<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_number', 20)->unique();
            $table->foreignId('patient_id')->constrained('patients')->restrictOnDelete();
            $table->foreignId('appointment_id')->nullable()->constrained('appointments')->restrictOnDelete();
            $table->foreignId('admission_id')->nullable()->constrained('admissions')->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->decimal('subtotal_bdt', 12, 2)->default(0);
            $table->decimal('discount_bdt', 12, 2)->default(0);
            $table->decimal('total_bdt', 12, 2)->default(0);
            $table->decimal('paid_bdt', 12, 2)->default(0);
            $table->char('display_currency_code', 3)->default('BDT');
            $table->decimal('exchange_rate_snapshot', 12, 6)->default(1.000000);
            $table->enum('status', ['unpaid', 'partial', 'paid', 'void'])->default('unpaid');
            $table->timestamps();

            $table->index(['patient_id', 'status'], 'inv_patient_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};
