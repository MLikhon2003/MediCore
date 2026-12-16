<?php

namespace Tests\Feature;

use App\Models\Admission;
use App\Models\AiInteraction;
use App\Models\Appointment;
use App\Models\AuditLog;
use App\Models\Bed;
use App\Models\Consultation;
use App\Models\Currency;
use App\Models\Department;
use App\Models\Doctor;
use App\Models\DoctorShift;
use App\Models\DoctorShiftCounter;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Patient;
use App\Models\PatientVital;
use App\Models\Payment;
use App\Models\SystemSetting;
use App\Models\User;
use App\Models\Ward;
use App\Models\WardStay;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DatabaseToFrontendParityTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_twenty_five_tables_exist_and_domain_tables_bind_to_blade_views(): void
    {
        $this->seed(DatabaseSeeder::class);

        $expectedTables = [
            'users',
            'departments',
            'doctors',
            'doctor_shifts',
            'doctor_shift_counters',
            'patients',
            'appointments',
            'patient_vitals',
            'consultations',
            'wards',
            'beds',
            'admissions',
            'ward_stays',
            'currencies',
            'invoices',
            'invoice_items',
            'payments',
            'ai_interactions',
            'system_settings',
            'audit_logs',
            'sessions',
            'cache',
            'cache_locks',
            'password_reset_tokens',
            'migrations',
        ];

        foreach ($expectedTables as $table) {
            $this->assertTrue(Schema::hasTable($table), "Expected table {$table} to exist.");
        }

        // Assert zero empty domain tables after seeding
        foreach (array_slice($expectedTables, 0, 20) as $domainTable) {
            $this->assertGreaterThan(
                0,
                DB::table($domainTable)->count(),
                "Expected seeded domain table {$domainTable} to have >= 1 row."
            );
        }

        // Resolve live DB records to verify end-to-end parity in rendered Blade HTML
        $department = Department::query()->where('is_active', true)->orderBy('id')->firstOrFail();
        $doctor = Doctor::with(['user', 'department'])->where('is_available', true)->orderBy('id')->firstOrFail();
        $doctorUser = User::findOrFail($doctor->user_id);
        $shift = DoctorShift::query()->where('doctor_id', $doctor->id)->where('is_active', true)->firstOrFail();
        $counter = DoctorShiftCounter::query()
            ->with(['doctor.shifts'])
            ->whereDate('shift_date', now()->toDateString())
            ->orderByDesc('id')
            ->firstOrFail();
        $patientUser = User::where('email', 'patient@medicore.local')->firstOrFail();
        $patient = Patient::where('user_id', $patientUser->id)->firstOrFail();
        $receptionUser = User::where('email', 'reception@medicore.local')->firstOrFail();
        $adminUser = User::where('email', 'admin@medicore.local')->firstOrFail();

        $doctorPortalUser = User::where('email', 'doctor@medicore.local')->firstOrFail();
        $doctorPortalDoctor = Doctor::where('user_id', $doctorPortalUser->id)->firstOrFail();
        $appointment = Appointment::with(['patient', 'doctor.user'])
            ->where('doctor_id', $doctorPortalDoctor->id)
            ->orderBy('id')
            ->firstOrFail();
        $vital = PatientVital::query()->where('patient_id', $patient->id)->firstOrFail();
        $consultation = Consultation::query()->where('patient_id', $patient->id)->firstOrFail();

        $ward = Ward::query()->with('beds')->orderBy('id')->firstOrFail();
        $bed = Bed::query()->orderBy('id')->firstOrFail();
        $admission = Admission::with(['patient', 'wardStays.ward'])->firstOrFail();
        $wardStay = WardStay::with(['ward', 'bed'])->where('billed_days', '>', 0)->firstOrFail();

        $usdCurrency = Currency::where('code', 'USD')->firstOrFail();
        $paidInvoice = Invoice::with(['items', 'payments'])->where('status', 'paid')->firstOrFail();
        $invoiceItem = InvoiceItem::where('invoice_id', $paidInvoice->id)->firstOrFail();
        $payment = Payment::where('invoice_id', $paidInvoice->id)->firstOrFail();

        $aiInteraction = AiInteraction::query()->orderByDesc('id')->firstOrFail();
        $settingPrimary = SystemSetting::getValue('groq_model_primary');
        $auditLog = AuditLog::query()->orderByDesc('id')->firstOrFail();

        // 1. Public Home (/) -> departments, doctors, users, currencies
        $homeHtml = $this->get(route('home'))->assertOk()->getContent();
        $this->assertStringContainsString(e($department->name), $homeHtml);
        $this->assertStringContainsString(e($doctor->user->name), $homeHtml);
        $this->assertStringContainsString($usdCurrency->code, $homeHtml);

        // 2. Public Doctor Directory (/doctors) -> doctors, departments, doctor_shifts, doctor_shift_counters, currencies
        $counterShift = $counter->doctor?->shifts?->firstWhere('id', $counter->doctor_shift_id);
        $expectedRemainingOnCounter = max(0, $counter->patient_limit - $counter->active_bookings_count);
        $directoryHtml = $this->get(route('doctors.index', [
            'currency' => $usdCurrency->code,
            'date' => $counter->shift_date->toDateString(),
            'day' => $counterShift?->day_of_week,
        ]))->assertOk()->getContent();
        $this->assertStringContainsString(e($doctor->user->name), $directoryHtml);
        $this->assertStringContainsString(e($department->name), $directoryHtml);
        $this->assertStringContainsString(e($shift->shift_name), $directoryHtml);
        $this->assertStringContainsString($usdCurrency->code, $directoryHtml);
        if ($counterShift) {
            $this->assertStringContainsString("{$expectedRemainingOnCounter} left", $directoryHtml);
        }

        // 3. Patient Portal (/patient/dashboard, /patient/visits, /patient/invoices)
        $this->actingAs($patientUser);
        $patientDashboardHtml = $this->get(route('patient.dashboard'))->assertOk()->getContent();
        $this->assertStringContainsString($patient->patient_code, $patientDashboardHtml);
        $this->assertStringContainsString($patient->phone, $patientDashboardHtml);

        $patientVisitsHtml = $this->get(route('patient.visits'))->assertOk()->getContent();
        $this->assertStringContainsString("{$vital->bp_systolic}/{$vital->bp_diastolic}", $patientVisitsHtml);
        $this->assertStringContainsString(e($consultation->diagnosis), $patientVisitsHtml);

        $patientInvoicesHtml = $this->get(route('patient.invoices'))->assertOk()->getContent();
        $this->assertStringContainsString($paidInvoice->invoice_number, $patientInvoicesHtml);
        $this->assertStringContainsString(e($invoiceItem->description), $patientInvoicesHtml);
        $this->assertStringContainsString($payment->reference_no, $patientInvoicesHtml);

        // 4. Print Views (/invoices/{id}/print?format=80mm & ?format=a4)
        $print80Html = $this->get(route('invoices.print', ['invoice' => $paidInvoice->id, 'format' => '80mm']))
            ->assertOk()
            ->getContent();
        $this->assertStringContainsString($paidInvoice->invoice_number, $print80Html);
        $this->assertStringContainsString(e($invoiceItem->description), $print80Html);
        $this->assertStringContainsString($payment->reference_no, $print80Html);

        $printA4Html = $this->get(route('invoices.print', ['invoice' => $paidInvoice->id, 'format' => 'a4']))
            ->assertOk()
            ->getContent();
        $this->assertStringContainsString($paidInvoice->invoice_number, $printA4Html);
        $this->assertStringContainsString(e($consultation->diagnosis), $printA4Html);
        $this->assertStringContainsString($payment->reference_no, $printA4Html);

        // 5. Receptionist Portal (/receptionist/dashboard, /receptionist/beds, /receptionist/invoices/{id})
        $this->actingAs($receptionUser);
        $recDashHtml = $this->get(route('receptionist.dashboard'))->assertOk()->getContent();
        $this->assertStringContainsString($appointment->formattedSerial(), $recDashHtml);
        $this->assertStringContainsString(e($appointment->patient->full_name), $recDashHtml);

        $recBedsHtml = $this->get(route('receptionist.beds'))->assertOk()->getContent();
        $this->assertStringContainsString(e($ward->name), $recBedsHtml);
        $this->assertStringContainsString($bed->bed_number, $recBedsHtml);
        $this->assertStringContainsString($admission->admission_code, $recBedsHtml);
        $this->assertStringContainsString("{$wardStay->billed_days}d billed", $recBedsHtml);

        $recInvoiceHtml = $this->get(route('receptionist.invoices.show', $paidInvoice))->assertOk()->getContent();
        $this->assertStringContainsString($paidInvoice->invoice_number, $recInvoiceHtml);
        $this->assertStringContainsString(e($invoiceItem->description), $recInvoiceHtml);
        $this->assertStringContainsString($payment->reference_no, $recInvoiceHtml);

        $unpaidInvoice = Invoice::where('status', 'unpaid')->firstOrFail();
        $unpaidInvoiceHtml = $this->get(route('receptionist.invoices.show', $unpaidInvoice))->assertOk()->getContent();
        $this->assertStringContainsString($usdCurrency->code, $unpaidInvoiceHtml);

        // 6. Doctor Portal (/doctor/queue, /doctor/consultations/{id}, /doctor/shifts)
        $this->actingAs($doctorPortalUser);
        $docQueueHtml = $this->get(route('doctor.queue'))->assertOk()->getContent();
        $this->assertStringContainsString($appointment->formattedSerial(), $docQueueHtml);
        $this->assertStringContainsString(e($appointment->patient->full_name), $docQueueHtml);

        $docConsultHtml = $this->get(route('doctor.consultations.show', $appointment))->assertOk()->getContent();
        $this->assertStringContainsString($appointment->patient->patient_code, $docConsultHtml);

        $docShiftsHtml = $this->get(route('doctor.shifts'))->assertOk()->getContent();
        $this->assertStringContainsString(e($shift->shift_name), $docShiftsHtml);

        // 7. Admin Portal (/admin/dashboard) -> users, departments, doctors, wards, beds, currencies, ai_interactions, system_settings, audit_logs
        $this->actingAs($adminUser);
        $adminHtml = $this->get(route('admin.dashboard'))->assertOk()->getContent();
        $this->assertStringContainsString(e($doctorUser->name), $adminHtml);
        $this->assertStringContainsString(e($department->name), $adminHtml);
        $this->assertStringContainsString(e($ward->name), $adminHtml);
        $this->assertStringContainsString($bed->bed_number, $adminHtml);
        $this->assertStringContainsString($usdCurrency->code, $adminHtml);
        $this->assertStringContainsString(e($aiInteraction->model_used), $adminHtml);
        $this->assertStringContainsString((string) $settingPrimary, $adminHtml);
        $this->assertStringContainsStringIgnoringCase(e($auditLog->action), $adminHtml);

        // 8. AI Copilot Endpoint -> writes to ai_interactions
        $beforeAiCount = AiInteraction::count();
        $this->postJson(route('ai.copilot.chat'), [
            'context_type' => 'department',
            'message' => 'Which department handles migraines?',
        ])->assertOk()->assertJsonStructure(['reply', 'model', 'disclaimer']);
        $this->assertSame($beforeAiCount + 1, AiInteraction::count());

        // 9. Infrastructure tables verification (sessions, cache, cache_locks, password_reset_tokens, migrations)
        $this->assertGreaterThanOrEqual(20, DB::table('migrations')->count());

        Cache::store('database')->put('parity_probe_key', 'verified', 60);
        $this->assertGreaterThan(0, DB::table('cache')->count());

        $lock = Cache::store('database')->lock('parity_probe_lock', 10);
        $this->assertTrue($lock->get());
        $this->assertGreaterThan(0, DB::table('cache_locks')->count());
        $lock->release();

        DB::table('password_reset_tokens')->insert([
            'email' => 'reset-probe@medicore.local',
            'token' => 'probe-token-hash',
            'created_at' => now(),
        ]);
        $this->assertGreaterThan(0, DB::table('password_reset_tokens')->count());
        DB::table('password_reset_tokens')->where('email', 'reset-probe@medicore.local')->delete();

        config(['session.driver' => 'database']);
        $this->get(route('home'))->assertOk();
        $this->assertGreaterThan(0, DB::table('sessions')->count());
    }

    public function test_views_render_cleanly_when_domain_tables_are_empty(): void
    {
        $admin = User::forceCreate([
            'name' => 'Empty State Admin',
            'email' => 'empty.admin@medicore.local',
            'password' => 'SecretPass123!',
            'role' => User::ROLE_ADMIN,
            'is_active' => true,
        ]);

        $this->get(route('home'))->assertOk();
        $this->get(route('doctors.index'))->assertOk();

        $this->actingAs($admin);
        $this->get(route('admin.dashboard'))->assertOk();
        $this->get(route('receptionist.dashboard'))->assertOk();
        $this->get(route('receptionist.beds'))->assertOk();
    }
}
