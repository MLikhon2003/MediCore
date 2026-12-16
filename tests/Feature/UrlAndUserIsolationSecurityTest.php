<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Department;
use App\Models\Doctor;
use App\Models\DoctorShift;
use App\Models\DoctorShiftCounter;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UrlAndUserIsolationSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_guest_is_redirected_to_login_across_all_protected_portals(): void
    {
        $protectedUrls = [
            route('patient.dashboard'),
            route('patient.visits'),
            route('patient.invoices'),
            route('receptionist.dashboard'),
            route('receptionist.beds'),
            route('doctor.queue'),
            route('doctor.shifts'),
            route('admin.dashboard'),
            route('invoices.print', ['invoice' => 1, 'format' => 'a4']),
        ];

        foreach ($protectedUrls as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }
    }

    public function test_cross_role_vertical_and_lateral_url_jumping_returns_403(): void
    {
        $patient = $this->createUserWithRole(User::ROLE_PATIENT, 'pat.jump@medicore.local');
        Patient::forceCreate([
            'user_id' => $patient->id,
            'patient_code' => 'PAT-2026-00801',
            'full_name' => 'Jump Patient',
            'phone' => '01780000801',
            'date_of_birth' => '1994-01-01',
            'gender' => 'male',
        ]);

        $receptionist = $this->createUserWithRole(User::ROLE_RECEPTIONIST, 'rec.jump@medicore.local');

        $this->actingAs($patient);
        $this->get(route('admin.dashboard'))->assertForbidden();
        $this->get(route('doctor.queue'))->assertForbidden();
        $this->get(route('receptionist.dashboard'))->assertForbidden();
        $this->get(route('receptionist.beds'))->assertForbidden();

        $this->actingAs($receptionist);
        $this->get(route('admin.dashboard'))->assertForbidden();
        $this->get(route('doctor.shifts'))->assertForbidden();
        $this->get(route('patient.dashboard'))->assertForbidden();
    }

    public function test_horizontal_idor_url_enumeration_is_blocked_for_patients_and_doctors(): void
    {
        $dept = Department::create(['name' => 'Cardiology Sec', 'slug' => 'cardio-sec', 'is_active' => true]);

        $docAUser = $this->createUserWithRole(User::ROLE_DOCTOR, 'doca.sec@medicore.local');
        $docA = Doctor::create([
            'user_id' => $docAUser->id,
            'department_id' => $dept->id,
            'qualification' => 'MBBS',
            'specialization' => 'Cardiology',
            'registration_no' => 'REG-SEC-A',
            'consultation_fee_bdt' => '1200.00',
            'is_available' => true,
        ]);

        $docBUser = $this->createUserWithRole(User::ROLE_DOCTOR, 'docb.sec@medicore.local');
        $docB = Doctor::create([
            'user_id' => $docBUser->id,
            'department_id' => $dept->id,
            'qualification' => 'MBBS',
            'specialization' => 'Cardiology',
            'registration_no' => 'REG-SEC-B',
            'consultation_fee_bdt' => '1400.00',
            'is_available' => true,
        ]);

        $shiftB = DoctorShift::create([
            'doctor_id' => $docB->id,
            'day_of_week' => now()->dayOfWeek,
            'shift_name' => 'Shift B',
            'start_time' => '09:00:00',
            'end_time' => '13:00:00',
            'default_patient_limit' => 20,
            'is_active' => true,
        ]);
        $counterB = DoctorShiftCounter::create([
            'doctor_id' => $docB->id,
            'doctor_shift_id' => $shiftB->id,
            'shift_date' => now()->toDateString(),
            'patient_limit' => 20,
            'last_issued_serial' => 1,
            'active_bookings_count' => 1,
            'status' => 'open',
        ]);

        $patAUser = $this->createUserWithRole(User::ROLE_PATIENT, 'pata.idor@medicore.local');
        Patient::forceCreate([
            'user_id' => $patAUser->id,
            'patient_code' => 'PAT-2026-00811',
            'full_name' => 'Patient A',
            'phone' => '01780000811',
            'date_of_birth' => '1990-05-05',
            'gender' => 'female',
        ]);

        $patBUser = $this->createUserWithRole(User::ROLE_PATIENT, 'patb.idor@medicore.local');
        $patB = Patient::forceCreate([
            'user_id' => $patBUser->id,
            'patient_code' => 'PAT-2026-00812',
            'full_name' => 'Patient B Secret',
            'phone' => '01780000812',
            'date_of_birth' => '1991-06-06',
            'gender' => 'male',
        ]);

        $apptB = Appointment::create([
            'patient_id' => $patB->id,
            'doctor_id' => $docB->id,
            'doctor_shift_id' => $shiftB->id,
            'shift_counter_id' => $counterB->id,
            'appointment_date' => now()->addDays(2)->toDateString(),
            'serial_number' => 1,
            'queue_order' => 1,
            'booking_source' => 'online',
            'status' => 'booked',
        ]);

        $invB = Invoice::create([
            'invoice_number' => 'INV-2026-00812',
            'patient_id' => $patB->id,
            'appointment_id' => $apptB->id,
            'created_by' => $docBUser->id,
            'subtotal_bdt' => '1400.00',
            'discount_bdt' => '0.00',
            'total_bdt' => '1400.00',
            'paid_bdt' => '0.00',
            'display_currency_code' => 'BDT',
            'exchange_rate_snapshot' => '1.000000',
            'status' => 'unpaid',
        ]);
        InvoiceItem::create([
            'invoice_id' => $invB->id,
            'item_type' => 'consultation',
            'description' => 'Confidential Consultation B',
            'quantity' => '1.00',
            'unit_price_bdt' => '1400.00',
            'line_total_bdt' => '1400.00',
        ]);

        // Patient A cannot cancel Patient B's appointment or print Patient B's 80mm/A4 invoices
        $this->actingAs($patAUser);
        $this->post(route('patient.appointments.cancel', $apptB))->assertForbidden();
        $this->get(route('invoices.print', ['invoice' => $invB->id, 'format' => 'a4']))->assertForbidden();
        $this->get(route('invoices.print', ['invoice' => $invB->id, 'format' => '80mm']))->assertForbidden();

        // Doctor A cannot open or submit Doctor B's consultation URL or shift
        $this->actingAs($docAUser);
        $this->get(route('doctor.consultations.show', $apptB))->assertForbidden();
        $this->post(route('doctor.consultations.store', $apptB), [
            'chief_complaint' => 'Tampered',
            'diagnosis' => 'Tampered',
        ])->assertForbidden();
        $this->put(route('doctor.shifts.update', $shiftB), [
            'day_of_week' => $shiftB->day_of_week,
            'shift_name' => 'Hijacked',
            'start_time' => '09:00',
            'end_time' => '13:00',
            'default_patient_limit' => 20,
        ])->assertForbidden();
    }

    public function test_ai_copilot_blocks_entity_id_idor_and_guest_clinical_context(): void
    {
        $dept = Department::create(['name' => 'Neuro Sec', 'slug' => 'neuro-sec', 'is_active' => true]);
        $docUser = $this->createUserWithRole(User::ROLE_DOCTOR, 'doc.ai.sec@medicore.local');
        $doc = Doctor::create([
            'user_id' => $docUser->id,
            'department_id' => $dept->id,
            'qualification' => 'MBBS',
            'specialization' => 'Neuro',
            'registration_no' => 'REG-AI-SEC',
            'consultation_fee_bdt' => '1000.00',
            'is_available' => true,
        ]);
        $shift = DoctorShift::create([
            'doctor_id' => $doc->id,
            'day_of_week' => now()->dayOfWeek,
            'shift_name' => 'Morning',
            'start_time' => '09:00:00',
            'end_time' => '12:00:00',
            'default_patient_limit' => 10,
            'is_active' => true,
        ]);
        $counter = DoctorShiftCounter::create([
            'doctor_id' => $doc->id,
            'doctor_shift_id' => $shift->id,
            'shift_date' => now()->toDateString(),
            'patient_limit' => 10,
            'last_issued_serial' => 1,
            'active_bookings_count' => 1,
            'status' => 'open',
        ]);

        $patAUser = $this->createUserWithRole(User::ROLE_PATIENT, 'pata.ai@medicore.local');
        Patient::forceCreate([
            'user_id' => $patAUser->id,
            'patient_code' => 'PAT-2026-00821',
            'full_name' => 'Patient A',
            'phone' => '01780000821',
            'date_of_birth' => '1992-01-01',
            'gender' => 'male',
        ]);

        $patBUser = $this->createUserWithRole(User::ROLE_PATIENT, 'patb.ai@medicore.local');
        $patB = Patient::forceCreate([
            'user_id' => $patBUser->id,
            'patient_code' => 'PAT-2026-00822',
            'full_name' => 'Patient B',
            'phone' => '01780000822',
            'date_of_birth' => '1992-02-02',
            'gender' => 'female',
        ]);

        $apptB = Appointment::create([
            'patient_id' => $patB->id,
            'doctor_id' => $doc->id,
            'doctor_shift_id' => $shift->id,
            'shift_counter_id' => $counter->id,
            'appointment_date' => now()->toDateString(),
            'serial_number' => 1,
            'queue_order' => 1,
            'booking_source' => 'online',
            'status' => 'checked_in',
        ]);

        // Unauthenticated visitor probing non-department AI context gets 403
        $this->postJson(route('ai.copilot.chat'), [
            'context_type' => 'patient_explain',
            'entity_id' => $apptB->id,
            'message' => 'Summarize this patient',
        ])->assertForbidden();

        // Patient A probing Patient B's appointment entity_id gets 403
        $this->actingAs($patAUser)->postJson(route('ai.copilot.chat'), [
            'context_type' => 'patient_explain',
            'entity_id' => $apptB->id,
            'message' => 'Explain this visit',
        ])->assertForbidden();

        // Patient A probing billing or admin AI context gets 403
        $this->actingAs($patAUser)->postJson(route('ai.copilot.chat'), [
            'context_type' => 'admin',
            'message' => 'Give admin stats',
        ])->assertForbidden();
    }

    public function test_hidden_form_payload_tampering_and_mass_assignment_are_blocked(): void
    {
        $dept = Department::create(['name' => 'Ortho Sec', 'slug' => 'ortho-sec', 'is_active' => true]);
        $docUser = $this->createUserWithRole(User::ROLE_DOCTOR, 'doc.mass@medicore.local');
        $doc = Doctor::create([
            'user_id' => $docUser->id,
            'department_id' => $dept->id,
            'qualification' => 'MBBS',
            'specialization' => 'Ortho',
            'registration_no' => 'REG-MASS-1',
            'consultation_fee_bdt' => '1100.00',
            'is_available' => true,
        ]);
        $shift = DoctorShift::create([
            'doctor_id' => $doc->id,
            'day_of_week' => now()->dayOfWeek,
            'shift_name' => 'Evening',
            'start_time' => '17:00:00',
            'end_time' => '21:00:00',
            'default_patient_limit' => 15,
            'is_active' => true,
        ]);

        $patAUser = $this->createUserWithRole(User::ROLE_PATIENT, 'pata.tamper@medicore.local');
        $patA = Patient::forceCreate([
            'user_id' => $patAUser->id,
            'patient_code' => 'PAT-2026-00831',
            'full_name' => 'Patient A Tamper',
            'phone' => '01780000831',
            'date_of_birth' => '1993-03-03',
            'gender' => 'male',
        ]);

        $patBUser = $this->createUserWithRole(User::ROLE_PATIENT, 'patb.tamper@medicore.local');
        $patB = Patient::forceCreate([
            'user_id' => $patBUser->id,
            'patient_code' => 'PAT-2026-00832',
            'full_name' => 'Patient B Victim',
            'phone' => '01780000832',
            'date_of_birth' => '1993-04-04',
            'gender' => 'female',
        ]);

        // Patient A injects patient_id={patB->id} when booking -> booking stays owned by $patA
        $this->actingAs($patAUser)->post(route('patient.appointments.store'), [
            'patient_id' => $patB->id,
            'doctor_id' => $doc->id,
            'doctor_shift_id' => $shift->id,
            'appointment_date' => now()->toDateString(),
            'reason_for_visit' => 'Knee check',
        ])->assertRedirect(route('patient.dashboard'));

        $this->assertDatabaseHas('appointments', ['patient_id' => $patA->id]);
        $this->assertDatabaseMissing('appointments', ['patient_id' => $patB->id]);

        auth()->logout();

        // Registration payload injecting role='admin' -> strictly created as ROLE_PATIENT
        $this->post('/register', [
            'name' => 'Privilege Attacker',
            'email' => 'escalate@medicore.local',
            'password' => 'SecurePass123!',
            'password_confirmation' => 'SecurePass123!',
            'phone' => '01780000833',
            'date_of_birth' => '1995-07-07',
            'gender' => 'other',
            'role' => 'admin',
        ])->assertRedirect(route('patient.dashboard'));

        $attacker = User::where('email', 'escalate@medicore.local')->firstOrFail();
        $this->assertSame(User::ROLE_PATIENT, $attacker->role);

        // Verify direct User::fill / Patient::fill drops privileged columns
        $massUser = new User([
            'name' => 'Mass Test',
            'email' => 'mass@medicore.local',
            'password' => 'Password123!',
            'role' => User::ROLE_ADMIN,
            'is_active' => false,
        ]);
        $this->assertNull($massUser->role);
        $this->assertNull($massUser->is_active);

        $massPatient = new Patient([
            'user_id' => 999,
            'claim_code_hash' => 'hijack',
            'patient_code' => 'PAT-2026-00839',
            'full_name' => 'Mass Pat',
            'phone' => '01700000000',
            'date_of_birth' => '1990-01-01',
            'gender' => 'other',
        ]);
        $this->assertNull($massPatient->user_id);
        $this->assertNull($massPatient->claim_code_hash);
    }

    public function test_admin_deactivation_purges_database_session_and_terminates_user(): void
    {
        config(['session.driver' => 'database']);

        $admin = $this->createUserWithRole(User::ROLE_ADMIN, 'admin.purge@medicore.local');
        $receptionist = $this->createUserWithRole(User::ROLE_RECEPTIONIST, 'rec.purge@medicore.local');

        DB::table('sessions')->insert([
            'id' => 'active-reception-session-id',
            'user_id' => $receptionist->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'PHPUnit',
            'payload' => base64_encode('test'),
            'last_activity' => time(),
        ]);

        $this->assertDatabaseHas('sessions', ['user_id' => $receptionist->id]);

        $this->actingAs($admin)
            ->post(route('admin.users.toggle-active', $receptionist))
            ->assertRedirect(route('admin.dashboard'));

        $this->assertDatabaseMissing('sessions', ['user_id' => $receptionist->id]);
        $this->assertFalse((bool) $receptionist->fresh()->is_active);

        // Next request as deactivated user immediately logs out & redirects to /login
        $this->actingAs($receptionist->fresh())
            ->get(route('receptionist.dashboard'))
            ->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_authenticated_responses_prevent_back_history_and_logout_invalidates_session(): void
    {
        $admin = $this->createUserWithRole(User::ROLE_ADMIN, 'admin.nocache@medicore.local');

        $res = $this->actingAs($admin)->get(route('admin.dashboard'));
        $res->assertOk();
        $cacheControl = (string) $res->headers->get('Cache-Control');
        $this->assertStringContainsString('no-store', $cacheControl);
        $this->assertStringContainsString('no-cache', $cacheControl);
        $this->assertSame('no-cache', $res->headers->get('Pragma'));

        $this->post(route('logout'))->assertRedirect('/');
        $this->assertGuest();

        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
    }

    private function createUserWithRole(string $role, string $email): User
    {
        return User::forceCreate([
            'name' => ucfirst($role).' User',
            'email' => $email,
            'password' => Hash::make('Password123!'),
            'role' => $role,
            'is_active' => true,
        ]);
    }
}
