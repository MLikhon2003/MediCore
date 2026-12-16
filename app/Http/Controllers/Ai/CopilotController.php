<?php

namespace App\Http\Controllers\Ai;

use App\Http\Controllers\Controller;
use App\Http\Requests\CopilotChatRequest;
use App\Models\AiInteraction;
use App\Models\Appointment;
use App\Models\Invoice;
use App\Services\GroqCopilotService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CopilotController extends Controller
{
    public function __construct(private readonly GroqCopilotService $groqCopilotService) {}

    public function chat(CopilotChatRequest $request): JsonResponse
    {
        $data = $request->validated();
        $user = $request->user();
        $contextType = (string) $data['context_type'];
        $entityId = isset($data['entity_id']) ? (int) $data['entity_id'] : null;

        $patient = null;
        $contextPayload = ['role' => $user?->role ?? 'public'];

        if ($user && $entityId) {
            if (in_array($contextType, ['soap', 'triage', 'patient_explain'], true)) {
                $appointment = Appointment::with(['patient', 'vital', 'consultation'])->find($entityId);
                if ($appointment && $this->canAccessAppointment($user->id, $user->role, $appointment)) {
                    $patient = $appointment->patient;
                    $contextPayload['chief_complaint'] = $appointment->reason_for_visit ?? $appointment->consultation?->chief_complaint;
                    if ($appointment->vital) {
                        $contextPayload['vitals'] = [
                            'bp' => "{$appointment->vital->bp_systolic}/{$appointment->vital->bp_diastolic}",
                            'pulse_bpm' => $appointment->vital->pulse_bpm,
                            'temperature_c' => $appointment->vital->temperature_c,
                            'spo2_percent' => $appointment->vital->spo2_percent,
                            'triage_level' => $appointment->vital->triage_level,
                            'red_flags' => $appointment->vital->red_flags_json,
                        ];
                    }
                    if ($patient?->allergies_text) {
                        $contextPayload['allergies'] = $patient->allergies_text;
                    }
                }
            } elseif ($contextType === 'billing') {
                $invoice = Invoice::with(['patient', 'items'])->find($entityId);
                if ($invoice && in_array($user->role, ['receptionist', 'admin'], true)) {
                    $patient = $invoice->patient;
                    $contextPayload['invoice'] = [
                        'subtotal_bdt' => $invoice->subtotal_bdt,
                        'discount_bdt' => $invoice->discount_bdt,
                        'total_bdt' => $invoice->total_bdt,
                        'paid_bdt' => $invoice->paid_bdt,
                        'display_currency' => $invoice->display_currency_code,
                        'item_count' => $invoice->items->count(),
                    ];
                }
            }
        }

        if (! $patient && $user?->patient) {
            $patient = $user->patient;
        }

        $result = $this->groqCopilotService->chat(
            contextType: $contextType,
            message: (string) $data['message'],
            user: $user,
            patient: $patient,
            contextPayload: $contextPayload,
        );

        return response()->json($result, 200);
    }

    public function accept(Request $request, AiInteraction $interaction): JsonResponse
    {
        if ($interaction->user_id !== null && $interaction->user_id !== $request->user()?->id) {
            abort(403);
        }

        $interaction->update(['accepted_by_user' => true]);

        return response()->json(['accepted' => true]);
    }

    private function canAccessAppointment(int $userId, string $role, Appointment $appointment): bool
    {
        if (in_array($role, ['admin', 'receptionist'], true)) {
            return true;
        }

        if ($role === 'doctor') {
            return $appointment->doctor?->user_id === $userId;
        }

        return $role === 'patient' && $appointment->patient?->user_id === $userId;
    }
}
