<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>A4 Tax &amp; Clinical Invoice — {{ $invoice->invoice_number }}</title>
    @vite(['resources/css/app.css', 'resources/css/print.css'])
</head>
<body class="print-a4 bg-mc-bg text-mc-ink font-sans">
    <div class="no-print max-w-4xl mx-auto pt-space-8 px-space-6 flex justify-between items-center">
        <a href="{{ url()->previous() }}" class="text-sm text-mc-link underline">Back</a>
        <button type="button" onclick="window.print()" class="rounded-full border border-mc-ink bg-mc-primary px-space-8 py-space-4 text-sm font-semibold text-mc-ink shadow-sm">
            Print A4 invoice
        </button>
    </div>

    <main class="print-sheet-a4">
        <header class="flex items-start justify-between border-b-2 border-mc-ink pb-space-8 mb-space-8">
            <div>
                <h1 class="font-display text-3xl font-semibold">MediCore Hospital</h1>
                <p class="text-sm mt-space-2">Plot 14, Road 71, Gulshan-2, Dhaka 1212 &bull; +880 1700-999111</p>
            </div>
            <div class="text-right text-sm">
                <p class="font-display text-lg font-semibold">INVOICE {{ $invoice->invoice_number }}</p>
                <p>Issued: {{ $invoice->created_at?->format('Y-m-d') }}</p>
                <p>Status: <strong>{{ strtoupper($invoice->status) }}</strong></p>
            </div>
        </header>

        <section class="grid grid-cols-2 gap-space-8 mb-space-8 text-sm">
            <div class="rounded-md border border-mc-ink p-space-6">
                <p class="text-xs font-semibold uppercase tracking-wider">Billed to patient</p>
                <p class="mt-space-2 font-semibold">{{ $invoice->patient?->full_name }}</p>
                <p>Patient Code: {{ $invoice->patient?->patient_code }}</p>
                <p>Phone: {{ $invoice->patient?->phone }}</p>
            </div>
            <div class="rounded-md border border-mc-ink p-space-6">
                <p class="text-xs font-semibold uppercase tracking-wider">Clinical reference</p>
                @if ($invoice->appointment)
                    <p class="mt-space-2">OPD Serial {{ $invoice->appointment->formattedSerial() }}</p>
                    <p>Doctor: {{ $invoice->appointment->doctor?->user?->name }}</p>
                    @if ($invoice->appointment->consultation)
                        <p>Diagnosis: {{ $invoice->appointment->consultation->diagnosis }}</p>
                    @endif
                @elseif ($invoice->admission)
                    <p class="mt-space-2">IPD Admission: {{ $invoice->admission->admission_code }}</p>
                    <p>Admitted: {{ $invoice->admission->admitted_at?->format('Y-m-d H:i') }}</p>
                @else
                    <p class="mt-space-2">Hospital Services Ledger</p>
                @endif
            </div>
        </section>

        @if ($invoice->admission && $invoice->admission->wardStays->isNotEmpty())
            <section class="mb-space-6 rounded-md border border-mc-ink p-space-5 text-xs space-y-space-1">
                <p class="font-semibold uppercase tracking-wider">Inpatient ward stay breakdown</p>
                @foreach ($invoice->admission->wardStays as $stay)
                    <div class="flex justify-between">
                        <span>{{ $stay->ward?->name }} ({{ $stay->bed?->bed_number }})</span>
                        <span>{{ $stay->billed_days }} day(s) @ ৳{{ number_format((float) $stay->daily_rate_bdt_snapshot, 2) }}</span>
                    </div>
                @endforeach
            </section>
        @endif

        <table class="w-full text-left border-collapse text-sm mb-space-8">
            <thead>
                <tr class="border-y border-mc-ink bg-mc-surface-indigo">
                    <th class="p-space-4">Type</th>
                    <th class="p-space-4">Description</th>
                    <th class="p-space-4 text-right">Qty</th>
                    <th class="p-space-4 text-right">Unit (BDT)</th>
                    <th class="p-space-4 text-right">Total (BDT)</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-mc-ink/20">
                @foreach ($invoice->items as $item)
                    <tr>
                        <td class="p-space-4">{{ ucfirst(str_replace('_', ' ', $item->item_type)) }}</td>
                        <td class="p-space-4">{{ $item->description }}</td>
                        <td class="p-space-4 text-right">{{ $item->quantity }}</td>
                        <td class="p-space-4 text-right">৳{{ number_format((float) $item->unit_price_bdt, 2) }}</td>
                        <td class="p-space-4 text-right font-medium">৳{{ number_format((float) $item->line_total_bdt, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        @php
            $rate = (string) $invoice->exchange_rate_snapshot;
            $symbol = $currency?->symbol ?? '৳';
            $converted = bcmul((string) $invoice->total_bdt, $rate, 2);
            $balance = bcsub((string) $invoice->total_bdt, (string) $invoice->paid_bdt, 2);
        @endphp

        <div class="ml-auto max-w-sm space-y-space-2 text-sm border-t border-mc-ink pt-space-6">
            <div class="flex justify-between"><span>Subtotal (BDT)</span><span>৳{{ number_format((float) $invoice->subtotal_bdt, 2) }}</span></div>
            <div class="flex justify-between"><span>Discount (BDT)</span><span>-৳{{ number_format((float) $invoice->discount_bdt, 2) }}</span></div>
            <div class="flex justify-between font-semibold text-base">
                <span>Net Total</span>
                <span>৳{{ number_format((float) $invoice->total_bdt, 2) }} BDT</span>
            </div>
            @if ($invoice->display_currency_code !== 'BDT')
                <div class="flex justify-between font-semibold">
                    <span>Converted ({{ $invoice->display_currency_code }} @ {{ $rate }})</span>
                    <span>{{ $symbol }}{{ number_format((float) $converted, 2) }}</span>
                </div>
            @endif
            <div class="flex justify-between"><span>Paid</span><span>৳{{ number_format((float) $invoice->paid_bdt, 2) }}</span></div>
            <div class="flex justify-between font-semibold"><span>Balance Due</span><span>৳{{ number_format((float) $balance, 2) }}</span></div>
        </div>

        @if ($invoice->payments->isNotEmpty())
            <section class="mt-space-6 rounded-md border border-mc-ink p-space-5 text-xs space-y-space-1">
                <p class="font-semibold uppercase tracking-wider">Payment transactions</p>
                @foreach ($invoice->payments as $pay)
                    <div class="flex justify-between">
                        <span>{{ ucfirst(str_replace('_', ' ', $pay->payment_method)) }}{{ $pay->reference_no ? " (Ref: {$pay->reference_no})" : '' }} &bull; {{ $pay->paid_at?->format('Y-m-d H:i') }}</span>
                        <span>৳{{ number_format((float) $pay->amount_bdt, 2) }} ({{ number_format((float) $pay->paid_amount_foreign, 2) }} {{ $pay->paid_currency_code }})</span>
                    </div>
                @endforeach
            </section>
        @endif

        <footer class="mt-space-14 pt-space-8 border-t border-mc-ink/40 grid grid-cols-2 gap-space-12 text-xs">
            <div>
                <p class="border-t border-mc-ink pt-space-2">Patient / Representative Signature</p>
            </div>
            <div>
                <p class="border-t border-mc-ink pt-space-2">Authorized Billing Officer — MediCore Hospital</p>
            </div>
        </footer>
    </main>
</body>
</html>
