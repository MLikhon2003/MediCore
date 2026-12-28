<?php

namespace Tests\Feature;

use App\Models\AiInteraction;
use App\Models\Appointment;
use App\Models\AuditLog;
use App\Models\Department;
use App\Models\Doctor;
use App\Models\DoctorShift;
use App\Models\DoctorShiftCounter;
use App\Models\Patient;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminUserDeletionTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(string $role, string $email, string $name = 'Test User'): User
    {
        return User::forceCreate([
            'name' => $name,
            'email' => $email,
            'password' => 'SecretPass123!',
            'role' => $role,
            'is_active' => true,
        ]);
    }

    public function test_admin_dashboard_lists_all_user_roles_including_patients_with_delete_controls(): void
    {
        $admin = $this->createUser(User::ROLE_ADMIN, 'admin.main@medicore.local', 'Primary Admin');
        $patientUser = $this->createUser(User::ROLE_PATIENT, 'patient.list@medicore.local', 'Listed Patient');
        Patient::forceCreate([
            'user_id' => $patientUser->id,
            'patient_code' => 'PAT-2026-00901',
            'full_name' => 'Listed Patient',
            'phone' => '01799000901',
            'date_of_birth' => '1994-03-15',
            'gender' => 'female',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));

        $response->assertOk();
        $response->assertSee('User accounts');
        $response->assertSee('Listed Patient');
        $response->assertSee('PAT-2026-00901');
        $response->assertSee(route('admin.users.destroy', $patientUser));
    }

    public function test_admin_can_delete_another_admin_with_audit_ai_and_setting_references(): void
    {
        $primaryAdmin = $this->createUser(User::ROLE_ADMIN, 'admin.one@medicore.local', 'Admin One');
        $secondAdmin = $this->createUser(User::ROLE_ADMIN, 'admin.two@medicore.local', 'Admin Two');

        SystemSetting::setValue('groq_model_primary', 'qwen/qwen3.8-27b', $secondAdmin->id);
        AiInteraction::create([
            'user_id' => $secondAdmin->id,
            'role_context' => 'admin',
            'feature_type' => 'governance',
            'model_used' => 'qwen/qwen3.8-27b',
            'was_fallback' => false,
            'latency_ms' => 120,
        ]);
        DB::table('sessions')->insert([
            'id' => 'sess-second-admin-1',
            'user_id' => $secondAdmin->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'PHPUnit',
            'payload' => 'a:0:{}',
            'last_activity' => time(),
        ]);

        $response = $this->actingAs($primaryAdmin)
            ->delete(route('admin.users.destroy', $secondAdmin));

        $response->assertRedirect(route('admin.dashboard'));
        $response->assertSessionHas('status', 'Deleted user account Admin Two.');

        $this->assertDatabaseMissing('users', ['id' => $secondAdmin->id]);
        $this->assertDatabaseMissing('sessions', ['id' => 'sess-second-admin-1']);
        $this->assertDatabaseHas('system_settings', ['key' => 'groq_model_primary', 'updated_by' => null]);
        $this->assertDatabaseHas('ai_interactions', ['role_context' => 'admin', 'user_id' => null]);
        $this->assertTrue(AuditLog::where('action', 'deleted')->where('auditable_id', $secondAdmin->id)->exists());
    }

    public function test_admin_can_delete_doctor_with_unused_shifts_and_counters(): void
    {
        $admin = $this->createUser(User::ROLE_ADMIN, 'admin.docdel@medicore.local', 'Admin');
        $docUser = $this->createUser(User::ROLE_DOCTOR, 'doc.unused@medicore.local', 'Dr. Unused');
        $dept = Department::create([
            'name' => 'Cardiology',
            'slug' => 'cardiology',
            'is_active' => true,
        ]);
        $doctor = Doctor::create([
            'user_id' => $docUser->id,
            'department_id' => $dept->id,
            'qualification' => 'MBBS',
            'specialization' => 'Cardiology',
            'registration_no' => 'BMDC-DEL-101',
            'consultation_fee_bdt' => 1000,
            'is_available' => true,
        ]);
        $shift = DoctorShift::create([
            'doctor_id' => $doctor->id,
            'day_of_week' => now()->dayOfWeek,
            'shift_name' => 'Morning Shift',
            'start_time' => '09:00:00',
            'end_time' => '13:00:00',
            'default_patient_limit' => 20,
            'is_active' => true,
        ]);
        $counter = DoctorShiftCounter::create([
            'doctor_id' => $doctor->id,
            'doctor_shift_id' => $shift->id,
            'shift_date' => now()->toDateString(),
            'patient_limit' => 20,
            'last_issued_serial' => 0,
            'active_bookings_count' => 0,
            'status' => 'open',
        ]);

        $response = $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $docUser));

        $response->assertRedirect(route('admin.dashboard'));
        $response->assertSessionHas('status', 'Deleted user account Dr. Unused.');
        $this->assertDatabaseMissing('users', ['id' => $docUser->id]);
        $this->assertDatabaseMissing('doctors', ['id' => $doctor->id]);
        $this->assertDatabaseMissing('doctor_shifts', ['id' => $shift->id]);
        $this->assertDatabaseMissing('doctor_shift_counters', ['id' => $counter->id]);
    }

    public function test_admin_can_delete_patient_user_without_history_and_with_clinical_history(): void
    {
        $admin = $this->createUser(User::ROLE_ADMIN, 'admin.patdel@medicore.local', 'Admin');

        $emptyPatientUser = $this->createUser(User::ROLE_PATIENT, 'pat.empty@medicore.local', 'Empty Patient');
        $emptyPatient = Patient::forceCreate([
            'user_id' => $emptyPatientUser->id,
            'patient_code' => 'PAT-2026-00910',
            'full_name' => 'Empty Patient',
            'phone' => '01799000910',
            'date_of_birth' => '1995-01-01',
            'gender' => 'male',
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $emptyPatientUser))
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHas('status', 'Deleted user account Empty Patient.');

        $this->assertDatabaseMissing('users', ['id' => $emptyPatientUser->id]);
        $this->assertDatabaseMissing('patients', ['id' => $emptyPatient->id]);

        $dept = Department::create([
            'name' => 'Neurology',
            'slug' => 'neurology',
            'is_active' => true,
        ]);
        $docUser = $this->createUser(User::ROLE_DOCTOR, 'doc.hist@medicore.local', 'Dr. History');
        $doctor = Doctor::create([
            'user_id' => $docUser->id,
            'department_id' => $dept->id,
            'qualification' => 'MBBS',
            'specialization' => 'Neurology',
            'registration_no' => 'BMDC-DEL-202',
            'consultation_fee_bdt' => 1200,
            'is_available' => true,
        ]);
        $shift = DoctorShift::create([
            'doctor_id' => $doctor->id,
            'day_of_week' => now()->dayOfWeek,
            'shift_name' => 'Morning Shift',
            'start_time' => '09:00:00',
            'end_time' => '13:00:00',
            'default_patient_limit' => 20,
            'is_active' => true,
        ]);
        $counter = DoctorShiftCounter::create([
            'doctor_id' => $doctor->id,
            'doctor_shift_id' => $shift->id,
            'shift_date' => now()->toDateString(),
            'patient_limit' => 20,
            'last_issued_serial' => 1,
            'active_bookings_count' => 1,
            'status' => 'open',
        ]);

        $historyPatientUser = $this->createUser(User::ROLE_PATIENT, 'pat.hist@medicore.local', 'History Patient');
        $historyPatient = Patient::forceCreate([
            'user_id' => $historyPatientUser->id,
            'patient_code' => 'PAT-2026-00911',
            'full_name' => 'History Patient',
            'phone' => '01799000911',
            'date_of_birth' => '1993-04-04',
            'gender' => 'female',
        ]);
        $appointment = Appointment::create([
            'patient_id' => $historyPatient->id,
            'doctor_id' => $doctor->id,
            'doctor_shift_id' => $shift->id,
            'shift_counter_id' => $counter->id,
            'appointment_date' => now()->toDateString(),
            'serial_number' => 1,
            'queue_order' => 1,
            'booking_source' => 'online',
            'status' => 'booked',
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $historyPatientUser))
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHas('status', 'Deleted login account for History Patient (preserved medical/billing record PAT-2026-00911).');

        $this->assertDatabaseMissing('users', ['id' => $historyPatientUser->id]);
        $this->assertDatabaseHas('patients', ['id' => $historyPatient->id, 'user_id' => null]);
        $this->assertDatabaseHas('appointments', ['id' => $appointment->id, 'patient_id' => $historyPatient->id]);
    }

    public function test_admin_cannot_delete_doctor_with_immutable_clinical_records(): void
    {
        $admin = $this->createUser(User::ROLE_ADMIN, 'admin.block@medicore.local', 'Admin');
        $dept = Department::create([
            'name' => 'Orthopedics',
            'slug' => 'orthopedics',
            'is_active' => true,
        ]);
        $docUser = $this->createUser(User::ROLE_DOCTOR, 'doc.busy@medicore.local', 'Dr. Busy');
        $doctor = Doctor::create([
            'user_id' => $docUser->id,
            'department_id' => $dept->id,
            'qualification' => 'MBBS',
            'specialization' => 'Orthopedics',
            'registration_no' => 'BMDC-DEL-303',
            'consultation_fee_bdt' => 1500,
            'is_available' => true,
        ]);
        $shift = DoctorShift::create([
            'doctor_id' => $doctor->id,
            'day_of_week' => now()->dayOfWeek,
            'shift_name' => 'Morning Shift',
            'start_time' => '09:00:00',
            'end_time' => '13:00:00',
            'default_patient_limit' => 20,
            'is_active' => true,
        ]);
        $counter = DoctorShiftCounter::create([
            'doctor_id' => $doctor->id,
            'doctor_shift_id' => $shift->id,
            'shift_date' => now()->toDateString(),
            'patient_limit' => 20,
            'last_issued_serial' => 1,
            'active_bookings_count' => 1,
            'status' => 'open',
        ]);
        $patient = Patient::forceCreate([
            'patient_code' => 'PAT-2026-00920',
            'full_name' => 'Walkin Ref',
            'phone' => '01799000920',
            'date_of_birth' => '1990-01-01',
            'gender' => 'male',
        ]);
        Appointment::create([
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'doctor_shift_id' => $shift->id,
            'shift_counter_id' => $counter->id,
            'appointment_date' => now()->toDateString(),
            'serial_number' => 1,
            'queue_order' => 1,
            'booking_source' => 'walk_in',
            'status' => 'booked',
        ]);

        $response = $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $docUser));

        $response->assertRedirect(route('admin.dashboard'));
        $response->assertSessionHasErrors('user');
        $this->assertDatabaseHas('users', ['id' => $docUser->id]);
    }

    public function test_admin_cannot_delete_self_and_non_admins_or_guests_are_blocked(): void
    {
        $admin = $this->createUser(User::ROLE_ADMIN, 'admin.self@medicore.local', 'Self Admin');
        $reception = $this->createUser(User::ROLE_RECEPTIONIST, 'rec.sec@medicore.local', 'Reception');
        $patient = $this->createUser(User::ROLE_PATIENT, 'pat.sec@medicore.local', 'Patient');

        // Guest redirected to login
        $this->delete(route('admin.users.destroy', $patient))
            ->assertRedirect(route('login'));

        // Non-admin receives 403 Forbidden
        $this->actingAs($reception)
            ->delete(route('admin.users.destroy', $patient))
            ->assertForbidden();

        $this->actingAs($patient)
            ->delete(route('admin.users.destroy', $reception))
            ->assertForbidden();

        // Admin cannot delete self
        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $admin))
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHasErrors('user');

        $this->assertDatabaseHas('users', ['id' => $admin->id]);
        $this->assertDatabaseHas('users', ['id' => $patient->id]);
    }
}
