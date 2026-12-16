<?php

namespace App\Http\Controllers\Patient;

use App\Http\Controllers\Controller;
use App\Http\Requests\BookAppointmentRequest;
use App\Models\Admission;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\DoctorShift;
use App\Services\SerialBookingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AppointmentController extends Controller
{
    public function __construct(private readonly SerialBookingService $serialBookingService) {}

    public function dashboard(Request $request): View
    {
        $patient = $request->user()?->patient;
        abort_if(! $patient, 403, 'Patient profile not found.');

        $appointments = Appointment::query()
            ->with(['doctor.user', 'doctor.department', 'doctorShift', 'vital', 'consultation', 'invoice'])
            ->where('patient_id', $patient->id)
            ->orderByDesc('appointment_date')
            ->orderByDesc('id')
            ->get()
            ->map(function (Appointment $appointment): Appointment {
                $appointment->setAttribute(
                    'can_cancel_online',
                    $this->serialBookingService->canPatientCancelOnline($appointment)
                );

                return $appointment;
            });

        $admissions = Admission::query()
            ->with(['currentBed.ward', 'admittingDoctor.user', 'wardStays.ward', 'wardStays.bed'])
            ->where('patient_id', $patient->id)
            ->orderByDesc('admitted_at')
            ->get();

        return view('patient.dashboard', [
            'patient' => $patient,
            'appointments' => $appointments,
            'admissions' => $admissions,
        ]);
    }

    public function visits(Request $request): View
    {
        $patient = $request->user()?->patient;
        abort_if(! $patient, 403, 'Patient profile not found.');

        $visits = Appointment::query()
            ->with(['doctor.user', 'doctor.department', 'vital', 'consultation', 'invoice'])
            ->where('patient_id', $patient->id)
            ->whereIn('status', ['completed', 'checked_in', 'in_consultation'])
            ->orderByDesc('appointment_date')
            ->get();

        return view('patient.visits', [
            'patient' => $patient,
            'visits' => $visits,
        ]);
    }

    public function store(BookAppointmentRequest $request): RedirectResponse
    {
        Gate::authorize('create', Appointment::class);

        $patient = $request->user()?->patient;
        abort_if(! $patient, 403, 'Patient profile not found.');

        $data = $request->validated();
        $doctor = Doctor::findOrFail((int) $data['doctor_id']);
        $shift = DoctorShift::findOrFail((int) $data['doctor_shift_id']);

        $appointment = $this->serialBookingService->bookSerial(
            patient: $patient,
            doctor: $doctor,
            shift: $shift,
            shiftDate: (string) $data['appointment_date'],
            bookingSource: 'online',
            reasonForVisit: $data['reason_for_visit'] ?? null,
        );

        return redirect()->route('patient.dashboard')
            ->with('status', "Booked Serial {$appointment->formattedSerial()} with {$doctor->user?->name} on {$appointment->appointment_date->toDateString()}.");
    }

    public function cancel(Appointment $appointment): RedirectResponse
    {
        Gate::authorize('cancel', $appointment);

        $this->serialBookingService->cancelAppointment($appointment, bypassTwoHourRule: false);

        return redirect()->route('patient.dashboard')
            ->with('status', "Appointment {$appointment->formattedSerial()} cancelled. Shift slot has been reopened.");
    }
}
