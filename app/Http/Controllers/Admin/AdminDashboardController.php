<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateGroqSettingsRequest;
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
use App\Models\Patient;
use App\Models\PatientVital;
use App\Models\Payment;
use App\Models\SystemSetting;
use App\Models\User;
use App\Models\Ward;
use App\Services\GroqCopilotService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    public function __construct(private readonly GroqCopilotService $groqCopilotService) {}

    public function index(): View
    {
        $maskedKey = SystemSetting::maskedSecret('groq_api_key');
        $hasEnvFallback = ! empty(config('services.groq.api_key'));

        $staffRoles = [User::ROLE_ADMIN, User::ROLE_DOCTOR, User::ROLE_RECEPTIONIST];
        $rawRevenueBdt = Payment::query()->selectRaw('COALESCE(SUM(amount_bdt), 0) as total')->value('total');
        $rawOutstandingBdt = Invoice::query()
            ->where('status', '!=', 'void')
            ->selectRaw('COALESCE(SUM(total_bdt - paid_bdt), 0) as total')
            ->value('total');

        return view('admin.dashboard', [
            'overviewStats' => [
                'total_staff' => User::query()->whereIn('role', $staffRoles)->count(),
                'active_staff' => User::query()->whereIn('role', $staffRoles)->where('is_active', true)->count(),
                'online_patients' => Patient::query()->whereNotNull('user_id')->count(),
                'walkin_patients' => Patient::query()->whereNull('user_id')->count(),
                'todays_appointments' => Appointment::query()->whereDate('appointment_date', now()->toDateString())->count(),
                'occupied_beds' => Bed::query()->where('status', 'occupied')->count(),
                'total_beds' => Bed::query()->count(),
                'revenue_collected_bdt' => bcadd((string) ($rawRevenueBdt ?? '0'), '0.00', 2),
                'outstanding_balance_bdt' => bcadd((string) ($rawOutstandingBdt ?? '0'), '0.00', 2),
            ],
            'departments' => Department::query()->withCount('doctors')->orderBy('id')->get(),
            'staffUsers' => User::query()->where('role', '!=', User::ROLE_PATIENT)->orderBy('id')->get(),
            'allUsers' => User::query()->with(['doctor:id,user_id', 'patient:id,user_id,patient_code'])->orderBy('id')->get(),
            'doctors' => Doctor::query()->with(['user', 'department'])->orderBy('id')->get(),
            'wards' => Ward::query()->with(['beds' => static fn ($q) => $q->orderBy('id')])->orderBy('id')->get(),
            'currencies' => Currency::query()->orderByDesc('is_primary')->orderBy('code')->get(),
            'aiInteractions' => AiInteraction::query()->with('user:id,name,role')->orderByDesc('id')->limit(20)->get(),
            'aiStats' => [
                'total' => AiInteraction::count(),
                'fallbacks' => AiInteraction::where('was_fallback', true)->count(),
                'accepted' => AiInteraction::where('accepted_by_user', true)->count(),
                'avg_latency_ms' => (int) round((float) AiInteraction::avg('latency_ms')),
            ],
            'groqSettings' => [
                'masked_key' => $maskedKey,
                'has_env_fallback' => $hasEnvFallback,
                'model_primary' => $this->groqCopilotService->resolvePrimaryModel(),
                'model_fallback' => $this->groqCopilotService->resolveFallbackModel(),
                'available_models' => $this->groqCopilotService->availableModelOptions(),
                'enabled' => $this->groqCopilotService->isEnabled(),
            ],
            'auditLogs' => AuditLog::query()->with('actor:id,name,role')->orderByDesc('id')->limit(30)->get(),
        ]);
    }

    public function updateGroqSettings(UpdateGroqSettingsRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $userId = $request->user()?->id;

        if (! empty($data['groq_api_key'])) {
            SystemSetting::setSecret('groq_api_key', (string) $data['groq_api_key'], $userId);
        }

        SystemSetting::setValue('groq_model_primary', (string) $data['groq_model_primary'], $userId);
        SystemSetting::setValue('groq_model_fallback', (string) $data['groq_model_fallback'], $userId);
        SystemSetting::setValue('groq_enabled', $request->boolean('groq_enabled') ? '1' : '0', $userId);

        return redirect()->route('admin.dashboard')->with('status', 'AI Copilot & Groq settings saved securely.');
    }

    public function testGroqConnection(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'groq_api_key' => ['nullable', 'string', 'min:20', 'max:255'],
        ]);

        $result = $this->groqCopilotService->testConnection($validated['groq_api_key'] ?? null);

        return response()->json($result, 200);
    }

    public function deleteGroqKey(Request $request): RedirectResponse
    {
        SystemSetting::setSecret('groq_api_key', null, $request->user()?->id);

        return redirect()->route('admin.dashboard')->with('status', 'Stored Groq API key removed.');
    }

    public function storeDepartment(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120', 'unique:departments,name'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        Department::create([
            'name' => $data['name'],
            'slug' => str($data['name'])->slug()->toString(),
            'description' => $data['description'] ?? null,
            'is_active' => true,
        ]);

        return redirect()->route('admin.dashboard')->with('status', 'Department created.');
    }

    public function toggleUserActive(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()?->id) {
            return redirect()->route('admin.dashboard')->withErrors(['user' => 'You cannot deactivate your own admin account.']);
        }

        $user->forceFill(['is_active' => ! $user->is_active])->save();

        if (! $user->is_active) {
            DB::table(config('session.table', 'sessions'))
                ->where('user_id', $user->id)
                ->delete();
        }

        return redirect()->route('admin.dashboard')
            ->with('status', "{$user->name} is now ".($user->is_active ? 'active' : 'inactive').'.');
    }

    public function destroyUser(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()?->id) {
            return redirect()->route('admin.dashboard')->withErrors([
                'user' => 'You cannot delete your own active admin account.',
            ]);
        }

        $outcome = DB::transaction(function () use ($user): array {
            $lockedUser = User::query()->with(['doctor', 'patient'])->lockForUpdate()->find($user->id);

            if (! $lockedUser) {
                return ['ok' => false, 'message' => 'User account was already deleted.'];
            }

            if ($lockedUser->role === User::ROLE_ADMIN) {
                $otherActiveAdminExists = User::query()
                    ->where('role', User::ROLE_ADMIN)
                    ->where('is_active', true)
                    ->where('id', '!=', $lockedUser->id)
                    ->exists();

                if (! $otherActiveAdminExists) {
                    return ['ok' => false, 'message' => 'At least one active administrator account must remain.'];
                }
            }

            $blockingReasons = $this->collectBlockingClinicalOrBillingLinks($lockedUser);
            if ($blockingReasons !== []) {
                return [
                    'ok' => false,
                    'message' => "Cannot delete {$lockedUser->name} because they have immutable clinical or billing records (".implode(', ', $blockingReasons).'). Deactivate the account instead.',
                ];
            }

            $preservedPatientCode = null;
            if ($lockedUser->patient) {
                $patient = Patient::query()->lockForUpdate()->find($lockedUser->patient->id);
                if ($patient) {
                    $hasPatientRecords = Appointment::where('patient_id', $patient->id)->exists()
                        || PatientVital::where('patient_id', $patient->id)->exists()
                        || Consultation::where('patient_id', $patient->id)->exists()
                        || Admission::where('patient_id', $patient->id)->exists()
                        || Invoice::where('patient_id', $patient->id)->exists();

                    if ($hasPatientRecords) {
                        $preservedPatientCode = $patient->patient_code;
                        $patient->forceFill(['user_id' => null])->save();
                    } else {
                        $patient->delete();
                    }
                }
            }

            if ($lockedUser->doctor) {
                DoctorShiftCounter::where('doctor_id', $lockedUser->doctor->id)->delete();
                DoctorShift::where('doctor_id', $lockedUser->doctor->id)->delete();
                $lockedUser->doctor->delete();
            }

            AiInteraction::where('user_id', $lockedUser->id)->update(['user_id' => null]);
            AuditLog::where('actor_user_id', $lockedUser->id)->update(['actor_user_id' => null]);
            SystemSetting::where('updated_by', $lockedUser->id)->update(['updated_by' => null]);

            DB::table(config('session.table', 'sessions'))->where('user_id', $lockedUser->id)->delete();
            DB::table('password_reset_tokens')->where('email', $lockedUser->email)->delete();

            $deletedName = $lockedUser->name;
            $lockedUser->delete();

            $status = $preservedPatientCode !== null
                ? "Deleted login account for {$deletedName} (preserved medical/billing record {$preservedPatientCode})."
                : "Deleted user account {$deletedName}.";

            return ['ok' => true, 'message' => $status];
        });

        if (! $outcome['ok']) {
            return redirect()->route('admin.dashboard')->withErrors(['user' => $outcome['message']]);
        }

        return redirect()->route('admin.dashboard')->with('status', $outcome['message']);
    }

    /**
     * @return array<int, string>
     */
    private function collectBlockingClinicalOrBillingLinks(User $user): array
    {
        $reasons = [];

        $counts = [
            'vitals recorded' => PatientVital::where('recorded_by', $user->id)->count(),
            'invoices created' => Invoice::where('created_by', $user->id)->count(),
            'payments received' => Payment::where('received_by', $user->id)->count(),
        ];

        if ($user->doctor) {
            $counts['appointments'] = Appointment::where('doctor_id', $user->doctor->id)->count();
            $counts['consultations'] = Consultation::where('doctor_id', $user->doctor->id)->count();
            $counts['admissions'] = Admission::where('admitting_doctor_id', $user->doctor->id)->count();
        }

        foreach ($counts as $label => $count) {
            if ($count > 0) {
                $reasons[] = "{$count} {$label}";
            }
        }

        return $reasons;
    }

    public function updateDoctorFee(Request $request, Doctor $doctor): RedirectResponse
    {
        $data = $request->validate([
            'consultation_fee_bdt' => ['required', 'numeric', 'min:0', 'max:100000'],
            'is_available' => ['nullable', 'boolean'],
        ]);

        $doctor->update([
            'consultation_fee_bdt' => $data['consultation_fee_bdt'],
            'is_available' => (bool) ($data['is_available'] ?? $doctor->is_available),
        ]);

        return redirect()->route('admin.dashboard')->with('status', 'Doctor profile & fee updated.');
    }

    public function updateCurrencyRate(Request $request, Currency $currency): RedirectResponse
    {
        if ($currency->is_primary) {
            return redirect()->route('admin.dashboard')->withErrors(['currency' => 'Primary BDT rate is fixed at 1.000000.']);
        }

        $data = $request->validate([
            'rate_from_bdt' => ['required', 'numeric', 'gt:0', 'max:1000'],
        ]);

        $currency->update(['rate_from_bdt' => $data['rate_from_bdt']]);

        return redirect()->route('admin.dashboard')->with('status', "Updated {$currency->code} exchange rate.");
    }
}
