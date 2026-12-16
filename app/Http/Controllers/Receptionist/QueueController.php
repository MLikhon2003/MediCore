<?php

namespace App\Http\Controllers\Receptionist;

use App\Http\Controllers\Controller;
use App\Http\Requests\CheckInVitalsRequest;
use App\Http\Requests\WalkInPatientRequest;
use App\Models\Appointment;
use App\Models\Bed;
use App\Models\Doctor;
use App\Models\Invoice;
use App\Models\Payment;
use App\Services\QueueService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class QueueController extends Controller
{
    public function __construct(private readonly QueueService $queueService) {}

    public function dashboard(Request $request): View
    {
        $selectedDate = (string) $request->query('date', now()->toDateString());

        $appointments = Appointment::query()
            ->with(['patient', 'doctor.user', 'doctor.department', 'doctorShift', 'vital', 'consultation', 'invoice'])
            ->whereDate('appointment_date', $selectedDate)
            ->orderBy('queue_order')
            ->orderBy('serial_number')
            ->get();

        $doctors = Doctor::query()
            ->with(['user', 'department', 'shifts' => static fn ($q) => $q->where('is_active', true)])
            ->where('is_available', true)
            ->get();

        $availableBedsCount = Bed::query()
            ->where('status', 'available')
            ->whereHas('ward', static fn ($q) => $q->where('is_active', true))
            ->count();

        $rawCollections = Payment::query()
            ->whereDate('paid_at', $selectedDate)
            ->selectRaw('COALESCE(SUM(amount_bdt), 0) as total')
            ->value('total');
        $todayCollectionsBdt = bcadd((string) ($rawCollections ?? '0'), '0.00', 2);

        $recentInvoices = Invoice::query()
            ->with(['patient', 'items', 'payments'])
            ->where('status', '!=', 'void')
            ->orderByRaw("FIELD(status, 'unpaid', 'partial', 'paid')")
            ->orderByDesc('id')
            ->limit(10)
            ->get();

        return view('receptionist.dashboard', [
            'selectedDate' => $selectedDate,
            'appointments' => $appointments,
            'doctors' => $doctors,
            'recentInvoices' => $recentInvoices,
            'stats' => [
                'total_bookings' => $appointments->whereNotIn('status', ['cancelled'])->count(),
                'checked_in_waiting' => $appointments->where('status', 'checked_in')->count(),
                'available_beds' => $availableBedsCount,
                'today_collections_bdt' => $todayCollectionsBdt,
            ],
        ]);
    }

    public function storeWalkIn(WalkInPatientRequest $request): RedirectResponse
    {
        Gate::authorize('create', Appointment::class);

        $result = $this->queueService->registerWalkIn($request->validated());

        return redirect()->route('receptionist.dashboard')
            ->with('status', "Walk-In registered: {$result['patient']->patient_code} | Serial {$result['appointment']->formattedSerial()} | Claim Code: {$result['claim_code']}")
            ->with('walkin_slip', [
                'patient_code' => $result['patient']->patient_code,
                'patient_name' => $result['patient']->full_name,
                'claim_code' => $result['claim_code'],
                'serial' => $result['appointment']->formattedSerial(),
                'appointment_id' => $result['appointment']->id,
                'date' => $result['appointment']->appointment_date->toDateString(),
            ]);
    }

    public function checkIn(CheckInVitalsRequest $request, Appointment $appointment): RedirectResponse
    {
        Gate::authorize('checkIn', $appointment);

        $vital = $this->queueService->checkInWithVitals(
            $appointment,
            $request->validated(),
            $request->user()
        );

        $flagSuffix = count($vital->red_flags_json ?? []) > 0
            ? ' — Flags: '.implode('; ', $vital->red_flags_json)
            : '';

        return redirect()->route('receptionist.dashboard', ['date' => $appointment->appointment_date->toDateString()])
            ->with('status', "Checked in {$appointment->formattedSerial()} (Triage: ".ucfirst($vital->triage_level)."{$flagSuffix}).");
    }
}
