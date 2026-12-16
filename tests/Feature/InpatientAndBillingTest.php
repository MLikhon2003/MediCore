<?php

namespace Tests\Feature;

use App\Models\Bed;
use App\Models\Currency;
use App\Models\Department;
use App\Models\Doctor;
use App\Models\Invoice;
use App\Models\Patient;
use App\Models\User;
use App\Models\Ward;
use App\Services\InpatientBillingService;
use App\Services\InvoiceService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class InpatientAndBillingTest extends TestCase
{
    use RefreshDatabase;

    public function test_ipd_noon_cutoff_ward_transfer_and_discharge_invoice_segments(): void
    {
        $receptionist = User::forceCreate([
            'name' => 'Reception',
            'email' => 'rec-ipd@medicore.local',
            'password' => Hash::make('password'),
            'role' => User::ROLE_RECEPTIONIST,
            'is_active' => true,
        ]);

        $dept = Department::create(['name' => 'Cardiology', 'slug' => 'cardio-ipd', 'is_active' => true]);
        $docUser = User::forceCreate([
            'name' => 'Dr. IPD',
            'email' => 'doc-ipd@medicore.local',
            'password' => Hash::make('password'),
            'role' => User::ROLE_DOCTOR,
            'is_active' => true,
        ]);
        $doctor = Doctor::create([
            'user_id' => $docUser->id,
            'department_id' => $dept->id,
            'qualification' => 'MBBS',
            'specialization' => 'Cardiology',
            'registration_no' => 'REG-IPD-1',
            'consultation_fee_bdt' => 1500.00,
            'is_available' => true,
        ]);
        $patient = Patient::forceCreate([
            'patient_code' => 'PAT-2026-00501',
            'full_name' => 'IPD Patient',
            'phone' => '01715555555',
            'date_of_birth' => '1980-01-01',
            'gender' => 'male',
        ]);

        $generalWard = Ward::create(['name' => 'General', 'ward_type' => 'general', 'daily_rate_bdt' => 1500.00, 'floor_label' => '2F']);
        $icuWard = Ward::create(['name' => 'ICU', 'ward_type' => 'icu', 'daily_rate_bdt' => 8000.00, 'floor_label' => '5F']);
        $genBed = Bed::create(['ward_id' => $generalWard->id, 'bed_number' => 'GW-01', 'status' => 'available']);
        $icuBed = Bed::create(['ward_id' => $icuWard->id, 'bed_number' => 'ICU-01', 'status' => 'available']);

        $ipd = app(InpatientBillingService::class);

        // Admit Dec 8 10:00 AM -> Transfer Dec 9 14:00 PM (crosses Dec 8 12:00 PM & Dec 9 12:00 PM => 2 days @ 1,500 = 3,000)
        $admission = $ipd->admitPatient($patient, $doctor, $genBed, 'Observation', Carbon::parse('2026-12-08 10:00:00', 'Asia/Dhaka'));
        $this->assertSame('occupied', $genBed->fresh()->status);

        $ipd->transferWard($admission, $icuBed, Carbon::parse('2026-12-09 14:00:00', 'Asia/Dhaka'));
        $this->assertSame('available', $genBed->fresh()->status);
        $this->assertSame('occupied', $icuBed->fresh()->status);

        // Discharge Dec 10 14:00 PM (crosses Dec 10 12:00 PM => 1 day @ 8,000 = 8,000; total = 11,000 BDT)
        $invoice = $ipd->dischargePatient($admission, $receptionist, 'Stable', Carbon::parse('2026-12-10 14:00:00', 'Asia/Dhaka'));

        $this->assertSame('available', $icuBed->fresh()->status);
        $this->assertSame('discharged', $admission->fresh()->status);
        $this->assertSame('11000.00', $invoice->total_bdt);
        $this->assertCount(2, $invoice->items);
    }

    public function test_multicurrency_discount_cap_and_paid_invoice_immutability(): void
    {
        Currency::create(['code' => 'BDT', 'symbol' => '৳', 'name' => 'BDT', 'rate_from_bdt' => '1.000000', 'is_primary' => true, 'is_active' => true]);
        Currency::create(['code' => 'USD', 'symbol' => '$', 'name' => 'USD', 'rate_from_bdt' => '0.008400', 'is_primary' => false, 'is_active' => true]);

        $receptionist = User::forceCreate(['name' => 'Rec', 'email' => 'rec-bill@medicore.local', 'password' => Hash::make('password'), 'role' => User::ROLE_RECEPTIONIST, 'is_active' => true]);
        $patient = Patient::forceCreate(['patient_code' => 'PAT-2026-00502', 'full_name' => 'Billing Patient', 'phone' => '01716666666', 'date_of_birth' => '1985-02-02', 'gender' => 'female']);

        $invoice = Invoice::create([
            'invoice_number' => 'INV-2026-00999',
            'patient_id' => $patient->id,
            'created_by' => $receptionist->id,
            'subtotal_bdt' => '0.00',
            'discount_bdt' => '0.00',
            'total_bdt' => '0.00',
            'paid_bdt' => '0.00',
            'display_currency_code' => 'BDT',
            'exchange_rate_snapshot' => '1.000000',
            'status' => 'unpaid',
        ]);

        $billing = app(InvoiceService::class);
        $invoice = $billing->addLineItem($invoice, 'service', 'Echocardiogram', 1, '10000.00');
        $this->assertSame('10000.00', $invoice->total_bdt);

        // Receptionist discount > 500 BDT cap (10% of 10,000 is 1,000 > 500 max) must fail
        try {
            $billing->applyDiscount($invoice, '600.00', $receptionist);
            $this->fail('Expected ValidationException for discount exceeding 500 BDT cap.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('discount_bdt', $e->errors());
        }

        $invoice = $billing->applyDiscount($invoice, '500.00', $receptionist);
        $this->assertSame('9500.00', $invoice->total_bdt);

        // Pay in USD: 9500 * 0.0084 = 79.80 USD
        $usdTotal = $billing->convertFromBdt('9500.00', '0.008400');
        $this->assertSame('79.80', $usdTotal);

        $billing->recordPayment($invoice, '79.80', 'USD', 'card', $receptionist, 'TXN-USD-1');
        $invoice->refresh();
        $this->assertSame('paid', $invoice->status);
        $this->assertSame('USD', $invoice->display_currency_code);

        // Paid invoice is strictly immutable
        $this->expectException(HttpException::class);
        $billing->addLineItem($invoice, 'service', 'Extra Lab', 1, '500.00');
    }
}
