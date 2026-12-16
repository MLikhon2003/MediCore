<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>80mm Thermal Receipt — {{ $invoice->invoice_number }}</title>
    @vite(['resources/css/app.css', 'resources/css/print.css'])
</head>
<body class="print-80mm bg-mc-bg text-mc-ink font-sans">
    <div class="no-print max-w-md mx-auto pt-space-8 px-space-4 flex justify-between items-center">
        <a href="{{ url()->previous() }}" class="text-sm text-mc-link underline">Back</a>
        <button type="button" onclick="window.print()" class="rounded-full border border-mc-ink bg-mc-primary px-space-8 py-space-4 text-sm font-semibold text-mc-ink shadow-sm">
            Print 80mm receipt
        </button>
    </div>

    <main class="print-sheet-80mm">
        <div class="text-center border-b border-dashed border-mc-ink pb-space-4 mb-space-4">
            <h1 class="font-display text-base font-semibold">MediCore Hospital</h1>
            <p class="text-xs">Plot 14, Road 71, Gulshan-2, Dhaka</p>
            <p class="text-xs font-semibold mt-space-2">RECEIPT {{ $invoice->invoice_number }}</p>
        </div>

        <div class="text-xs space-y-space-1 border-b border-dashed border-mc-ink pb-space-4 mb-space-4">
            <p><strong>Patient:</strong> {{ $invoice->patient?->full_name }}</p>
            <p><strong>Code:</strong> {{ $invoice->patient?->patient_code }}</p>
            @if ($invoice->appointment)
                <p><strong>Serial:</strong> {{ $invoice->appointment->formattedSerial() }} ({{ $invoice->appointment->doctor?->user?->name }})</p>
            @endif
            <p><strong>Date:</strong> {{ $invoice->updated_at?->format('Y-m-d H:i') }}</p>
        </div>

        <table class="w-full text-xs mb-space-4">
            <thead>
                <tr class="border-b border-mc-ink">
                    <th class="text-left py-space-1">Item</th>
                    <th class="text-right py-space-1">BDT</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($invoice->items as $item)
                    <tr>
                        <td class="py-space-1 pr-space-2">{{ $item->description }} (&times;{{ $item->quantity }})</td>
                        <td class="py-space-1 text-right">{{ number_format((float) $item->line_total_bdt, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        @php
            $rate = (string) $invoice->exchange_rate_snapshot;
            $symbol = $currency?->symbol ?? '৳';
            $converted = bcmul((string) $invoice->total_bdt, $rate, 2);
        @endphp

        <div class="border-t border-dashed border-mc-ink pt-space-4 text-xs space-y-space-1">
            <div class="flex justify-between"><span>Subtotal (BDT)</span><span>{{ number_format((float) $invoice->subtotal_bdt, 2) }}</span></div>
            <div class="flex justify-between"><span>Discount (BDT)</span><span>-{{ number_format((float) $invoice->discount_bdt, 2) }}</span></div>
            <div class="flex justify-between font-semibold"><span>Total (BDT)</span><span>৳{{ number_format((float) $invoice->total_bdt, 2) }}</span></div>
            @if ($invoice->display_currency_code !== 'BDT')
                <div class="flex justify-between font-semibold"><span>Total ({{ $invoice->display_currency_code }})</span><span>{{ $symbol }}{{ number_format((float) $converted, 2) }}</span></div>
            @endif
            <div class="flex justify-between"><span>Paid (BDT)</span><span>৳{{ number_format((float) $invoice->paid_bdt, 2) }}</span></div>
            <div class="flex justify-between font-semibold"><span>Status</span><span>{{ strtoupper($invoice->status) }}</span></div>
        </div>

        @if ($invoice->payments->isNotEmpty())
            <div class="border-t border-dashed border-mc-ink pt-space-4 mt-space-4 text-xs space-y-space-1">
                <p class="font-semibold">PAYMENTS</p>
                @foreach ($invoice->payments as $pay)
                    <div class="flex justify-between">
                        <span>{{ ucfirst(str_replace('_', ' ', $pay->payment_method)) }} {{ $pay->reference_no ? "({$pay->reference_no})" : '' }}</span>
                        <span>৳{{ number_format((float) $pay->amount_bdt, 2) }}</span>
                    </div>
                @endforeach
            </div>
        @endif

        <p class="mt-space-6 text-center text-xs border-t border-dashed border-mc-ink pt-space-4">
            Thank you for choosing MediCore Hospital.
        </p>
    </main>
</body>
</html>
