<?php

namespace App\Http\Controllers\Receptionist;

use App\Http\Controllers\Controller;
use App\Http\Requests\AdmitPatientRequest;
use App\Http\Requests\TransferBedRequest;
use App\Models\Admission;
use App\Models\Bed;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\Ward;
use App\Services\InpatientBillingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class BedController extends Controller
{
    public function __construct(private readonly InpatientBillingService $inpatientBillingService) {}

    public function index(): View
    {
        Gate::authorize('viewAny', Admission::class);

        $wards = Ward::query()
            ->with([
                'beds' => static fn ($q) => $q->orderBy('id'),
                'beds.currentAdmission.patient',
                'beds.currentAdmission.admittingDoctor.user',
                'beds.currentAdmission.wardStays',
            ])
            ->where('is_active', true)
            ->orderBy('id')
            ->get();

        $activeAdmissions = Admission::query()
            ->with(['patient', 'admittingDoctor.user', 'currentBed.ward', 'wardStays.ward', 'wardStays.bed'])
            ->where('status', 'admitted')
            ->orderByDesc('admitted_at')
            ->get()
            ->map(function (Admission $admission): Admission {
                $previewDays = 0;
                $previewTotalBdt = '0.00';

                foreach ($admission->wardStays as $stay) {
                    $days = $stay->ended_at
                        ? $stay->billed_days
                        : $this->inpatientBillingService->calculateBilledDays($stay->started_at, now());
                    $previewDays += $days;
                    $previewTotalBdt = bcadd($previewTotalBdt, bcmul((string) $days, (string) $stay->daily_rate_bdt_snapshot, 2), 2);
                }

                $admission->setAttribute('preview_days', $previewDays);
                $admission->setAttribute('preview_total_bdt', $previewTotalBdt);

                return $admission;
            });

        $availableBeds = Bed::query()->with('ward')->where('status', 'available')->orderBy('id')->get();
        $patients = Patient::query()->orderBy('full_name')->get();
        $doctors = Doctor::query()->with('user')->where('is_available', true)->get();

        return view('receptionist.beds', [
            'wards' => $wards,
            'activeAdmissions' => $activeAdmissions,
            'availableBeds' => $availableBeds,
            'patients' => $patients,
            'doctors' => $doctors,
        ]);
    }

    public function admit(AdmitPatientRequest $request): RedirectResponse
    {
        Gate::authorize('manage', Admission::class);

        $data = $request->validated();
        $patient = Patient::findOrFail((int) $data['patient_id']);
        $doctor = Doctor::findOrFail((int) $data['admitting_doctor_id']);
        $bed = Bed::findOrFail((int) $data['bed_id']);

        $admission = $this->inpatientBillingService->admitPatient(
            $patient,
            $doctor,
            $bed,
            (string) $data['admission_reason']
        );

        return redirect()->route('receptionist.beds')
            ->with('status', "Admitted {$patient->full_name} ({$admission->admission_code}) to bed {$bed->bed_number}.");
    }

    public function transfer(TransferBedRequest $request, Admission $admission): RedirectResponse
    {
        Gate::authorize('manage', Admission::class);

        $targetBed = Bed::findOrFail((int) $request->validated('target_bed_id'));
        $this->inpatientBillingService->transferWard($admission, $targetBed);

        return redirect()->route('receptionist.beds')
            ->with('status', "Transferred {$admission->admission_code} to bed {$targetBed->bed_number}.");
    }

    public function discharge(Request $request, Admission $admission): RedirectResponse
    {
        Gate::authorize('manage', Admission::class);

        $validated = $request->validate([
            'discharge_summary' => ['nullable', 'string', 'max:2000'],
        ]);

        $invoice = $this->inpatientBillingService->dischargePatient(
            $admission,
            $request->user(),
            $validated['discharge_summary'] ?? null
        );

        return redirect()->route('receptionist.invoices.show', $invoice)
            ->with('status', "Discharged {$admission->admission_code}. Inpatient invoice {$invoice->invoice_number} generated.");
    }
}
