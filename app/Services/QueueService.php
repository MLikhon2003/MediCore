<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\Consultation;
use App\Models\Doctor;
use App\Models\DoctorShift;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Patient;
use App\Models\PatientVital;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class QueueService
{
    public function __construct(
        private readonly SerialBookingService $serialBookingService,
        private readonly WalkInClaimService $walkInClaimService,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     * @return array{patient: Patient, appointment: Appointment, claim_code: string}
     */
    public function registerWalkIn(array $data): array
    {
        return DB::transaction(function () use ($data): array {
            $claimCode = $this->generateClaimCode();

            $patient = Patient::create([
                'user_id' => null,
                'patient_code' => $this->walkInClaimService->generateNextPatientCode(),
                'claim_code_hash' => Hash::make($claimCode),
                'full_name' => (string) $data['full_name'],
                'phone' => (string) $data['phone'],
                'date_of_birth' => (string) $data['date_of_birth'],
                'gender' => (string) $data['gender'],
                'blood_group' => $data['blood_group'] ?? null,
                'allergies_text' => $data['allergies_text'] ?? null,
            ]);

            /** @var Doctor $doctor */
            $doctor = Doctor::findOrFail((int) $data['doctor_id']);
            /** @var DoctorShift $shift */
            $shift = DoctorShift::findOrFail((int) $data['doctor_shift_id']);

            $appointment = $this->serialBookingService->bookSerial(
                patient: $patient,
                doctor: $doctor,
                shift: $shift,
                shiftDate: (string) $data['appointment_date'],
                bookingSource: 'walk_in',
                reasonForVisit: $data['reason_for_visit'] ?? null,
            );

            return [
                'patient' => $patient,
                'appointment' => $appointment,
                'claim_code' => $claimCode,
            ];
        });
    }

    /**
     * Deterministic vital red-flag triage evaluation.
     *
     * @param  array<string, mixed>  $vitals
     * @return array{triage_level: string, flags: array<int, string>}
     */
    public function evaluateVitalsRedFlags(array $vitals): array
    {
        $flags = [];
        $level = 'normal';

        $systolic = isset($vitals['bp_systolic']) ? (int) $vitals['bp_systolic'] : null;
        $diastolic = isset($vitals['bp_diastolic']) ? (int) $vitals['bp_diastolic'] : null;
        $temp = isset($vitals['temperature_c']) ? (float) $vitals['temperature_c'] : null;
        $spo2 = isset($vitals['spo2_percent']) ? (int) $vitals['spo2_percent'] : null;
        $pulse = isset($vitals['pulse_bpm']) ? (int) $vitals['pulse_bpm'] : null;

        if (($systolic !== null && $systolic >= 180) || ($diastolic !== null && $diastolic >= 120)) {
            $flags[] = "Hypertensive crisis threshold ({$systolic}/{$diastolic} mmHg)";
            $level = 'critical';
        } elseif (($systolic !== null && $systolic >= 140) || ($diastolic !== null && $diastolic >= 90)) {
            $flags[] = "Elevated blood pressure ({$systolic}/{$diastolic} mmHg)";
            $level = $level === 'critical' ? 'critical' : 'urgent';
        }

        if ($temp !== null && $temp >= 39.5) {
            $flags[] = "High fever ({$temp}°C)";
            $level = 'critical';
        } elseif ($temp !== null && $temp >= 38.0) {
            $flags[] = "Febrile temperature ({$temp}°C)";
            $level = $level === 'critical' ? 'critical' : 'urgent';
        }

        if ($spo2 !== null && $spo2 < 92) {
            $flags[] = "Critical hypoxemia (SpO2 {$spo2}%)";
            $level = 'critical';
        } elseif ($spo2 !== null && $spo2 < 95) {
            $flags[] = "Borderline oxygen saturation (SpO2 {$spo2}%)";
            $level = $level === 'critical' ? 'critical' : 'urgent';
        }

        if ($pulse !== null && ($pulse >= 130 || $pulse <= 40)) {
            $flags[] = "Critical heart rate ({$pulse} bpm)";
            $level = 'critical';
        } elseif ($pulse !== null && $pulse >= 110) {
            $flags[] = "Tachycardia ({$pulse} bpm)";
            $level = $level === 'critical' ? 'critical' : 'urgent';
        }

        return [
            'triage_level' => $level,
            'flags' => $flags,
        ];
    }

    /**
     * @param  array<string, mixed>  $vitals
     */
    public function checkInWithVitals(Appointment $appointment, array $vitals, User $actor): PatientVital
    {
        if (! in_array($appointment->status, ['booked', 'checked_in'], true)) {
            throw ValidationException::withMessages([
                'appointment' => ['Only booked appointments can be checked in.'],
            ]);
        }

        return DB::transaction(function () use ($appointment, $vitals, $actor): PatientVital {
            $triage = $this->evaluateVitalsRedFlags($vitals);

            $vital = PatientVital::updateOrCreate(
                ['appointment_id' => $appointment->id],
                [
                    'patient_id' => $appointment->patient_id,
                    'recorded_by' => $actor->id,
                    'bp_systolic' => $vitals['bp_systolic'] ?? null,
                    'bp_diastolic' => $vitals['bp_diastolic'] ?? null,
                    'pulse_bpm' => $vitals['pulse_bpm'] ?? null,
                    'temperature_c' => $vitals['temperature_c'] ?? null,
                    'spo2_percent' => $vitals['spo2_percent'] ?? null,
                    'weight_kg' => $vitals['weight_kg'] ?? null,
                    'triage_level' => $triage['triage_level'],
                    'red_flags_json' => $triage['flags'],
                ]
            );

            $appointment->update([
                'status' => 'checked_in',
                'checked_in_at' => $appointment->checked_in_at ?? now(),
            ]);

            return $vital;
        });
    }

    public function callAppointment(Appointment $appointment): Appointment
    {
        return DB::transaction(function () use ($appointment): Appointment {
            /** @var Appointment $locked */
            $locked = Appointment::query()->whereKey($appointment->id)->lockForUpdate()->firstOrFail();

            if (! in_array($locked->status, ['checked_in', 'booked'], true)) {
                throw ValidationException::withMessages([
                    'appointment' => ['Only waiting appointments can be called into consultation.'],
                ]);
            }

            $locked->update([
                'status' => 'in_consultation',
                'checked_in_at' => $locked->checked_in_at ?? now(),
            ]);

            return $locked->fresh();
        });
    }

    public function skipToEnd(Appointment $appointment): Appointment
    {
        return DB::transaction(function () use ($appointment): Appointment {
            /** @var Appointment $locked */
            $locked = Appointment::query()->whereKey($appointment->id)->lockForUpdate()->firstOrFail();

            if (! in_array($locked->status, ['booked', 'checked_in', 'in_consultation'], true)) {
                throw ValidationException::withMessages([
                    'appointment' => ['Completed or cancelled appointments cannot be skipped.'],
                ]);
            }

            $maxQueueOrder = (int) Appointment::query()
                ->where('shift_counter_id', $locked->shift_counter_id)
                ->max('queue_order');

            // Preserve original serial_number while moving queue_order to the end.
            $locked->update([
                'status' => 'checked_in',
                'queue_order' => $maxQueueOrder + 1,
            ]);

            return $locked->fresh();
        });
    }

    public function markNoShow(Appointment $appointment): Appointment
    {
        return DB::transaction(function () use ($appointment): Appointment {
            /** @var Appointment $locked */
            $locked = Appointment::query()->whereKey($appointment->id)->lockForUpdate()->firstOrFail();

            if (! in_array($locked->status, ['booked', 'checked_in', 'in_consultation'], true)) {
                throw ValidationException::withMessages([
                    'appointment' => ['Appointment is already finalized.'],
                ]);
            }

            $locked->update(['status' => 'no_show']);

            return $locked->fresh();
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function completeConsultation(Appointment $appointment, array $data, Doctor $doctor): Consultation
    {
        return DB::transaction(function () use ($appointment, $data, $doctor): Consultation {
            /** @var Appointment $locked */
            $locked = Appointment::query()
                ->with(['doctor.department'])
                ->whereKey($appointment->id)
                ->lockForUpdate()
                ->firstOrFail();

            $consultation = Consultation::updateOrCreate(
                ['appointment_id' => $locked->id],
                [
                    'doctor_id' => $doctor->id,
                    'patient_id' => $locked->patient_id,
                    'chief_complaint' => (string) $data['chief_complaint'],
                    'history_of_illness' => $data['history_of_illness'] ?? null,
                    'examination_findings' => $data['examination_findings'] ?? null,
                    'diagnosis' => (string) $data['diagnosis'],
                    'clinical_advice' => $data['clinical_advice'] ?? null,
                    'follow_up_date' => $data['follow_up_date'] ?? null,
                    'ai_draft_used' => (bool) ($data['ai_draft_used'] ?? false),
                ]
            );

            $locked->update([
                'status' => 'completed',
                'completed_at' => now(),
            ]);

            $existingInvoice = Invoice::query()->where('appointment_id', $locked->id)->first();
            if (! $existingInvoice) {
                $fee = (float) $doctor->consultation_fee_bdt;
                $invoice = Invoice::create([
                    'invoice_number' => $this->generateNextInvoiceNumber(),
                    'patient_id' => $locked->patient_id,
                    'appointment_id' => $locked->id,
                    'created_by' => $doctor->user_id,
                    'subtotal_bdt' => $fee,
                    'discount_bdt' => 0.00,
                    'total_bdt' => $fee,
                    'paid_bdt' => 0.00,
                    'display_currency_code' => 'BDT',
                    'exchange_rate_snapshot' => 1.000000,
                    'status' => 'unpaid',
                ]);

                $departmentName = $locked->doctor?->department?->name ?? 'OPD';
                $doctorName = $locked->doctor?->user?->name ?? 'Specialist';

                InvoiceItem::create([
                    'invoice_id' => $invoice->id,
                    'item_type' => 'consultation',
                    'description' => "{$departmentName} OPD Consultation — {$doctorName}",
                    'quantity' => 1.00,
                    'unit_price_bdt' => $fee,
                    'line_total_bdt' => $fee,
                ]);
            }

            return $consultation;
        });
    }

    private function generateClaimCode(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $code = '';

        for ($i = 0; $i < 6; $i++) {
            $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }

        return $code;
    }

    private function generateNextInvoiceNumber(): string
    {
        $year = now()->format('Y');
        $prefix = "INV-{$year}-";

        $latest = Invoice::query()
            ->where('invoice_number', 'like', "{$prefix}%")
            ->orderByDesc('id')
            ->lockForUpdate()
            ->value('invoice_number');

        $nextNumber = 1;
        if (is_string($latest) && preg_match('/(\d+)$/', $latest, $matches)) {
            $nextNumber = ((int) $matches[1]) + 1;
        }

        return $prefix.str_pad((string) $nextNumber, 5, '0', STR_PAD_LEFT);
    }
}
