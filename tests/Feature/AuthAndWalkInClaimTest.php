<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthAndWalkInClaimTest extends TestCase
{
    use RefreshDatabase;

    public function test_walk_in_patient_can_claim_existing_record_on_registration(): void
    {
        $walkIn = Patient::forceCreate([
            'user_id' => null,
            'patient_code' => 'PAT-2026-00099',
            'claim_code_hash' => Hash::make('K9X2M4'),
            'full_name' => 'Walk In Tariq',
            'phone' => '01711000000',
            'date_of_birth' => '1995-05-10',
            'gender' => 'male',
        ]);

        $response = $this->post('/register', [
            'name' => 'Tariq Mahmud',
            'email' => 'tariq.claim@medicore.local',
            'password' => 'SecurePass123!',
            'password_confirmation' => 'SecurePass123!',
            'phone' => '01711000000',
            'date_of_birth' => '1995-05-10',
            'gender' => 'male',
            'patient_code' => 'PAT-2026-00099',
            'claim_code' => 'k9x2m4',
        ]);

        $response->assertRedirect(route('patient.dashboard'));
        $this->assertAuthenticated();

        $walkIn->refresh();
        $user = User::where('email', 'tariq.claim@medicore.local')->firstOrFail();

        $this->assertSame($user->id, $walkIn->user_id);
        $this->assertNull($walkIn->claim_code_hash);
        $this->assertSame(1, Patient::where('patient_code', 'PAT-2026-00099')->count());
    }

    public function test_mismatched_claim_code_rolls_back_and_creates_no_user(): void
    {
        Patient::forceCreate([
            'user_id' => null,
            'patient_code' => 'PAT-2026-00098',
            'claim_code_hash' => Hash::make('K9X2M4'),
            'full_name' => 'Walk In Nadia',
            'phone' => '01711000001',
            'date_of_birth' => '1996-01-20',
            'gender' => 'female',
        ]);

        $response = $this->from('/register')->post('/register', [
            'name' => 'Nadia Fake',
            'email' => 'nadia.fail@medicore.local',
            'password' => 'SecurePass123!',
            'password_confirmation' => 'SecurePass123!',
            'phone' => '01711000001',
            'date_of_birth' => '1996-01-20',
            'gender' => 'female',
            'patient_code' => 'PAT-2026-00098',
            'claim_code' => 'WRONG1',
        ]);

        $response->assertRedirect('/register');
        $response->assertSessionHasErrors('claim_code');
        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'nadia.fail@medicore.local']);
    }

    public function test_already_claimed_walk_in_cannot_be_reclaimed(): void
    {
        $existingUser = User::forceCreate([
            'name' => 'Existing Owner',
            'email' => 'owner@medicore.local',
            'password' => Hash::make('SecurePass123!'),
            'role' => User::ROLE_PATIENT,
            'is_active' => true,
        ]);

        Patient::forceCreate([
            'user_id' => $existingUser->id,
            'patient_code' => 'PAT-2026-00097',
            'claim_code_hash' => Hash::make('ABC123'),
            'full_name' => 'Existing Owner',
            'phone' => '01711000002',
            'date_of_birth' => '1990-03-15',
            'gender' => 'male',
        ]);

        $response = $this->post('/register', [
            'name' => 'Attacker',
            'email' => 'attacker@medicore.local',
            'password' => 'SecurePass123!',
            'password_confirmation' => 'SecurePass123!',
            'phone' => '01711000002',
            'date_of_birth' => '1990-03-15',
            'gender' => 'male',
            'patient_code' => 'PAT-2026-00097',
            'claim_code' => 'ABC123',
        ]);

        $response->assertSessionHasErrors('claim_code');
        $this->assertDatabaseMissing('users', ['email' => 'attacker@medicore.local']);
    }

    public function test_inactive_user_session_is_invalidated_by_middleware(): void
    {
        $user = User::forceCreate([
            'name' => 'Suspended Staff',
            'email' => 'suspended@medicore.local',
            'password' => Hash::make('SecurePass123!'),
            'role' => User::ROLE_RECEPTIONIST,
            'is_active' => true,
        ]);

        $this->actingAs($user);
        $user->forceFill(['is_active' => false])->save();

        $response = $this->get(route('receptionist.dashboard'));

        $response->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_role_isolation_and_patient_idor_policy(): void
    {
        $patientAUser = User::forceCreate([
            'name' => 'Patient A',
            'email' => 'pa@medicore.local',
            'password' => Hash::make('SecurePass123!'),
            'role' => User::ROLE_PATIENT,
            'is_active' => true,
        ]);

        $patientBUser = User::forceCreate([
            'name' => 'Patient B',
            'email' => 'pb@medicore.local',
            'password' => Hash::make('SecurePass123!'),
            'role' => User::ROLE_PATIENT,
            'is_active' => true,
        ]);

        $patientB = Patient::forceCreate([
            'user_id' => $patientBUser->id,
            'patient_code' => 'PAT-2026-00095',
            'full_name' => 'Patient B',
            'phone' => '01711000005',
            'date_of_birth' => '1992-07-07',
            'gender' => 'female',
        ]);

        $this->actingAs($patientAUser)
            ->get(route('admin.dashboard'))
            ->assertForbidden();

        $this->assertFalse(Gate::forUser($patientAUser)->allows('view', $patientB));
        $this->assertTrue(Gate::forUser($patientBUser)->allows('view', $patientB));
    }

    public function test_login_is_throttled_after_five_attempts(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', [
                'email' => 'nobody@medicore.local',
                'password' => 'wrong-password',
            ])->assertSessionHasErrors('email');
        }

        $this->post('/login', [
            'email' => 'nobody@medicore.local',
            'password' => 'wrong-password',
        ])->assertStatus(429);
    }

    public function test_audit_observer_redacts_sensitive_fields(): void
    {
        $user = User::forceCreate([
            'name' => 'Audit Subject',
            'email' => 'audit@medicore.local',
            'password' => Hash::make('SecretPassword123!'),
            'role' => User::ROLE_PATIENT,
            'is_active' => true,
        ]);

        $patient = Patient::forceCreate([
            'user_id' => $user->id,
            'patient_code' => 'PAT-2026-00094',
            'claim_code_hash' => Hash::make('XYZ999'),
            'full_name' => 'Audit Subject',
            'phone' => '01711000009',
            'date_of_birth' => '1994-04-04',
            'gender' => 'other',
        ]);

        $userLog = AuditLog::where('auditable_type', User::class)
            ->where('auditable_id', $user->id)
            ->firstOrFail();
        $patientLog = AuditLog::where('auditable_type', Patient::class)
            ->where('auditable_id', $patient->id)
            ->firstOrFail();

        $this->assertArrayNotHasKey('password', $userLog->new_values ?? []);
        $this->assertArrayNotHasKey('remember_token', $userLog->new_values ?? []);
        $this->assertArrayNotHasKey('claim_code_hash', $patientLog->new_values ?? []);
    }

    public function test_new_registration_does_not_collide_when_existing_patient_codes_are_out_of_order(): void
    {
        $year = now()->format('Y');

        Patient::forceCreate([
            'user_id' => null,
            'patient_code' => "PAT-{$year}-00002",
            'full_name' => 'Seeded Patient Two',
            'phone' => '01711000010',
            'date_of_birth' => '1993-08-14',
            'gender' => 'female',
        ]);

        Patient::forceCreate([
            'user_id' => null,
            'patient_code' => "PAT-{$year}-00001",
            'full_name' => 'Seeded Patient One',
            'phone' => '01711000011',
            'date_of_birth' => '1995-05-10',
            'gender' => 'male',
        ]);

        $response = $this->post('/register', [
            'name' => 'New Online Patient',
            'email' => 'new.online@medicore.local',
            'password' => 'SecurePass123!',
            'password_confirmation' => 'SecurePass123!',
            'phone' => '01995578213',
            'date_of_birth' => '2001-07-26',
            'gender' => 'male',
            'blood_group' => 'B+',
        ]);

        $response->assertRedirect(route('patient.dashboard'));
        $this->assertAuthenticated();

        $user = User::where('email', 'new.online@medicore.local')->firstOrFail();
        $this->assertDatabaseHas('patients', [
            'user_id' => $user->id,
            'patient_code' => "PAT-{$year}-00003",
        ]);
    }
}
