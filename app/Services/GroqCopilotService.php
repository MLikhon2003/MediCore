<?php

namespace App\Services;

use App\Models\AiInteraction;
use App\Models\Patient;
use App\Models\SystemSetting;
use App\Models\User;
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
        $cleanContextJson = $this->scrubPhi((string) json_encode($contextPayload, JSON_UNESCAPED_UNICODE), $patient);

        $apiKey = $this->resolveApiKey();
        $primaryModel = $this->resolvePrimaryModel();
        $fallbackModel = $this->resolveFallbackModel();
        $enabled = $this->isEnabled();

        $reply = null;
        $modelUsed = $primaryModel;
        $promptTokens = null;
        $completionTokens = null;
        $wasFallback = false;

        if ($enabled && $apiKey !== '') {
            foreach ([$primaryModel, $fallbackModel] as $attemptIndex => $candidateModel) {
                try {
                    $response = Http::timeout((int) config('services.groq.timeout', 8))
                        ->withToken($apiKey)
                        ->acceptJson()
                        ->post(rtrim((string) config('services.groq.base_url'), '/').'/chat/completions', [
                            'model' => $candidateModel,
                            'temperature' => 0.2,
                            'max_tokens' => 450,
                            'messages' => [
                                ['role' => 'system', 'content' => $this->systemPromptFor($contextType)],
                                ['role' => 'user', 'content' => "Context (de-identified): {$cleanContextJson}\n\nRequest: {$cleanMessage}"],
                            ],
                        ]);

                    if ($response->successful()) {
                        $body = $response->json();
                        $content = data_get($body, 'choices.0.message.content');
                        if (is_string($content) && trim($content) !== '') {
                            $reply = trim($content);
                            $modelUsed = $candidateModel;
                            $promptTokens = data_get($body, 'usage.prompt_tokens');
                            $completionTokens = data_get($body, 'usage.completion_tokens');
                            $wasFallback = $attemptIndex > 0;
                            break;
                        }
                    }
                } catch (Throwable) {
                    // Fall through to secondary model or deterministic template fallback.
                }
            }
        }

        if ($reply === null) {
            $wasFallback = true;
            $modelUsed = (! $enabled || $apiKey === '') ? 'deterministic-template' : $fallbackModel;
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
     * @return array{ok: bool, latency_ms: int, model: string, message: string}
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
            $response = Http::timeout((int) config('services.groq.timeout', 8))
                ->withToken($apiKey)
                ->acceptJson()
                ->post(rtrim((string) config('services.groq.base_url', 'https://api.groq.com/openai/v1'), '/').'/chat/completions', [
                    'model' => $model,
                    'max_tokens' => 5,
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

    public function resolveApiKey(): string
    {
        return (string) (SystemSetting::getSecret('groq_api_key') ?: config('services.groq.api_key', ''));
    }

    public function resolvePrimaryModel(): string
    {
        return (string) (SystemSetting::getValue('groq_model_primary') ?: config('services.groq.model_primary', 'llama-3.3-70b-versatile'));
    }

    public function resolveFallbackModel(): string
    {
        return (string) (SystemSetting::getValue('groq_model_fallback') ?: config('services.groq.model_fallback', 'llama-3.1-8b-instant'));
    }

    public function isEnabled(): bool
    {
        return SystemSetting::getValue('groq_enabled', '1') !== '0';
    }

    private function systemPromptFor(string $contextType): string
    {
        return match ($contextType) {
            'soap' => 'You are a clinical documentation assistant. Draft concise SOAP note suggestions from de-identified vitals and complaints. Never invent measurements or claim a final diagnosis.',
            'triage' => 'You are an OPD triage assistant. Summarize vital sign priorities concisely without diagnosing.',
            'billing' => 'You are a hospital billing audit helper. Check itemized BDT/multi-currency calculations clearly.',
            'patient_explain' => 'You explain completed visit summaries in warm, plain English for patients without diagnosing new conditions.',
            default => 'You are MediCore Hospital department guide. Suggest the most relevant hospital department(s) for user symptoms without diagnosing.',
        };
    }

    /**
     * @param  array<string, mixed>  $contextPayload
     */
    private function deterministicFallbackReply(string $contextType, string $cleanMessage, array $contextPayload): string
    {
        return match ($contextType) {
            'soap' => "AI assistant is using offline clinical template mode.\n• Subjective: ".($contextPayload['chief_complaint'] ?? $cleanMessage)."\n• Objective: Review recorded intake vitals and focused exam.\n• Assessment & Plan: Confirm differential diagnosis and follow-up schedule manually.",
            'triage' => 'AI assistant is temporarily busy. Deterministic vital red-flag thresholds (BP >= 180/120, Temp >= 39.5°C, SpO2 < 92%) remain active; prioritize urgent/critical patients manually.',
            'billing' => 'AI billing check unavailable. Verify BDT line-item math, 12:00 PM noon-cutoff IPD segments, and receptionist 10%/500 BDT cap directly on the ledger.',
            'patient_explain' => 'Your visit notes summarize your doctor\'s recorded symptoms, vital signs, diagnosis, and follow-up instructions. Contact MediCore reception or your specialist for personalized medical clarification.',
            default => 'Based on your inquiry, please browse Cardiology (chest/BP), Neurology (headache/dizziness), Pediatrics (child care), Orthopedics (joints/bones), Dermatology (skin), or Emergency Care (urgent symptoms) in our Doctor Directory.',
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
