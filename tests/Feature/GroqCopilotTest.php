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
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GroqCopilotTest extends TestCase
{
    use RefreshDatabase;

    public function test_groq_copilot_scrubs_phi_and_logs_telemetry(): void
    {
        config()->set('services.groq.api_key', 'test-groq-key');

        $capturedBody = '';
        $capturedPayload = [];
        Http::fake(function ($request) use (&$capturedBody, &$capturedPayload) {
            $capturedPayload = $request->data();
            $capturedBody = json_encode($capturedPayload) ?: '';

            return Http::response([
                'choices' => [['message' => ['content' => "- **Subjective:** Headache\n- **Plan:** Hydration & follow-up."]]],
                'usage' => ['prompt_tokens' => 45, 'completion_tokens' => 28],
            ], 200);
        });

        [$docUser, $appointment, $patient] = $this->seedDoctorAppointment();

        $response = $this->actingAs($docUser)->postJson(route('ai.copilot.chat'), [
            'context_type' => 'soap',
            'entity_id' => $appointment->id,
            'message' => "Draft SOAP for {$patient->full_name} ({$patient->patient_code}), phone {$patient->phone}, email secret@example.com",
        ]);

        $response->assertOk()
            ->assertJsonPath('fallback', false)
            ->assertJsonStructure(['reply', 'structured_draft', 'model', 'disclaimer', 'interaction_id']);

        $this->assertNotSame('', $capturedBody);
        $this->assertLessThanOrEqual(260, (int) ($capturedPayload['max_tokens'] ?? 9999));
        $this->assertStringContainsString('never introduce yourself', (string) ($capturedPayload['messages'][0]['content'] ?? ''));
        $this->assertStringNotContainsString((string) $patient->full_name, $capturedBody);
        $this->assertStringNotContainsString((string) $patient->patient_code, $capturedBody);
        $this->assertStringNotContainsString((string) $patient->phone, $capturedBody);
        $this->assertStringNotContainsString('secret@example.com', $capturedBody);

        $this->assertDatabaseHas('ai_interactions', [
            'user_id' => $docUser->id,
            'feature_type' => 'soap',
            'was_fallback' => false,
        ]);
    }

    public function test_groq_rate_limit_or_timeout_triggers_graceful_fallback(): void
    {
        config()->set('services.groq.api_key', 'test-groq-key');

        Http::fake([
            '*' => Http::response(['error' => 'rate_limited'], 429),
        ]);

        [$docUser, $appointment] = $this->seedDoctorAppointment();

        $response = $this->actingAs($docUser)->postJson(route('ai.copilot.chat'), [
            'context_type' => 'soap',
            'entity_id' => $appointment->id,
            'message' => 'Summarize intake vitals',
        ]);

        $response->assertOk()
            ->assertJsonPath('fallback', true);

        $interaction = AiInteraction::latest('id')->firstOrFail();
        $this->assertTrue($interaction->was_fallback);
    }

    public function test_admin_can_save_encrypted_groq_key_and_service_prefers_db_over_env(): void
    {
        config()->set('services.groq.api_key', 'gsk_env_fallback_key_1234567890');

        $admin = User::forceCreate([
            'name' => 'Admin Manager',
            'email' => 'admin-groq@medicore.local',
            'password' => Hash::make('password'),
            'role' => User::ROLE_ADMIN,
            'is_active' => true,
        ]);

        $adminSecretKey = 'gsk_admin_db_secret_key_9876543210';

        $this->actingAs($admin)
            ->post(route('admin.settings.groq.update'), [
                'groq_api_key' => $adminSecretKey,
                'groq_model_primary' => 'llama-3.3-70b-versatile',
                'groq_model_fallback' => 'llama-3.1-8b-instant',
                'groq_enabled' => '1',
            ])
            ->assertRedirect(route('admin.dashboard'));

        $this->assertSame($adminSecretKey, SystemSetting::getSecret('groq_api_key'));

        // Updating model settings with blank key preserves the existing encrypted key.
        $this->actingAs($admin)
            ->post(route('admin.settings.groq.update'), [
                'groq_api_key' => '',
                'groq_model_primary' => 'llama-3.1-8b-instant',
                'groq_model_fallback' => 'llama-3.3-70b-versatile',
                'groq_enabled' => '1',
            ])
            ->assertRedirect(route('admin.dashboard'));

        $this->assertSame($adminSecretKey, SystemSetting::getSecret('groq_api_key'));

        // Verify GroqCopilotService sends the DB key instead of .env key.
        $authHeaderUsed = null;
        Http::fake(function ($request) use (&$authHeaderUsed) {
            $authHeaderUsed = $request->header('Authorization')[0] ?? null;

            return Http::response([
                'choices' => [['message' => ['content' => 'OK']]],
                'usage' => ['prompt_tokens' => 10, 'completion_tokens' => 2],
            ], 200);
        });

        $this->actingAs($admin)
            ->postJson(route('admin.settings.groq.test'))
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('model', 'llama-3.1-8b-instant');

        $this->assertSame("Bearer {$adminSecretKey}", $authHeaderUsed);

        // Verify audit_logs redacts encrypted_value as [REDACTED] and never exposes raw key.
        $setting = SystemSetting::where('key', 'groq_api_key')->firstOrFail();
        $log = AuditLog::where('auditable_type', SystemSetting::class)
            ->where('auditable_id', $setting->id)
            ->latest('id')
            ->firstOrFail();

        $this->assertSame('[REDACTED]', $log->new_values['encrypted_value'] ?? null);
        $this->assertStringNotContainsString($adminSecretKey, json_encode($log->new_values) ?: '');

        // Remove key works cleanly.
        $this->actingAs($admin)
            ->delete(route('admin.settings.groq.delete-key'))
            ->assertRedirect(route('admin.dashboard'));

        $this->assertNull(SystemSetting::getSecret('groq_api_key'));
    }

    public function test_non_admin_roles_receive_403_on_groq_settings_endpoints(): void
    {
        foreach ([User::ROLE_PATIENT, User::ROLE_DOCTOR, User::ROLE_RECEPTIONIST] as $role) {
            $user = User::forceCreate([
                'name' => "Role {$role}",
                'email' => "{$role}-forbidden@medicore.local",
                'password' => Hash::make('password'),
                'role' => $role,
                'is_active' => true,
            ]);

            $this->actingAs($user)
                ->post(route('admin.settings.groq.update'), [
                    'groq_api_key' => 'gsk_unauthorized_key_1234567890',
                    'groq_model_primary' => 'llama-3.3-70b-versatile',
                    'groq_model_fallback' => 'llama-3.1-8b-instant',
                ])
                ->assertForbidden();

            $this->actingAs($user)
                ->postJson(route('admin.settings.groq.test'))
                ->assertForbidden();

            $this->actingAs($user)
                ->delete(route('admin.settings.groq.delete-key'))
                ->assertForbidden();
        }
    }

    /**
     * @return array{0: User, 1: Appointment, 2: Patient}
     */
    private function seedDoctorAppointment(): array
    {
        $dept = Department::create(['name' => 'Neurology', 'slug' => 'neuro-ai', 'is_active' => true]);
        $docUser = User::forceCreate([
            'name' => 'Dr. AI Tester',
            'email' => 'doc-ai@medicore.local',
            'password' => Hash::make('password'),
            'role' => User::ROLE_DOCTOR,
            'is_active' => true,
        ]);
        $doctor = Doctor::create([
            'user_id' => $docUser->id,
            'department_id' => $dept->id,
            'qualification' => 'MBBS',
            'specialization' => 'Neurology',
            'registration_no' => 'REG-AI-1',
            'consultation_fee_bdt' => 1400.00,
            'is_available' => true,
        ]);
        $shift = DoctorShift::create([
            'doctor_id' => $doctor->id,
            'day_of_week' => now()->dayOfWeek,
            'shift_name' => 'Morning',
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
            'patient_code' => 'PAT-2026-00777',
            'full_name' => 'Sensitive Patient Name',
            'phone' => '01719998877',
            'date_of_birth' => '1991-09-12',
            'gender' => 'female',
            'address' => 'Confidential Street 99',
        ]);
        $appointment = Appointment::create([
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'doctor_shift_id' => $shift->id,
            'shift_counter_id' => $counter->id,
            'appointment_date' => now()->toDateString(),
            'serial_number' => 1,
            'queue_order' => 1,
            'booking_source' => 'online',
            'status' => 'checked_in',
            'reason_for_visit' => 'Migraine headache',
        ]);

        return [$docUser, $appointment, $patient];
    }

    public function test_admin_dashboard_uses_admin_copilot_context(): void
    {
        config()->set('services.groq.api_key', 'test-groq-key');

        $capturedPayload = [];
        Http::fake(function ($request) use (&$capturedPayload) {
            $capturedPayload = $request->data();

            return Http::response([
                'choices' => [['message' => ['content' => "- **Beds:** Healthy availability.\n- **AI:** Low fallback rate."]]],
                'usage' => ['prompt_tokens' => 30, 'completion_tokens' => 12],
            ], 200);
        });

        $admin = User::forceCreate([
            'name' => 'Admin Governance Copilot Tester',
            'email' => 'admin-copilot-ctx@medicore.local',
            'password' => Hash::make('password'),
            'role' => User::ROLE_ADMIN,
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('data-context-type="admin"', false)
            ->assertSee('Hospital Governance Copilot');

        $this->actingAs($admin)
            ->postJson(route('ai.copilot.chat'), [
                'context_type' => 'admin',
                'message' => 'Summarize hospital operations',
            ])
            ->assertOk()
            ->assertJsonPath('fallback', false)
            ->assertJsonPath('reply', "- **Beds:** Healthy availability.\n- **AI:** Low fallback rate.");

        $this->assertSame(180, (int) ($capturedPayload['max_tokens'] ?? 0));
        $userPrompt = (string) ($capturedPayload['messages'][1]['content'] ?? '');
        $this->assertStringContainsString('Beds: 0/0 occupied | AI calls:', $userPrompt);
        $this->assertStringNotContainsString('{', $userPrompt);
    }

    public function test_casual_greeting_fallback_is_single_short_sentence(): void
    {
        config()->set('services.groq.api_key', '');

        $response = $this->postJson(route('ai.copilot.chat'), [
            'context_type' => 'department',
            'message' => 'Hi',
        ]);

        $response->assertOk()
            ->assertJsonPath('fallback', true)
            ->assertJsonPath('reply', 'Hi! What symptoms are you having so I can point you to the right department?');
    }
}
