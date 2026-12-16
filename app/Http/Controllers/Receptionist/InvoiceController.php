<?php

namespace App\Http\Controllers\Receptionist;

use App\Http\Controllers\Controller;
use App\Http\Requests\RecordPaymentRequest;
use App\Models\Currency;
use App\Models\Invoice;
use App\Services\InvoiceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class InvoiceController extends Controller
{
    public function __construct(private readonly InvoiceService $invoiceService) {}

    public function show(Invoice $invoice): View
    {
        Gate::authorize('view', $invoice);

        $invoice->load(['patient', 'appointment.doctor.user', 'admission.wardStays.ward', 'admission.wardStays.bed', 'items', 'payments.receiver']);
        $currencies = Currency::query()->where('is_active', true)->orderByDesc('is_primary')->get();
        $activeCurrency = $currencies->firstWhere('code', $invoice->display_currency_code)
            ?? $currencies->firstWhere('is_primary', true);

        return view('receptionist.invoices.show', [
            'invoice' => $invoice,
            'currencies' => $currencies,
            'activeCurrency' => $activeCurrency,
        ]);
    }

    public function addItem(Request $request, Invoice $invoice): RedirectResponse
    {
        Gate::authorize('update', $invoice);

        $data = $request->validate([
            'item_type' => ['required', 'in:consultation,bed_stay,service'],
            'description' => ['required', 'string', 'max:255'],
            'quantity' => ['required', 'numeric', 'min:0.25', 'max:365'],
            'unit_price_bdt' => ['required', 'numeric', 'min:0', 'max:500000'],
        ]);

        $this->invoiceService->addLineItem(
            $invoice,
            (string) $data['item_type'],
            (string) $data['description'],
            $data['quantity'],
            $data['unit_price_bdt']
        );

        return redirect()->route('receptionist.invoices.show', $invoice)
            ->with('status', 'Line item added to invoice.');
    }

    public function applyDiscount(Request $request, Invoice $invoice): RedirectResponse
    {
        Gate::authorize('update', $invoice);

        $data = $request->validate([
            'discount_bdt' => ['required', 'numeric', 'min:0'],
        ]);

        $this->invoiceService->applyDiscount($invoice, $data['discount_bdt'], $request->user());

        return redirect()->route('receptionist.invoices.show', $invoice)
            ->with('status', 'Discount applied to invoice.');
    }

    public function switchCurrency(Request $request, Invoice $invoice): RedirectResponse
    {
        Gate::authorize('update', $invoice);

        $data = $request->validate([
            'currency_code' => ['required', 'string', 'size:3', 'exists:currencies,code'],
        ]);

        $this->invoiceService->switchDisplayCurrency($invoice, (string) $data['currency_code']);

        return redirect()->route('receptionist.invoices.show', $invoice)
            ->with('status', 'Invoice currency snapshot updated.');
    }

    public function recordPayment(RecordPaymentRequest $request, Invoice $invoice): RedirectResponse
    {
        Gate::authorize('recordPayment', $invoice);

        $data = $request->validated();

        $this->invoiceService->recordPayment(
            $invoice,
            $data['amount'],
            (string) $data['currency_code'],
            (string) $data['payment_method'],
            $request->user(),
            $data['reference_no'] ?? null
        );

        return redirect()->route('invoices.print', ['invoice' => $invoice->id, 'format' => '80mm'])
            ->with('status', 'Payment recorded successfully.');
    }
}
