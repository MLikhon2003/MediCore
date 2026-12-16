<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Doctor;
use App\Models\DoctorShift;
use App\Models\Invoice;
use App\Models\Patient;
use App\Models\User;
use App\Services\QueueService;
use App\Services\SerialBookingService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class OpdQueueAndConsultationTest extends TestCase
{
    use RefreshDatabase;

    public function test_walkin_creation_vitals_triage_skip_and_consultation_auto_invoice(): void
    {
        $dept = Department::create(['name' => 'Neurology', 'slug' => 'neuro-'.uniqid(), 'is_active' => true]);

        $receptionist = User::forceCreate([
            'name' => 'Receptionist',
            'email' => 'rec-'.uniqid().'@medicore.local',
            'password' => Hash::make('password'),
            'role' => User::ROLE_RECEPTIONIST,
            'is_active' => true,
        ]);

        $docUser = User::forceCreate([
            'name' => 'Dr. Neuro',
            'email' => 'neurodoc-'.uniqid().'@medicore.local',
            'password' => Hash::make('password'),
            'role' => User::ROLE_DOCTOR,
            'is_active' => true,
        ]);

        $doctor = Doctor::create([
            'user_id' => $docUser->id,
            'department_id' => $dept->id,
            'qualification' => 'MBBS, MD',
            'specialization' => 'Neurology',
            'registration_no' => 'REG-'.uniqid(),
            'consultation_fee_bdt' => 1400.00,
            'is_available' => true,
        ]);

        $today = Carbon::today()->toDateString();
        $shift = DoctorShift::create([
            'doctor_id' => $doctor->id,
            'day_of_week' => Carbon::today()->dayOfWeek,
            'shift_name' => 'Morning Shift',
            'start_time' => '09:00:00',
            'end_time' => '13:00:00',
            'default_patient_limit' => 20,
            'is_active' => true,
        ]);

        // Book online #01
        $onlineUser = User::forceCreate([
            'name' => 'Online Patient',
            'email' => 'online-'.uniqid().'@medicore.local',
            'password' => Hash::make('password'),
            'role' => User::ROLE_PATIENT,
            'is_active' => true,
        ]);
        $onlinePatient = Patient::forceCreate([
            'user_id' => $onlineUser->id,
            'patient_code' => 'PAT-2026-00050',
            'full_name' => 'Online Patient',
            'phone' => '01713333333',
            'date_of_birth' => '1991-01-01',
            'gender' => 'female',
        ]);

        $bookingService = app(SerialBookingService::class);
        $onlineAppt = $bookingService->bookSerial($onlinePatient, $doctor, $shift, $today, 'online');

        // Register walk-in #02 via Receptionist
        $queueService = app(QueueService::class);
        $walkIn = $queueService->registerWalkIn([
            'full_name' => 'Walk-In Patient',
            'phone' => '01714444444',
            'date_of_birth' => '1988-03-03',
            'gender' => 'male',
            'doctor_id' => $doctor->id,
            'doctor_shift_id' => $shift->id,
            'appointment_date' => $today,
            'reason_for_visit' => 'Severe headache',
        ]);

        $walkInAppt = $walkIn['appointment'];
        $this->assertSame(2, $walkInAppt->serial_number);
        $this->assertSame(6, strlen($walkIn['claim_code']));
        $this->assertNull($walkIn['patient']->user_id);

        // Reception checks in #02 with critical vitals (BP 185/122, Temp 39.6, SpO2 90)
        $this->actingAs($receptionist)
            ->post(route('receptionist.appointments.checkin', $walkInAppt), [
                'bp_systolic' => 185,
                'bp_diastolic' => 122,
                'pulse_bpm' => 112,
                'temperature_c' => 39.6,
                'spo2_percent' => 90,
                'weight_kg' => 70.0,
            ])
            ->assertRedirect();

        $walkInAppt->refresh();
        $this->assertSame('checked_in', $walkInAppt->status);
        $this->assertSame('critical', $walkInAppt->vital->triage_level);
        $this->assertNotEmpty($walkInAppt->vital->red_flags_json);

        // Doctor skips #01 -> queue_order moves past #02 while serial_number remains #01
        $this->actingAs($docUser)
            ->post(route('doctor.appointments.skip', $onlineAppt))
            ->assertRedirect();

        $onlineAppt->refresh();
        $this->assertSame(1, $onlineAppt->serial_number);
        $this->assertGreaterThan($walkInAppt->queue_order, $onlineAppt->queue_order);

        // Doctor completes consultation for #02 -> marks completed and auto-creates unpaid consultation invoice
        $this->actingAs($docUser)
            ->post(route('doctor.consultations.store', $walkInAppt), [
                'chief_complaint' => 'Acute headache with hypertensive spike',
                'history_of_illness' => 'Sudden onset 4 hours ago',
                'examination_findings' => 'Alert, oriented',
                'diagnosis' => 'Hypertensive urgency',
                'clinical_advice' => 'Monitor BP and urgent ECG',
                'ai_draft_used' => 0,
            ])
            ->assertRedirect();

        $walkInAppt->refresh();
        $this->assertSame('completed', $walkInAppt->status);

        $invoice = Invoice::where('appointment_id', $walkInAppt->id)->firstOrFail();
        $this->assertSame('unpaid', $invoice->status);
        $this->assertSame('1400.00', $invoice->total_bdt);
        $this->assertCount(1, $invoice->items);
        $this->assertSame('consultation', $invoice->items->first()->item_type);
    }
}
