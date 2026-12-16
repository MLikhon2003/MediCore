<?php

namespace App\Http\Controllers\Doctor;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDoctorShiftRequest;
use App\Models\DoctorShift;
use App\Models\DoctorShiftCounter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ShiftController extends Controller
{
    public function index(Request $request): View
    {
        $doctor = $request->user()?->doctor;
        abort_if(! $doctor, 403, 'Doctor profile not found.');

        $shifts = DoctorShift::query()
            ->where('doctor_id', $doctor->id)
            ->orderBy('day_of_week')
            ->orderBy('start_time')
            ->get();

        $todayCounters = DoctorShiftCounter::query()
            ->where('doctor_id', $doctor->id)
            ->whereDate('shift_date', now()->toDateString())
            ->get()
            ->keyBy('doctor_shift_id');

        return view('doctor.shifts', [
            'doctor' => $doctor->load('department', 'user'),
            'shifts' => $shifts,
            'todayCounters' => $todayCounters,
            'dayNames' => [
                0 => 'Sunday',
                1 => 'Monday',
                2 => 'Tuesday',
                3 => 'Wednesday',
                4 => 'Thursday',
                5 => 'Friday',
                6 => 'Saturday',
            ],
        ]);
    }

    public function store(StoreDoctorShiftRequest $request): RedirectResponse
    {
        $doctor = $request->user()?->doctor;
        abort_if(! $doctor, 403, 'Doctor profile not found.');

        $data = $request->validated();
        $start = $data['start_time'].':00';
        $end = $data['end_time'].':00';

        $overlaps = DoctorShift::query()
            ->where('doctor_id', $doctor->id)
            ->where('day_of_week', (int) $data['day_of_week'])
            ->where('is_active', true)
            ->where('start_time', '<', $end)
            ->where('end_time', '>', $start)
            ->exists();

        if ($overlaps) {
            throw ValidationException::withMessages([
                'start_time' => ['This shift overlaps with an existing active shift on the same day.'],
            ]);
        }

        DoctorShift::create([
            'doctor_id' => $doctor->id,
            'day_of_week' => (int) $data['day_of_week'],
            'shift_name' => (string) $data['shift_name'],
            'start_time' => $start,
            'end_time' => $end,
            'default_patient_limit' => (int) $data['default_patient_limit'],
            'is_active' => (bool) ($data['is_active'] ?? true),
        ]);

        return redirect()->route('doctor.shifts')
            ->with('status', 'Doctor shift added successfully.');
    }

    public function update(StoreDoctorShiftRequest $request, DoctorShift $shift): RedirectResponse
    {
        $doctor = $request->user()?->doctor;
        abort_if(! $doctor || (int) $shift->doctor_id !== (int) $doctor->id, 403);

        $data = $request->validated();
        $newLimit = (int) $data['default_patient_limit'];

        $maxBooked = (int) DoctorShiftCounter::query()
            ->where('doctor_shift_id', $shift->id)
            ->whereDate('shift_date', '>=', now()->toDateString())
            ->max('active_bookings_count');

        if ($newLimit < $maxBooked) {
            throw ValidationException::withMessages([
                'default_patient_limit' => ["Cannot lower limit below current active bookings ({$maxBooked})."],
            ]);
        }

        $shift->update([
            'day_of_week' => (int) $data['day_of_week'],
            'shift_name' => (string) $data['shift_name'],
            'start_time' => $data['start_time'].':00',
            'end_time' => $data['end_time'].':00',
            'default_patient_limit' => $newLimit,
            'is_active' => (bool) ($data['is_active'] ?? true),
        ]);

        DoctorShiftCounter::query()
            ->where('doctor_shift_id', $shift->id)
            ->whereDate('shift_date', '>=', now()->toDateString())
            ->update(['patient_limit' => $newLimit]);

        return redirect()->route('doctor.shifts')
            ->with('status', 'Shift schedule updated.');
    }
}
