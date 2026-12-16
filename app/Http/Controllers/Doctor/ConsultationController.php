<?php

namespace App\Http\Controllers\Doctor;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreConsultationRequest;
use App\Models\Appointment;
use App\Models\Consultation;
use App\Services\QueueService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ConsultationController extends Controller
{
    public function __construct(private readonly QueueService $queueService) {}

    public function queue(Request $request): View
    {
        $doctor = $request->user()?->doctor;
        abort_if(! $doctor, 403, 'Doctor profile not found.');

        $selectedDate = (string) $request->query('date', now()->toDateString());

        $appointments = Appointment::query()
            ->with(['patient', 'doctorShift', 'vital', 'consultation'])
            ->where('doctor_id', $doctor->id)
            ->whereDate('appointment_date', $selectedDate)
            ->orderByRaw("FIELD(status, 'in_consultation', 'checked_in', 'booked', 'completed', 'no_show', 'cancelled')")
            ->orderBy('queue_order')
            ->get();

        $activeAppointment = $appointments->firstWhere('status', 'in_consultation')
            ?? $appointments->firstWhere('status', 'checked_in');

        $pastConsultations = $activeAppointment
            ? Consultation::query()
                ->with(['doctor.user', 'appointment.vital'])
                ->where('patient_id', $activeAppointment->patient_id)
                ->where('appointment_id', '!=', $activeAppointment->id)
                ->orderByDesc('id')
                ->limit(5)
                ->get()
            : collect();

        return view('doctor.queue', [
            'doctor' => $doctor->load('department', 'user'),
            'selectedDate' => $selectedDate,
            'appointments' => $appointments,
            'activeAppointment' => $activeAppointment,
            'pastConsultations' => $pastConsultations,
            'queueStats' => [
                'total_active' => $appointments->whereNotIn('status', ['cancelled', 'no_show'])->count(),
                'waiting' => $appointments->where('status', 'checked_in')->count(),
                'completed' => $appointments->where('status', 'completed')->count(),
            ],
        ]);
    }

    public function show(Request $request, Appointment $appointment): View
    {
        Gate::authorize('view', $appointment);

        $doctor = $request->user()?->doctor;
        abort_if(! $doctor || (int) $appointment->doctor_id !== (int) $doctor->id, 403);

        $appointment->load(['patient', 'doctor.department', 'doctor.user', 'doctorShift', 'vital', 'consultation', 'invoice']);

        $pastConsultations = Consultation::query()
            ->with(['doctor.user', 'appointment.vital'])
            ->where('patient_id', $appointment->patient_id)
            ->where('appointment_id', '!=', $appointment->id)
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        return view('doctor.consultation', [
            'doctor' => $doctor,
            'appointment' => $appointment,
            'pastConsultations' => $pastConsultations,
        ]);
    }

    public function call(Appointment $appointment): RedirectResponse
    {
        Gate::authorize('manageQueue', $appointment);

        $this->queueService->callAppointment($appointment);

        return redirect()->route('doctor.consultations.show', $appointment)
            ->with('status', "Called {$appointment->formattedSerial()} ({$appointment->patient?->full_name}) into consultation.");
    }

    public function skip(Appointment $appointment): RedirectResponse
    {
        Gate::authorize('manageQueue', $appointment);

        $updated = $this->queueService->skipToEnd($appointment);

        return redirect()->route('doctor.queue', ['date' => $updated->appointment_date->toDateString()])
            ->with('status', "Moved {$updated->formattedSerial()} to the end of the queue.");
    }

    public function noShow(Appointment $appointment): RedirectResponse
    {
        Gate::authorize('manageQueue', $appointment);

        $updated = $this->queueService->markNoShow($appointment);

        return redirect()->route('doctor.queue', ['date' => $updated->appointment_date->toDateString()])
            ->with('status', "Marked {$updated->formattedSerial()} as no-show.");
    }

    public function store(StoreConsultationRequest $request, Appointment $appointment): RedirectResponse
    {
        Gate::authorize('manageQueue', $appointment);
        Gate::authorize('create', Consultation::class);

        $doctor = $request->user()?->doctor;
        abort_if(! $doctor || (int) $appointment->doctor_id !== (int) $doctor->id, 403);

        $this->queueService->completeConsultation($appointment, $request->validated(), $doctor);

        return redirect()->route('doctor.queue', ['date' => $appointment->appointment_date->toDateString()])
            ->with('status', "Consultation completed for {$appointment->formattedSerial()}. Consultation invoice generated.");
    }
}
