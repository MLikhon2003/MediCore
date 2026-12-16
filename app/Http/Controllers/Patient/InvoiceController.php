<?php

namespace App\Http\Controllers\Patient;

use App\Http\Controllers\Controller;
use App\Models\Currency;
use App\Models\Invoice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class InvoiceController extends Controller
{
    public function index(Request $request): View
    {
        $patient = $request->user()?->patient;
        abort_if(! $patient, 403, 'Patient profile not found.');

        $invoices = Invoice::query()
            ->with(['items', 'payments'])
            ->where('patient_id', $patient->id)
            ->orderByDesc('id')
            ->get();

        return view('patient.invoices', [
            'patient' => $patient,
            'invoices' => $invoices,
        ]);
    }

    public function print(Request $request, Invoice $invoice): View
    {
        Gate::authorize('view', $invoice);

        $invoice->load(['patient', 'appointment.doctor.user', 'appointment.doctorShift', 'appointment.consultation', 'admission.wardStays.ward', 'admission.wardStays.bed', 'items', 'payments.receiver']);
        $format = strtolower((string) $request->query('format', 'a4')) === '80mm' ? '80mm' : 'a4';
        $currency = Currency::query()->where('code', $invoice->display_currency_code)->first();

        return view($format === '80mm' ? 'invoices.print-80mm' : 'invoices.print-a4', [
            'invoice' => $invoice,
            'currency' => $currency,
        ]);
    }
}
