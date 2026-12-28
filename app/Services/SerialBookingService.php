<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\DoctorShift;
use App\Models\DoctorShiftCounter;
use App\Models\Patient;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

class SerialBookingService
{
    public function bookSerial(
        Patient $patient,
        Doctor $doctor,
        DoctorShift $shift,
        string $shiftDate,
        string $bookingSource = 'online',
        ?string $reasonForVisit = null
    ): Appointment {
        $normalizedDate = Carbon::parse($shiftDate)->toDateString();

        if ((int) $shift->doctor_id !== (int) $doctor->id || ! $shift->is_active) {
            throw ValidationException::withMessages([
                'doctor_shift_id' => ['The selected shift is not active for this doctor.'],
            ]);
        }

        if ((int) $shift->day_of_week !== Carbon::parse($normalizedDate)->dayOfWeek) {
            throw ValidationException::withMessages([
                'appointment_date' => ['The selected date does not match the shift day of week.'],
            ]);
        }

        return DB::transaction(function () use ($patient, $doctor, $shift, $normalizedDate, $bookingSource, $reasonForVisit): Appointment {
            $counter = $this->getOrCreateLockedCounter($doctor, $shift, $normalizedDate);

            if ($counter->status !== 'open') {
                throw new HttpException(409, 'This shift is closed for bookings.');
            }

            $duplicateExists = Appointment::query()
                ->where('patient_id', $patient->id)
                ->where('doctor_id', $doctor->id)
                ->where('doctor_shift_id', $shift->id)
                ->whereDate('appointment_date', $normalizedDate)
                ->whereIn('status', ['booked', 'checked_in', 'in_consultation'])
                ->exists();

            if ($duplicateExists) {
                throw ValidationException::withMessages([
                    'doctor_shift_id' => ['You already have an active booking for this doctor shift on the selected date.'],
                ]);
            }

            if ($counter->active_bookings_count >= $counter->patient_limit) {
                throw new HttpException(409, 'This shift just reached full capacity.');
            }

            $nextSerial = $counter->last_issued_serial + 1;
            $maxQueueOrder = (int) Appointment::query()
                ->where('shift_counter_id', $counter->id)
                ->max('queue_order');

            $counter->update([
                'last_issued_serial' => $nextSerial,
                'active_bookings_count' => $counter->active_bookings_count + 1,
            ]);

            return Appointment::create([
                'patient_id' => $patient->id,
                'doctor_id' => $doctor->id,
                'doctor_shift_id' => $shift->id,
                'shift_counter_id' => $counter->id,
                'appointment_date' => $normalizedDate,
                'serial_number' => $nextSerial,
                'queue_order' => max($nextSerial, $maxQueueOrder + 1),
                'booking_source' => $bookingSource,
                'status' => 'booked',
                'reason_for_visit' => $reasonForVisit,
            ]);
        });
    }

    public function cancelAppointment(Appointment $appointment, bool $bypassTwoHourRule = false): Appointment
    {
        return DB::transaction(function () use ($appointment, $bypassTwoHourRule): Appointment {
            /** @var Appointment $locked */
            $locked = Appointment::query()
                ->with(['doctorShift', 'shiftCounter'])
                ->whereKey($appointment->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== 'booked') {
                throw ValidationException::withMessages([
                    'appointment' => ['Only booked appointments that have not started can be cancelled.'],
                ]);
            }

            if (! $bypassTwoHourRule) {
                $shiftStart = $this->resolveShiftStart($locked);
                if (now()->greaterThan($shiftStart->copy()->subHours(2))) {
                    throw new HttpException(422, 'Online cancellation closes 2 hours before shift start. Please contact reception.');
                }
            }

            /** @var DoctorShiftCounter $counter */
            $counter = DoctorShiftCounter::query()
                ->whereKey($locked->shift_counter_id)
                ->lockForUpdate()
                ->firstOrFail();

            // Reopen shift capacity WITHOUT decrementing last_issued_serial so existing serials never shift.
            $counter->update([
                'active_bookings_count' => max(0, $counter->active_bookings_count - 1),
            ]);

            $locked->update([
                'status' => 'cancelled',
                'cancelled_at' => now(),
            ]);

            return $locked->fresh();
        });
    }

    public function canPatientCancelOnline(Appointment $appointment): bool
    {
        if ($appointment->status !== 'booked' || ! $appointment->doctorShift) {
            return false;
        }

        return now()->lessThanOrEqualTo($this->resolveShiftStart($appointment)->subHours(2));
    }

    /**
     * @return array<string, mixed>
     */
    public function getAvailability(DoctorShift $shift, string $shiftDate): array
    {
        $normalizedDate = Carbon::parse($shiftDate)->toDateString();

        $counter = DoctorShiftCounter::query()
            ->where('doctor_id', $shift->doctor_id)
            ->where('doctor_shift_id', $shift->id)
            ->whereDate('shift_date', $normalizedDate)
            ->first();

        return $this->formatAvailability($shift, $normalizedDate, $counter);
    }

    /**
     * Batch-resolve shift availability across multiple (shift, date) pairs in a single query.
     *
     * @param  array<int, array{shift: DoctorShift, date: string}>  $items
     * @return array<string, array<string, mixed>>
     */
    public function getAvailabilityBatch(array $items): array
    {
        if ($items === []) {
            return [];
        }

        $shiftIds = [];
        $dates = [];

        foreach ($items as $item) {
            $shiftIds[$item['shift']->id] = (int) $item['shift']->id;
            $normalizedDate = Carbon::parse($item['date'])->toDateString();
            $dates[$normalizedDate] = $normalizedDate;
        }

        $counters = DoctorShiftCounter::query()
            ->whereIn('doctor_shift_id', array_values($shiftIds))
            ->whereIn(DB::raw('DATE(shift_date)'), array_values($dates))
            ->get()
            ->keyBy(static function (DoctorShiftCounter $counter): string {
                $dateStr = $counter->shift_date instanceof Carbon
                    ? $counter->shift_date->toDateString()
                    : Carbon::parse((string) $counter->shift_date)->toDateString();

                return "{$counter->doctor_shift_id}|{$dateStr}";
            });

        $results = [];
        foreach ($items as $item) {
            $shift = $item['shift'];
            $normalizedDate = Carbon::parse($item['date'])->toDateString();
            $key = "{$shift->id}|{$normalizedDate}";
            $results[$key] = $this->formatAvailability($shift, $normalizedDate, $counters->get($key));
        }

        return $results;
    }

    /**
     * @return array<string, mixed>
     */
    private function formatAvailability(DoctorShift $shift, string $normalizedDate, ?DoctorShiftCounter $counter): array
    {
        $limit = $counter?->patient_limit ?? $shift->default_patient_limit;
        $booked = $counter?->active_bookings_count ?? 0;
        $lastSerial = $counter?->last_issued_serial ?? 0;

        return [
            'date' => $normalizedDate,
            'limit' => $limit,
            'booked' => $booked,
            'remaining' => max(0, $limit - $booked),
            'next_serial' => $lastSerial + 1,
            'status' => $counter?->status ?? ($shift->is_active ? 'open' : 'closed'),
        ];
    }

    private function getOrCreateLockedCounter(Doctor $doctor, DoctorShift $shift, string $normalizedDate): DoctorShiftCounter
    {
        $counter = DoctorShiftCounter::query()
            ->where('doctor_id', $doctor->id)
            ->where('doctor_shift_id', $shift->id)
            ->whereDate('shift_date', $normalizedDate)
            ->lockForUpdate()
            ->first();

        if ($counter) {
            return $counter;
        }

        try {
            DoctorShiftCounter::create([
                'doctor_id' => $doctor->id,
                'doctor_shift_id' => $shift->id,
                'shift_date' => $normalizedDate,
                'patient_limit' => $shift->default_patient_limit,
                'last_issued_serial' => 0,
                'active_bookings_count' => 0,
                'status' => 'open',
            ]);
        } catch (QueryException $exception) {
            // Concurrent request inserted the counter first; proceed to lock and read it.
            if (! in_array((string) $exception->getCode(), ['23000', '23505'], true)) {
                throw $exception;
            }
        }

        return DoctorShiftCounter::query()
            ->where('doctor_id', $doctor->id)
            ->where('doctor_shift_id', $shift->id)
            ->whereDate('shift_date', $normalizedDate)
            ->lockForUpdate()
            ->firstOrFail();
    }

    private function resolveShiftStart(Appointment $appointment): Carbon
    {
        $dateString = $appointment->appointment_date instanceof Carbon
            ? $appointment->appointment_date->toDateString()
            : Carbon::parse((string) $appointment->appointment_date)->toDateString();

        $startTime = (string) $appointment->doctorShift->start_time;

        return Carbon::parse("{$dateString} {$startTime}");
    }
}
