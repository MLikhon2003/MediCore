<?php

namespace App\Services;

use App\Models\Admission;
use App\Models\Bed;
use App\Models\Doctor;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Patient;
use App\Models\User;
use App\Models\WardStay;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InpatientBillingService
{
    public function calculateBilledDays(Carbon $startedAt, Carbon $endedAt): int
    {
        $tz = (string) config('app.timezone', 'Asia/Dhaka');
        $start = $startedAt->copy()->timezone($tz);
        $end = $endedAt->copy()->timezone($tz);

        if ($end->lessThanOrEqualTo($start)) {
            return 1;
        }

        $noon = $start->copy()->startOfDay()->setTime(12, 0, 0);
        if ($noon->lessThanOrEqualTo($start)) {
            $noon->addDay();
        }

        $crossed = 0;
        while ($noon->lessThanOrEqualTo($end)) {
            $crossed++;
            $noon->addDay();
        }

        return max(1, $crossed);
    }

    public function admitPatient(
        Patient $patient,
        Doctor $admittingDoctor,
        Bed $bed,
        string $admissionReason,
        ?Carbon $admittedAt = null,
        ?int $linkedAppointmentId = null
    ): Admission {
        $tz = (string) config('app.timezone', 'Asia/Dhaka');
        $at = ($admittedAt ?? now())->copy()->timezone($tz);

        return DB::transaction(function () use ($patient, $admittingDoctor, $bed, $admissionReason, $at, $linkedAppointmentId): Admission {
            /** @var Bed $lockedBed */
            $lockedBed = Bed::query()->with('ward')->whereKey($bed->id)->lockForUpdate()->firstOrFail();

            if ($lockedBed->status !== 'available') {
                throw ValidationException::withMessages([
                    'bed_id' => ["Bed {$lockedBed->bed_number} is not available for admission."],
                ]);
            }

            $activeExists = Admission::query()
                ->where('patient_id', $patient->id)
                ->where('status', 'admitted')
                ->exists();

            if ($activeExists) {
                throw ValidationException::withMessages([
                    'patient_id' => ['This patient already has an active inpatient admission.'],
                ]);
            }

            $admission = Admission::create([
                'admission_code' => $this->generateNextAdmissionCode(),
                'patient_id' => $patient->id,
                'admitting_doctor_id' => $admittingDoctor->id,
                'linked_appointment_id' => $linkedAppointmentId,
                'current_bed_id' => $lockedBed->id,
                'admitted_at' => $at,
                'status' => 'admitted',
                'admission_reason' => $admissionReason,
            ]);

            $lockedBed->update([
                'status' => 'occupied',
                'current_admission_id' => $admission->id,
            ]);

            WardStay::create([
                'admission_id' => $admission->id,
                'ward_id' => $lockedBed->ward_id,
                'bed_id' => $lockedBed->id,
                'started_at' => $at,
                'daily_rate_bdt_snapshot' => $lockedBed->ward->daily_rate_bdt,
                'billed_days' => 1,
            ]);

            return $admission->fresh(['currentBed.ward', 'wardStays']);
        });
    }

    public function transferWard(Admission $admission, Bed $targetBed, ?Carbon $transferredAt = null): WardStay
    {
        $tz = (string) config('app.timezone', 'Asia/Dhaka');
        $at = ($transferredAt ?? now())->copy()->timezone($tz);

        return DB::transaction(function () use ($admission, $targetBed, $at): WardStay {
            /** @var Admission $lockedAdmission */
            $lockedAdmission = Admission::query()->whereKey($admission->id)->lockForUpdate()->firstOrFail();

            if ($lockedAdmission->status !== 'admitted') {
                throw ValidationException::withMessages([
                    'admission' => ['Only currently admitted patients can be transferred.'],
                ]);
            }

            if ((int) $lockedAdmission->current_bed_id === (int) $targetBed->id) {
                throw ValidationException::withMessages([
                    'target_bed_id' => ['Patient is already assigned to this bed.'],
                ]);
            }

            $bedIds = array_values(array_unique(array_filter([
                (int) $lockedAdmission->current_bed_id,
                (int) $targetBed->id,
            ])));
            sort($bedIds);

            $lockedBeds = Bed::query()
                ->with('ward')
                ->whereIn('id', $bedIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            /** @var Bed $lockedTarget */
            $lockedTarget = $lockedBeds->get($targetBed->id);
            if (! $lockedTarget || $lockedTarget->status !== 'available') {
                throw ValidationException::withMessages([
                    'target_bed_id' => ['The destination bed is no longer available.'],
                ]);
            }

            /** @var WardStay|null $activeStay */
            $activeStay = WardStay::query()
                ->where('admission_id', $lockedAdmission->id)
                ->whereNull('ended_at')
                ->lockForUpdate()
                ->first();

            if ($activeStay) {
                $days = $this->calculateBilledDays($activeStay->started_at, $at);
                $activeStay->update([
                    'ended_at' => $at,
                    'billed_days' => $days,
                ]);
            }

            if ($lockedAdmission->current_bed_id) {
                $oldBed = $lockedBeds->get((int) $lockedAdmission->current_bed_id);
                $oldBed?->update([
                    'status' => 'available',
                    'current_admission_id' => null,
                ]);
            }

            $lockedTarget->update([
                'status' => 'occupied',
                'current_admission_id' => $lockedAdmission->id,
            ]);

            $lockedAdmission->update([
                'current_bed_id' => $lockedTarget->id,
            ]);

            return WardStay::create([
                'admission_id' => $lockedAdmission->id,
                'ward_id' => $lockedTarget->ward_id,
                'bed_id' => $lockedTarget->id,
                'started_at' => $at,
                'daily_rate_bdt_snapshot' => $lockedTarget->ward->daily_rate_bdt,
                'billed_days' => 1,
            ]);
        });
    }

    public function dischargePatient(
        Admission $admission,
        User $actor,
        ?string $dischargeSummary = null,
        ?Carbon $dischargedAt = null
    ): Invoice {
        $tz = (string) config('app.timezone', 'Asia/Dhaka');
        $at = ($dischargedAt ?? now())->copy()->timezone($tz);

        return DB::transaction(function () use ($admission, $actor, $dischargeSummary, $at): Invoice {
            /** @var Admission $lockedAdmission */
            $lockedAdmission = Admission::query()->whereKey($admission->id)->lockForUpdate()->firstOrFail();

            if ($lockedAdmission->status !== 'admitted') {
                throw ValidationException::withMessages([
                    'admission' => ['This admission has already been discharged.'],
                ]);
            }

            /** @var WardStay|null $activeStay */
            $activeStay = WardStay::query()
                ->where('admission_id', $lockedAdmission->id)
                ->whereNull('ended_at')
                ->lockForUpdate()
                ->first();

            if ($activeStay) {
                $activeStay->update([
                    'ended_at' => $at,
                    'billed_days' => $this->calculateBilledDays($activeStay->started_at, $at),
                ]);
            }

            if ($lockedAdmission->current_bed_id) {
                Bed::query()->whereKey($lockedAdmission->current_bed_id)->lockForUpdate()->update([
                    'status' => 'available',
                    'current_admission_id' => null,
                ]);
            }

            $lockedAdmission->update([
                'status' => 'discharged',
                'discharged_at' => $at,
                'discharge_summary' => $dischargeSummary,
                'current_bed_id' => null,
            ]);

            $stays = WardStay::query()
                ->with(['ward', 'bed'])
                ->where('admission_id', $lockedAdmission->id)
                ->orderBy('started_at')
                ->get();

            $subtotalBdt = '0.00';
            foreach ($stays as $stay) {
                $line = bcmul((string) $stay->billed_days, (string) $stay->daily_rate_bdt_snapshot, 2);
                $subtotalBdt = bcadd($subtotalBdt, $line, 2);
            }

            $invoice = Invoice::create([
                'invoice_number' => $this->generateNextInvoiceNumber(),
                'patient_id' => $lockedAdmission->patient_id,
                'admission_id' => $lockedAdmission->id,
                'created_by' => $actor->id,
                'subtotal_bdt' => $subtotalBdt,
                'discount_bdt' => '0.00',
                'total_bdt' => $subtotalBdt,
                'paid_bdt' => '0.00',
                'display_currency_code' => 'BDT',
                'exchange_rate_snapshot' => '1.000000',
                'status' => 'unpaid',
            ]);

            foreach ($stays as $stay) {
                $line = bcmul((string) $stay->billed_days, (string) $stay->daily_rate_bdt_snapshot, 2);
                InvoiceItem::create([
                    'invoice_id' => $invoice->id,
                    'item_type' => 'bed_stay',
                    'description' => "{$stay->ward?->name} ({$stay->bed?->bed_number}) — {$stay->billed_days} day(s)",
                    'quantity' => (string) $stay->billed_days,
                    'unit_price_bdt' => (string) $stay->daily_rate_bdt_snapshot,
                    'line_total_bdt' => $line,
                ]);
            }

            return $invoice->fresh(['items', 'patient']);
        });
    }

    private function generateNextAdmissionCode(): string
    {
        $year = now()->format('Y');
        $prefix = "ADM-{$year}-";

        $latest = Admission::query()
            ->where('admission_code', 'like', "{$prefix}%")
            ->orderByDesc('id')
            ->lockForUpdate()
            ->value('admission_code');

        $nextNumber = 1;
        if (is_string($latest) && preg_match('/(\d+)$/', $latest, $matches)) {
            $nextNumber = ((int) $matches[1]) + 1;
        }

        return $prefix.str_pad((string) $nextNumber, 5, '0', STR_PAD_LEFT);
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
