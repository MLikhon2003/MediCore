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
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RoleDashboardExactDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_five_role_dashboards_render_exact_database_kpis_sums_and_rows(): void
    {
        $today = now()->toDateString();
        $todayDow = now()->dayOfWeek;

        // 1. Users (admin, receptionist, doctor, patient)
        $adminUser = User::forceCreate([
            'name' => 'Amina Admin Exact',
            'email' => 'exact.admin@medicore.local',
            'password' => Hash::make('Password123!'),
            'role' => User::ROLE_ADMIN,
            'is_active' => true,
        ]);

        $receptionUser = User::forceCreate([
            'name' => 'Rafiq Reception Exact',
            'email' => 'exact.reception@medicore.local',
            'password' => Hash::make('Password123!'),
            'role' => User::ROLE_RECEPTIONIST,
            'is_active' => true,
        ]);

        $docUser = User::forceCreate([
            'name' => 'Dr. Zainab Exact',
            'email' => 'exact.doctor@medicore.local',
            'password' => Hash::make('Password123!'),
            'role' => User::ROLE_DOCTOR,
            'is_active' => true,
        ]);

        $patientUser = User::forceCreate([
            'name' => 'Nabil Patient Exact',
            'email' => 'exact.patient@medicore.local',
            'password' => Hash::make('Password123!'),
            'role' => User::ROLE_PATIENT,
            'is_active' => true,
        ]);

        // 2. Departments & Doctors & Shifts & Counters
        $department = Department::create([
            'name' => 'Pulmonology Exact',
            'slug' => 'pulmonology-exact',
            'description' => 'Respiratory and bronchial diagnostic unit.',
            'is_active' => true,
        ]);

        $doctor = Doctor::create([
            'user_id' => $docUser->id,
            'department_id' => $department->id,
            'qualification' => 'MBBS, MD (Chest)',
            'specialization' => 'Respiratory Medicine',
            'registration_no' => 'BMDC-EXACT-7771',
            'consultation_fee_bdt' => '1850.00',
            'is_available' => true,
        ]);

        $shift = DoctorShift::create([
            'doctor_id' => $doctor->id,
            'day_of_week' => $todayDow,
            'shift_name' => 'Exact Afternoon Clinic',
            'start_time' => '14:00:00',
            'end_time' => '18:00:00',
            'default_patient_limit' => 15,
            'is_active' => true,
        ]);

        $counter = DoctorShiftCounter::create([
            'doctor_id' => $doctor->id,
            'doctor_shift_id' => $shift->id,
            'shift_date' => $today,
            'patient_limit' => 15,
            'last_issued_serial' => 2,
            'active_bookings_count' => 2,
            'status' => 'open',
        ]);

        // 3. Currencies
        Currency::create([
            'code' => 'BDT',
            'symbol' => '৳',
            'name' => 'Bangladeshi Taka',
            'rate_from_bdt' => '1.000000',
            'is_primary' => true,
            'is_active' => true,
        ]);
        Currency::create([
            'code' => 'USD',
            'symbol' => '$',
            'name' => 'US Dollar',
            'rate_from_bdt' => '0.010000',
            'is_primary' => false,
            'is_active' => true,
        ]);

        // 4. Patients (1 online, 1 walk-in)
        $onlinePatient = Patient::forceCreate([
            'user_id' => $patientUser->id,
            'patient_code' => 'PAT-2026-00901',
            'full_name' => 'Nabil Patient Exact',
            'phone' => '01799000901',
            'date_of_birth' => '1991-04-12',
            'gender' => 'male',
            'blood_group' => 'AB+',
            'allergies_text' => 'Aspirin severe sensitivity',
            'chronic_conditions_text' => 'Moderate persistent asthma',
        ]);

        $walkInPatient = Patient::forceCreate([
            'user_id' => null,
            'patient_code' => 'PAT-2026-00902',
            'claim_code_hash' => Hash::make('EXACT9'),
            'full_name' => 'Sadia WalkIn Exact',
            'phone' => '01799000902',
            'date_of_birth' => '1989-09-20',
            'gender' => 'female',
            'blood_group' => 'O-',
            'allergies_text' => 'None',
        ]);

        // 5. Appointments, Vitals, Consultations
        $checkedInAppt = Appointment::create([
            'patient_id' => $onlinePatient->id,
            'doctor_id' => $doctor->id,
            'doctor_shift_id' => $shift->id,
            'shift_counter_id' => $counter->id,
            'appointment_date' => $today,
            'serial_number' => 1,
            'queue_order' => 1,
            'booking_source' => 'online',
            'status' => 'checked_in',
            'reason_for_visit' => 'Seasonal wheezing evaluation',
            'checked_in_at' => now()->subMinutes(15),
        ]);

        PatientVital::create([
            'appointment_id' => $checkedInAppt->id,
            'patient_id' => $onlinePatient->id,
            'recorded_by' => $receptionUser->id,
            'bp_systolic' => 132,
            'bp_diastolic' => 84,
            'pulse_bpm' => 88,
            'temperature_c' => '37.4',
            'spo2_percent' => 95,
            'weight_kg' => '71.25',
            'triage_level' => 'urgent',
            'red_flags_json' => ['Mild dyspnea threshold'],
        ]);

        $completedAppt = Appointment::create([
            'patient_id' => $walkInPatient->id,
            'doctor_id' => $doctor->id,
            'doctor_shift_id' => $shift->id,
            'shift_counter_id' => $counter->id,
            'appointment_date' => $today,
            'serial_number' => 2,
            'queue_order' => 2,
            'booking_source' => 'walk_in',
            'status' => 'completed',
            'reason_for_visit' => 'Spirometry follow-up',
            'checked_in_at' => now()->subHours(2),
            'completed_at' => now()->subHour(),
        ]);

        PatientVital::create([
            'appointment_id' => $completedAppt->id,
            'patient_id' => $walkInPatient->id,
            'recorded_by' => $receptionUser->id,
            'bp_systolic' => 120,
            'bp_diastolic' => 78,
            'pulse_bpm' => 74,
            'temperature_c' => '36.7',
            'spo2_percent' => 99,
            'weight_kg' => '58.00',
            'triage_level' => 'normal',
            'red_flags_json' => [],
        ]);

        $pastCompletedForOnline = Appointment::create([
            'patient_id' => $onlinePatient->id,
            'doctor_id' => $doctor->id,
            'doctor_shift_id' => $shift->id,
            'shift_counter_id' => $counter->id,
            'appointment_date' => now()->subDays(14)->toDateString(),
            'serial_number' => 9,
            'queue_order' => 9,
            'booking_source' => 'online',
            'status' => 'completed',
            'reason_for_visit' => 'Baseline spirometry',
            'checked_in_at' => now()->subDays(14),
            'completed_at' => now()->subDays(14)->addMinutes(30),
        ]);

        PatientVital::create([
            'appointment_id' => $pastCompletedForOnline->id,
            'patient_id' => $onlinePatient->id,
            'recorded_by' => $receptionUser->id,
            'bp_systolic' => 126,
            'bp_diastolic' => 80,
            'pulse_bpm' => 79,
            'temperature_c' => '36.8',
            'spo2_percent' => 97,
            'weight_kg' => '71.00',
            'triage_level' => 'normal',
            'red_flags_json' => [],
        ]);

        Consultation::create([
            'appointment_id' => $pastCompletedForOnline->id,
            'doctor_id' => $doctor->id,
            'patient_id' => $onlinePatient->id,
            'chief_complaint' => 'Morning cough for 3 weeks',
            'history_of_illness' => 'Triggered by dust exposure and cold air.',
            'examination_findings' => 'Scattered bilateral expiratory wheeze.',
            'diagnosis' => 'Allergic bronchial hyperreactivity',
            'clinical_advice' => 'Daily budesonide inhaler and peak flow diary.',
            'follow_up_date' => now()->addDays(21)->toDateString(),
            'ai_draft_used' => true,
        ]);

        // 6. Wards, Beds, Admissions, WardStays (linked to $onlinePatient so Patient Dashboard shows it too)
        $ward = Ward::create([
            'name' => 'Pulmonary Step-Down Ward',
            'ward_type' => 'semi_private',
            'daily_rate_bdt' => '3400.00',
            'floor_label' => '3rd Floor East',
            'is_active' => true,
        ]);

        $bedOccupied = Bed::create([
            'ward_id' => $ward->id,
            'bed_number' => 'PSD-301',
            'status' => 'occupied',
        ]);

        $bedFree = Bed::create([
            'ward_id' => $ward->id,
            'bed_number' => 'PSD-302',
            'status' => 'available',
        ]);

        $admission = Admission::create([
            'admission_code' => 'ADM-2026-00901',
            'patient_id' => $onlinePatient->id,
            'admitting_doctor_id' => $doctor->id,
            'current_bed_id' => $bedOccupied->id,
            'admitted_at' => now()->subDays(1),
            'status' => 'admitted',
            'admission_reason' => 'Nebulization monitoring overnight',
        ]);

        $bedOccupied->update(['current_admission_id' => $admission->id]);

        WardStay::create([
            'admission_id' => $admission->id,
            'ward_id' => $ward->id,
            'bed_id' => $bedOccupied->id,
            'started_at' => now()->subDays(1),
            'ended_at' => null,
            'daily_rate_bdt_snapshot' => '3400.00',
            'billed_days' => 0,
        ]);

        // 7. Invoices, InvoiceItems, Payments (paid invoice on past visit + unpaid invoice on walk-in)
        $paidInvoice = Invoice::create([
            'invoice_number' => 'INV-2026-00901',
            'patient_id' => $onlinePatient->id,
            'appointment_id' => $pastCompletedForOnline->id,
            'created_by' => $receptionUser->id,
            'subtotal_bdt' => '2000.00',
            'discount_bdt' => '150.00',
            'total_bdt' => '1850.00',
            'paid_bdt' => '1850.00',
            'display_currency_code' => 'BDT',
            'exchange_rate_snapshot' => '1.000000',
            'status' => 'paid',
        ]);

        InvoiceItem::create([
            'invoice_id' => $paidInvoice->id,
            'item_type' => 'consultation',
            'description' => 'Pulmonology Specialist Consult EXACT',
            'quantity' => '1.00',
            'unit_price_bdt' => '2000.00',
            'line_total_bdt' => '2000.00',
        ]);

        Payment::create([
            'invoice_id' => $paidInvoice->id,
            'received_by' => $receptionUser->id,
            'amount_bdt' => '1850.00',
            'paid_currency_code' => 'BDT',
            'paid_amount_foreign' => '1850.00',
            'payment_method' => 'mobile_banking',
            'reference_no' => 'BKASH-EXACT-901',
            'paid_at' => now(), // Paid today so Receptionist today_collections_bdt == 1850.00
        ]);

        $unpaidInvoice = Invoice::create([
            'invoice_number' => 'INV-2026-00902',
            'patient_id' => $walkInPatient->id,
            'appointment_id' => $completedAppt->id,
            'created_by' => $receptionUser->id,
            'subtotal_bdt' => '1850.00',
            'discount_bdt' => '0.00',
            'total_bdt' => '1850.00',
            'paid_bdt' => '500.00',
            'display_currency_code' => 'BDT',
            'exchange_rate_snapshot' => '1.000000',
            'status' => 'partial',
        ]);

        Payment::create([
            'invoice_id' => $unpaidInvoice->id,
            'received_by' => $receptionUser->id,
            'amount_bdt' => '500.00',
            'paid_currency_code' => 'BDT',
            'paid_amount_foreign' => '500.00',
            'payment_method' => 'cash',
            'reference_no' => 'CASH-EXACT-902',
            'paid_at' => now()->subDays(2), // Paid 2 days ago (included in Admin total, excluded from today's Receptionist KPI)
        ]);

        // 8. SystemSettings & AiInteractions
        SystemSetting::setValue('groq_model_primary', 'llama-3.3-70b-versatile', $adminUser->id);
        SystemSetting::setValue('groq_model_fallback', 'llama-3.1-8b-instant', $adminUser->id);
        SystemSetting::setValue('groq_enabled', '1', $adminUser->id);

        AiInteraction::create([
            'user_id' => $docUser->id,
            'role_context' => 'doctor',
            'feature_type' => 'soap',
            'model_used' => 'llama-3.3-70b-versatile',
            'latency_ms' => 412,
            'prompt_tokens' => 210,
            'completion_tokens' => 110,
            'accepted_by_user' => true,
            'was_fallback' => false,
        ]);

        // === ASSERT 1: PUBLIC PORTAL ===
        $homeHtml = $this->get(route('home'))->assertOk()->getContent();
        $this->assertStringContainsString('Pulmonology Exact', $homeHtml);
        $this->assertStringContainsString('1 specialists', $homeHtml);
        $this->assertStringContainsString('Dr. Zainab Exact', $homeHtml);

        $dirHtml = $this->get(route('doctors.index', ['currency' => 'USD', 'date' => $today]))->assertOk()->getContent();
        $this->assertStringContainsString('Pulmonology Exact (1)', $dirHtml);
        $this->assertStringContainsString('BMDC-EXACT-7771', $dirHtml);
        $this->assertStringContainsString('Exact Afternoon Clinic', $dirHtml);
        $this->assertStringContainsString('13 left', $dirHtml);
        $this->assertStringContainsString('$18.50 USD', $dirHtml); // 1850.00 * 0.010000

        // === ASSERT 2: PATIENT PORTAL ===
        $this->actingAs($patientUser);
        $patDash = $this->get(route('patient.dashboard'))->assertOk()->getContent();
        $this->assertStringContainsString('PAT-2026-00901', $patDash);
        $this->assertStringContainsString('1991-04-12', $patDash);
        $this->assertStringContainsString('AB+', $patDash);
        $this->assertStringContainsString('Aspirin severe sensitivity', $patDash);
        $this->assertStringContainsString('Moderate persistent asthma', $patDash);
        $this->assertStringContainsString('ADM-2026-00901', $patDash);
        $this->assertStringContainsString('PSD-301', $patDash);

        $patVisits = $this->get(route('patient.visits'))->assertOk()->getContent();
        $this->assertStringContainsString('71.00 kg', $patVisits);
        $this->assertStringContainsString('Mild dyspnea threshold', $patVisits);
        $this->assertStringContainsString('Triggered by dust exposure and cold air.', $patVisits);
        $this->assertStringContainsString('Scattered bilateral expiratory wheeze.', $patVisits);
        $this->assertStringContainsString('Allergic bronchial hyperreactivity', $patVisits);

        $patInvoices = $this->get(route('patient.invoices'))->assertOk()->getContent();
        $this->assertStringContainsString('INV-2026-00901', $patInvoices);
        $this->assertStringContainsString('2,000.00', $patInvoices);
        $this->assertStringContainsString('150.00', $patInvoices);
        $this->assertStringContainsString('BKASH-EXACT-901', $patInvoices);

        // === ASSERT 3: RECEPTIONIST PORTAL ===
        $this->actingAs($receptionUser);
        $recDash = $this->get(route('receptionist.dashboard', ['date' => $today]))->assertOk()->getContent();
        // Today collections MUST come from Payment::whereDate('paid_at', $today) == 1850.00 (NOT 2350.00)
        $this->assertStringContainsString('৳1,850.00', $recDash);
        $this->assertStringContainsString('INV-2026-00902', $recDash);
        $this->assertStringContainsString('Sadia WalkIn Exact', $recDash);

        $recBeds = $this->get(route('receptionist.beds'))->assertOk()->getContent();
        $this->assertStringContainsString('Pulmonary Step-Down Ward', $recBeds);
        $this->assertStringContainsString('Dr. Zainab Exact', $recBeds);
        $this->assertStringContainsString('ADM-2026-00901', $recBeds);

        $recInv = $this->get(route('receptionist.invoices.show', $paidInvoice))->assertOk()->getContent();
        $this->assertStringContainsString('Pulmonology Specialist Consult EXACT', $recInv);
        $this->assertStringContainsString('BKASH-EXACT-901', $recInv);

        // === ASSERT 4: DOCTOR PORTAL ===
        $this->actingAs($docUser);
        $docQueue = $this->get(route('doctor.queue', ['date' => $today]))->assertOk()->getContent();
        $this->assertStringContainsString('BMDC-EXACT-7771', $docQueue);
        $this->assertStringContainsString('1,850.00 BDT', $docQueue);
        $this->assertStringContainsString('Aspirin severe sensitivity', $docQueue);
        $this->assertStringContainsString('Exact Afternoon Clinic', $docQueue);

        $docConsult = $this->get(route('doctor.consultations.show', $checkedInAppt))->assertOk()->getContent();
        $this->assertStringContainsString('Moderate persistent asthma', $docConsult);
        $this->assertStringContainsString('Allergic bronchial hyperreactivity', $docConsult);
        $this->assertStringContainsString('126/80', $docConsult);

        $docShifts = $this->get(route('doctor.shifts'))->assertOk()->getContent();
        $this->assertStringContainsString('Exact Afternoon Clinic', $docShifts);
        $this->assertStringContainsString('Today: 2/15 booked (Last #02)', $docShifts);

        // === ASSERT 5: ADMIN PORTAL ===
        $this->actingAs($adminUser);
        $adminHtml = $this->get(route('admin.dashboard'))->assertOk()->getContent();
        $this->assertStringContainsString('3 / 3', $adminHtml); // 3 active / 3 total staff
        $this->assertStringContainsString('1 / 1', $adminHtml); // 1 online / 1 walk-in patient
        $this->assertStringContainsString('2 appts &bull; 1/2 beds', $adminHtml);
        $this->assertStringContainsString('৳2,350.00 / ৳1,350.00', $adminHtml); // total payments 1850+500=2350, unpaid (1850-1850)+(1850-500)=1350
        $this->assertStringContainsString('BMDC-EXACT-7771', $adminHtml);
        $this->assertStringContainsString('Semi private', $adminHtml);
        $this->assertStringContainsString("Adm #{$admission->id}", $adminHtml);
        $this->assertStringContainsString('412 ms', $adminHtml);
        $this->assertGreaterThan(0, AuditLog::count());
        $this->assertStringContainsString('127.0.0.1', $adminHtml);
        $this->assertStringContainsString('Active status:', $adminHtml);
        $this->assertStringNotContainsString('"is_active":', $adminHtml);
    }
}
