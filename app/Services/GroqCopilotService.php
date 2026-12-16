<?php

namespace App\Services;

use App\Models\AiInteraction;
use App\Models\Patient;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

class GroqCopilotService
{
    public const DISCLAIMER = 'Informational clinical & operational draft only; not an automated medical diagnosis. Clinician review required.';

    public function scrubPhi(string $text, ?Patient $patient = null): string
    {
        $scrubbed = $text;

        if ($patient) {
            $replacements = array_filter([
                $patient->full_name,
                $patient->patient_code,
                $patient->phone,
                $patient->user?->email,
                $patient->date_of_birth?->toDateString(),
                $patient->address,
                $patient->emergency_contact,
            ], static fn ($value) => is_string($value) && trim($value) !== '');

            foreach ($replacements as $sensitive) {
                $scrubbed = str_ireplace($sensitive, '[REDACTED]', $scrubbed);
            }
        }

        // Scrub common email, phone, and patient_code patterns as defense-in-depth.
        $scrubbed = (string) preg_replace('/[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}/i', '[REDACTED_EMAIL]', $scrubbed);
        $scrubbed = (string) preg_replace('/\bPAT-\d{4}-\d{5}\b/i', '[REDACTED_CODE]', $scrubbed);
        $scrubbed = (string) preg_replace('/(\+?\d[\d\s\-]{7,15}\d)/', '[REDACTED_PHONE]', $scrubbed);

        return $scrubbed;
    }

    /**
     * @param  array<string, mixed>  $contextPayload
     * @return array<string, mixed>
     */
    public function chat(
        string $contextType,
        string $message,
        ?User $user = null,
        ?Patient $patient = null,
        array $contextPayload = []
    ): array {
        $startMs = (int) round(microtime(true) * 1000);
        $roleContext = $user?->role ?? 'public';
        $cleanMessage = $this->scrubPhi($message, $patient);
        $apiKey = $this->resolveApiKey();
        $primaryModel = $this->resolvePrimaryModel();
        $fallbackModel = $this->resolveFallbackModel();
        $enabled = $this->isEnabled();
        $cleanContext = $this->formatCompactContext($contextPayload, $patient);

        $reply = null;
        $modelUsed = $primaryModel;
        $promptTokens = null;
        $completionTokens = null;
        $wasFallback = false;

        if ($enabled && $apiKey !== '') {
            $candidates = array_values(array_unique([$primaryModel, $fallbackModel]));
            $hasMissingModelError = false;

            foreach ($candidates as $attemptIndex => $candidateModel) {
                $attempt = $this->requestChatCompletion($apiKey, $candidateModel, $contextType, $cleanContext, $cleanMessage);
                if ($attempt['reply'] !== null) {
                    $reply = $attempt['reply'];
                    $modelUsed = $candidateModel;
                    $promptTokens = $attempt['prompt_tokens'];
                    $completionTokens = $attempt['completion_tokens'];
                    $wasFallback = $attemptIndex > 0;
                    break;
                }
                if (in_array($attempt['status'], [400, 404], true)) {
                    $hasMissingModelError = true;
                }
            }

            // If configured models were retired/unavailable on the API key, retry using a live chat model from /models.
            if ($reply === null && $hasMissingModelError) {
                foreach ($this->fetchLiveChatModels($apiKey) as $liveModel) {
                    if (in_array($liveModel, $candidates, true)) {
                        continue;
                    }
                    $attempt = $this->requestChatCompletion($apiKey, $liveModel, $contextType, $cleanContext, $cleanMessage);
                    if ($attempt['reply'] !== null) {
                        $reply = $attempt['reply'];
                        $modelUsed = $liveModel;
                        $promptTokens = $attempt['prompt_tokens'];
                        $completionTokens = $attempt['completion_tokens'];
                        $wasFallback = true;
                        break;
                    }
                }
            }
        }

        if ($reply === null) {
            $wasFallback = true;
            $modelUsed = 'deterministic-template';
            $reply = $this->deterministicFallbackReply($contextType, $cleanMessage, $contextPayload);
        }

        $latencyMs = max(1, ((int) round(microtime(true) * 1000)) - $startMs);

        $interaction = AiInteraction::create([
            'user_id' => $user?->id,
            'role_context' => $roleContext,
            'feature_type' => $contextType,
            'model_used' => $modelUsed,
            'latency_ms' => $latencyMs,
            'prompt_tokens' => $promptTokens,
            'completion_tokens' => $completionTokens,
            'was_fallback' => $wasFallback,
            'accepted_by_user' => false,
        ]);

        return [
            'interaction_id' => $interaction->id,
            'reply' => $reply,
            'structured_draft' => $this->buildStructuredDraft($contextType, $cleanMessage, $contextPayload),
            'model' => $modelUsed,
            'fallback' => $wasFallback,
            'disclaimer' => self::DISCLAIMER,
        ];
    }

    /**
     * @return array{ok: bool, latency_ms: int, model: string, message: string, available_models?: array<int, string>}
     */
    public function testConnection(?string $overrideKey = null): array
    {
        $apiKey = ($overrideKey !== null && trim($overrideKey) !== '')
            ? trim($overrideKey)
            : $this->resolveApiKey();
        $model = $this->resolvePrimaryModel();

        if ($apiKey === '') {
            return [
                'ok' => false,
                'latency_ms' => 0,
                'model' => $model,
                'message' => 'No Groq API key configured. Enter a key or save one first.',
            ];
        }

        $startMs = (int) round(microtime(true) * 1000);

        try {
            $response = $this->groqHttpClient($apiKey)
                ->post(rtrim((string) config('services.groq.base_url', 'https://api.groq.com/openai/v1'), '/').'/chat/completions', [
                    'model' => $model,
                    'max_tokens' => 64,
                    'messages' => [
                        ['role' => 'user', 'content' => 'Reply OK.'],
                    ],
                ]);

            $latencyMs = max(1, ((int) round(microtime(true) * 1000)) - $startMs);

            if ($response->successful()) {
                return [
                    'ok' => true,
                    'latency_ms' => $latencyMs,
                    'model' => $model,
                    'message' => "Connected to Groq ({$model}) in {$latencyMs} ms.",
                ];
            }

            $errorDetail = data_get($response->json(), 'error.message') ?? "HTTP {$response->status()}";
            $liveModels = in_array($response->status(), [400, 404], true) ? $this->fetchLiveChatModels($apiKey) : [];

            if ($liveModels !== []) {
                return [
                    'ok' => false,
                    'latency_ms' => $latencyMs,
                    'model' => $model,
                    'available_models' => $liveModels,
                    'message' => "Model '{$model}' is unavailable on this key. Available live models: ".implode(', ', $liveModels).'. Select one below and save.',
                ];
            }

            return [
                'ok' => false,
                'latency_ms' => $latencyMs,
                'model' => $model,
                'message' => "Groq connection failed: {$errorDetail}",
            ];
        } catch (Throwable $exception) {
            $latencyMs = max(1, ((int) round(microtime(true) * 1000)) - $startMs);

            return [
                'ok' => false,
                'latency_ms' => $latencyMs,
                'model' => $model,
                'message' => 'Groq request timed out or network unreachable: '.$exception->getMessage(),
            ];
        }
    }

    /**
     * @return array<int, string>
     */
    public function availableModelOptions(): array
    {
        $defaults = [
            'qwen/qwen3.8-27b',
            'openai/gpt-oss-120b',
            'openai/gpt-oss-20b',
            'allam-2-7b',
            'llama-3.3-70b-versatile',
            'llama-3.1-8b-instant',
        ];

        $apiKey = $this->resolveApiKey();
        $live = $apiKey !== ''
            ? Cache::remember('groq_live_models_'.sha1($apiKey), 300, fn () => $this->fetchLiveChatModels($apiKey))
            : [];

        return array_values(array_unique(array_merge(
            $live,
            [$this->resolvePrimaryModel(), $this->resolveFallbackModel()],
            $defaults
        )));
    }

    /**
     * @return array<int, string>
     */
    public function fetchLiveChatModels(string $apiKey): array
    {
        try {
            $res = $this->groqHttpClient($apiKey)
                ->get(rtrim((string) config('services.groq.base_url', 'https://api.groq.com/openai/v1'), '/').'/models');

            if (! $res->successful()) {
                return [];
            }

            return collect($res->json('data', []))
                ->pluck('id')
                ->filter(static function ($id): bool {
                    if (! is_string($id) || $id === '') {
                        return false;
                    }

                    return ! preg_match('/(whisper|orpheus|prompt-guard|safeguard)/i', $id);
                })
                ->values()
                ->all();
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * @return array{reply: string|null, prompt_tokens: int|null, completion_tokens: int|null, status: int}
     */
    private function requestChatCompletion(
        string $apiKey,
        string $model,
        string $contextType,
        string $cleanContext,
        string $cleanMessage
    ): array {
        try {
            $maxTokens = $contextType === 'soap' ? 260 : 180;
            $userPrompt = ($cleanContext !== '' ? "Context: {$cleanContext}\n" : '')."Message: {$cleanMessage}";

            $response = $this->groqHttpClient($apiKey)
                ->post(rtrim((string) config('services.groq.base_url'), '/').'/chat/completions', [
                    'model' => $model,
                    'temperature' => 0.2,
                    'max_tokens' => $maxTokens,
                    'messages' => [
                        ['role' => 'system', 'content' => $this->systemPromptFor($contextType)],
                        ['role' => 'user', 'content' => $userPrompt],
                    ],
                ]);

            if ($response->successful()) {
                $body = $response->json();
                $content = data_get($body, 'choices.0.message.content');
                if (is_string($content) && trim($content) !== '') {
                    return [
                        'reply' => trim($content),
                        'prompt_tokens' => data_get($body, 'usage.prompt_tokens'),
                        'completion_tokens' => data_get($body, 'usage.completion_tokens'),
                        'status' => $response->status(),
                    ];
                }
            }

            return ['reply' => null, 'prompt_tokens' => null, 'completion_tokens' => null, 'status' => $response->status()];
        } catch (Throwable) {
            return ['reply' => null, 'prompt_tokens' => null, 'completion_tokens' => null, 'status' => 0];
        }
    }

    public function resolveApiKey(): string
    {
        return (string) (SystemSetting::getSecret('groq_api_key') ?: config('services.groq.api_key', ''));
    }

    public function resolvePrimaryModel(): string
    {
        return (string) (SystemSetting::getValue('groq_model_primary') ?: config('services.groq.model_primary', 'qwen/qwen3.8-27b'));
    }

    public function resolveFallbackModel(): string
    {
        return (string) (SystemSetting::getValue('groq_model_fallback') ?: config('services.groq.model_fallback', 'openai/gpt-oss-20b'));
    }

    public function isEnabled(): bool
    {
        return SystemSetting::getValue('groq_enabled', '1') !== '0';
    }

    private function groqHttpClient(string $apiKey): PendingRequest
    {
        $caBundle = $this->resolveCaBundlePath();
        $options = $caBundle !== null ? ['verify' => $caBundle] : [];

        return Http::timeout((int) config('services.groq.timeout', 8))
            ->withOptions($options)
            ->withToken($apiKey)
            ->acceptJson();
    }

    private function resolveCaBundlePath(): ?string
    {
        $candidates = array_filter([
            ini_get('curl.cainfo') ?: null,
            ini_get('openssl.cafile') ?: null,
            base_path('vendor/composer/ca-bundle/res/cacert.pem'),
            '/etc/ssl/certs/ca-certificates.crt',
        ]);

        foreach ($candidates as $path) {
            if (is_string($path) && $path !== '' && is_file($path)) {
                return $path;
            }
        }

        return null;
    }

    /**
     * Compress anonymized context into short key-value lines to minimize token consumption.
     *
     * @param  array<string, mixed>  $contextPayload
     */
    private function formatCompactContext(array $contextPayload, ?Patient $patient = null): string
    {
        $parts = [];

        if (! empty($contextPayload['role'])) {
            $parts[] = 'Role: '.$contextPayload['role'];
        }
        if (! empty($contextPayload['chief_complaint'])) {
            $parts[] = 'Complaint: '.$contextPayload['chief_complaint'];
        }
        if (! empty($contextPayload['allergies'])) {
            $parts[] = 'Allergies: '.$contextPayload['allergies'];
        }
        if (! empty($contextPayload['vitals']) && is_array($contextPayload['vitals'])) {
            $v = $contextPayload['vitals'];
            $vitalBits = array_filter([
                isset($v['bp']) ? "BP {$v['bp']}" : null,
                isset($v['pulse_bpm']) ? "Pulse {$v['pulse_bpm']} bpm" : null,
                isset($v['temperature_c']) ? "Temp {$v['temperature_c']}°C" : null,
                isset($v['spo2_percent']) ? "SpO2 {$v['spo2_percent']}%" : null,
                isset($v['triage_level']) ? "Triage {$v['triage_level']}" : null,
            ]);
            if ($vitalBits !== []) {
                $parts[] = 'Vitals: '.implode(', ', $vitalBits);
            }
            if (! empty($v['red_flags']) && is_array($v['red_flags'])) {
                $parts[] = 'Flags: '.implode('; ', $v['red_flags']);
            }
        }
        if (! empty($contextPayload['invoice']) && is_array($contextPayload['invoice'])) {
            $inv = $contextPayload['invoice'];
            $parts[] = sprintf(
                'Invoice: Subtotal %s BDT | Discount %s BDT | Total %s BDT | Paid %s BDT | %s | Items %s',
                $inv['subtotal_bdt'] ?? '0.00',
                $inv['discount_bdt'] ?? '0.00',
                $inv['total_bdt'] ?? '0.00',
                $inv['paid_bdt'] ?? '0.00',
                $inv['display_currency'] ?? 'BDT',
                $inv['item_count'] ?? 0,
            );
        }
        if (! empty($contextPayload['governance']) && is_array($contextPayload['governance'])) {
            $gov = $contextPayload['governance'];
            $parts[] = sprintf(
                'Beds: %s/%s occupied | AI calls: %s (%s fallback)',
                $gov['occupied_beds'] ?? 0,
                $gov['total_beds'] ?? 0,
                $gov['ai_total'] ?? 0,
                $gov['ai_fallbacks'] ?? 0,
            );
        }

        return $this->scrubPhi(implode(' | ', $parts), $patient);
    }

    private function systemPromptFor(string $contextType): string
    {
        $styleRules = 'Sound like a natural, helpful hospital colleague; never introduce yourself or say "Hello! I am...". '
            .'On casual greetings ("hi", "hello", "hey"), reply in 1 short sentence without dumping unrequested database stats. '
            .'Keep answers direct, concise (2-4 sentences or up to 3-4 short "- " bullets), and under 90 words. '
            .'Never repeat raw context numbers unless the user asks.';

        return match ($contextType) {
            'soap' => 'Draft concise SOAP note suggestions from de-identified vitals and complaints without inventing measurements or claiming a final diagnosis. Sound like a helpful clinical colleague; never introduce yourself. Keep each SOAP section crisp.',
            'triage' => "Summarize OPD triage priorities from vitals without diagnosing. {$styleRules}",
            'billing' => "Help verify BDT and multi-currency invoice math clearly. {$styleRules}",
            'patient_explain' => "Explain completed visit summaries in warm, plain English without diagnosing. {$styleRules}",
            'admin' => "Help hospital admins inspect anonymized bed occupancy, currencies, AI telemetry, and audit logs. {$styleRules}",
            default => "Help visitors pick the right MediCore department for their symptoms without diagnosing. {$styleRules}",
        };
    }

    /**
     * @param  array<string, mixed>  $contextPayload
     */
    private function deterministicFallbackReply(string $contextType, string $cleanMessage, array $contextPayload): string
    {
        if (preg_match('/^(hi|hello|hey|good morning|good afternoon|good evening)[!.\s]*$/i', trim($cleanMessage))) {
            return match ($contextType) {
                'soap' => 'Hi! Share the chief complaint or vitals and I will help structure the SOAP note.',
                'triage' => 'Hi! Share the symptoms or vitals to review triage priority.',
                'billing' => 'Hi! Tell me which invoice figure or discount rule you want to verify.',
                'patient_explain' => 'Hi! Let me know which part of your visit notes you would like explained.',
                'admin' => 'Hi! How can I help with hospital operations today?',
                default => 'Hi! What symptoms are you having so I can point you to the right department?',
            };
        }

        return match ($contextType) {
            'soap' => '- **Subjective:** '.($contextPayload['chief_complaint'] ?? $cleanMessage)."\n- **Objective:** Review recorded vitals and focused exam.\n- **Plan:** Confirm diagnosis and follow-up manually.",
            'triage' => "- Check red-flag thresholds (BP >= 180/120, Temp >= 39.5°C, SpO2 < 92%).\n- Escalate urgent or critical patients ahead of routine queue.",
            'billing' => "- Verify BDT subtotal, 12:00 PM noon-cutoff IPD segments, and receptionist cap min(10%, 500 BDT).\n- Paid invoices remain locked.",
            'patient_explain' => 'Your visit notes outline recorded symptoms, vitals, diagnosis, and next steps. Reach out to your doctor or reception if anything needs clinical clarification.',
            'admin' => "- Check staff status, bed occupancy, and BDT collections in Admin Governance.\n- Review fallback counts and recent audit log entries.",
            default => "- **Cardiology:** chest tightness or BP concerns\n- **Neurology:** headaches or dizziness\n- **Pediatrics:** child care & fever\n- **Orthopedics / Dermatology / Emergency:** joint, skin, or urgent care",
        };
    }

    /**
     * @param  array<string, mixed>  $contextPayload
     * @return array<string, string>|null
     */
    private function buildStructuredDraft(string $contextType, string $cleanMessage, array $contextPayload): ?array
    {
        if ($contextType !== 'soap') {
            return null;
        }

        return [
            'chief_complaint' => (string) ($contextPayload['chief_complaint'] ?? $cleanMessage),
            'history_of_illness' => 'Patient reports onset of symptoms prior to current OPD visit. Allergies and vitals reviewed.',
            'examination_findings' => 'Alert and oriented. Intake vitals verified.',
            'clinical_advice' => 'Follow prescribed regimen, monitor symptoms, and return on scheduled follow-up date if symptoms persist.',
        ];
    }
}
