<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateGroqSettingsRequest;
use App\Models\AiInteraction;
use App\Models\AuditLog;
use App\Models\Currency;
use App\Models\Department;
use App\Models\Doctor;
use App\Models\SystemSetting;
use App\Models\User;
use App\Models\Ward;
use App\Services\GroqCopilotService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    public function __construct(private readonly GroqCopilotService $groqCopilotService) {}

    public function index(): View
    {
        $maskedKey = SystemSetting::maskedSecret('groq_api_key');
        $hasEnvFallback = ! empty(config('services.groq.api_key'));

        return view('admin.dashboard', [
            'departments' => Department::query()->withCount('doctors')->orderBy('id')->get(),
            'staffUsers' => User::query()->where('role', '!=', User::ROLE_PATIENT)->orderBy('id')->get(),
            'doctors' => Doctor::query()->with(['user', 'department'])->orderBy('id')->get(),
            'wards' => Ward::query()->with('beds')->orderBy('id')->get(),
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

        $user->update(['is_active' => ! $user->is_active]);

        return redirect()->route('admin.dashboard')
            ->with('status', "{$user->name} is now ".($user->is_active ? 'active' : 'inactive').'.');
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
