<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Doctor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StaffRegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_renders_staff_registration_link(): void
    {
        $response = $this->get(route('login'));

        $response->assertOk();
        $response->assertSee('Staff registration');
        $response->assertSee(route('register.staff'));
        $this->assertSame(1, substr_count($response->getContent(), 'Create patient account'));
    }

    public function test_staff_registration_page_lists_only_non_patient_roles(): void
    {
        $department = Department::create([
            'name' => 'Cardiology',
            'slug' => 'cardiology',
            'is_active' => true,
        ]);

        $response = $this->get(route('register.staff'));

        $response->assertOk();
        $response->assertSee('Staff registration');
        $response->assertSee('value="doctor"', false);
        $response->assertSee('value="receptionist"', false);
        $response->assertSee('value="admin"', false);
        $response->assertDontSee('value="patient"', false);
        $response->assertSee($department->name);
    }

    public function test_doctor_staff_registration_creates_user_and_linked_doctor_profile(): void
    {
        $department = Department::create([
            'name' => 'Cardiology',
            'slug' => 'cardiology',
            'is_active' => true,
        ]);

        $response = $this->post(route('register.staff.store'), [
            'role' => 'doctor',
            'name' => 'Dr. Rafiqul Islam',
            'email' => 'rafiq.doctor@medicore.local',
            'password' => 'StaffPass123!',
            'password_confirmation' => 'StaffPass123!',
            'department_id' => $department->id,
            'qualification' => 'MBBS, FCPS',
            'specialization' => 'Interventional Cardiology',
            'registration_no' => 'BMDC-A-99001',
            'consultation_fee_bdt' => '1500.00',
        ]);

        $response->assertRedirect(route('doctor.queue'));
        $this->assertAuthenticated();

        $user = User::where('email', 'rafiq.doctor@medicore.local')->firstOrFail();
        $this->assertSame(User::ROLE_DOCTOR, $user->role);
        $this->assertTrue($user->is_active);

        $doctor = Doctor::where('user_id', $user->id)->firstOrFail();
        $this->assertSame($department->id, $doctor->department_id);
        $this->assertSame('BMDC-A-99001', $doctor->registration_no);
        $this->assertSame('1500.00', (string) $doctor->consultation_fee_bdt);
    }

    public function test_receptionist_staff_registration_redirects_to_receptionist_dashboard(): void
    {
        $response = $this->post(route('register.staff.store'), [
            'role' => 'receptionist',
            'name' => 'Tariq Reception',
            'email' => 'tariq.desk@medicore.local',
            'password' => 'StaffPass123!',
            'password_confirmation' => 'StaffPass123!',
        ]);

        $response->assertRedirect(route('receptionist.dashboard'));
        $this->assertAuthenticated();

        $user = User::where('email', 'tariq.desk@medicore.local')->firstOrFail();
        $this->assertSame(User::ROLE_RECEPTIONIST, $user->role);
        $this->assertNull($user->doctor);
    }

    public function test_admin_staff_registration_redirects_to_admin_dashboard(): void
    {
        $response = $this->post(route('register.staff.store'), [
            'role' => 'admin',
            'name' => 'Samira Admin',
            'email' => 'samira.admin@medicore.local',
            'password' => 'StaffPass123!',
            'password_confirmation' => 'StaffPass123!',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticated();

        $user = User::where('email', 'samira.admin@medicore.local')->firstOrFail();
        $this->assertSame(User::ROLE_ADMIN, $user->role);
    }

    public function test_patient_role_is_rejected_on_staff_registration(): void
    {
        $response = $this->from(route('register.staff'))->postJson(route('register.staff.store'), [
            'role' => 'patient',
            'name' => 'Blocked Patient',
            'email' => 'blocked.patient@medicore.local',
            'password' => 'StaffPass123!',
            'password_confirmation' => 'StaffPass123!',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('role');
        $this->assertDatabaseMissing('users', ['email' => 'blocked.patient@medicore.local']);
    }

    public function test_doctor_registration_requires_department_and_registration_no(): void
    {
        $response = $this->from(route('register.staff'))->postJson(route('register.staff.store'), [
            'role' => 'doctor',
            'name' => 'Incomplete Doctor',
            'email' => 'incomplete.doc@medicore.local',
            'password' => 'StaffPass123!',
            'password_confirmation' => 'StaffPass123!',
            'qualification' => 'MBBS',
            'specialization' => 'Medicine',
            'consultation_fee_bdt' => '1000.00',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['department_id', 'registration_no']);
        $this->assertDatabaseMissing('users', ['email' => 'incomplete.doc@medicore.local']);
    }

    public function test_staff_invite_code_is_enforced_when_configured(): void
    {
        config(['services.staff_registration.invite_code' => 'HMS-INVITE-2026']);

        $this->get(route('register.staff'))
            ->assertOk()
            ->assertSee('Staff access code');

        $this->postJson(route('register.staff.store'), [
            'role' => 'receptionist',
            'name' => 'Blocked Desk',
            'email' => 'blocked.desk@medicore.local',
            'password' => 'StaffPass123!',
            'password_confirmation' => 'StaffPass123!',
            'invite_code' => 'WRONG-CODE',
        ])->assertStatus(422)->assertJsonValidationErrors('invite_code');

        $this->post(route('register.staff.store'), [
            'role' => 'receptionist',
            'name' => 'Allowed Desk',
            'email' => 'allowed.desk@medicore.local',
            'password' => 'StaffPass123!',
            'password_confirmation' => 'StaffPass123!',
            'invite_code' => 'HMS-INVITE-2026',
        ])->assertRedirect(route('receptionist.dashboard'));
    }
}
