@extends('layouts.portal')

@section('title', 'Invoice Desk — MediCore Hospital')

@section('portal_content')
@php
    $isLocked = in_array($invoice->status, ['paid', 'void'], true);
    $rate = (string) ($activeCurrency?->rate_from_bdt ?? '1.000000');
    $symbol = $activeCurrency?->symbol ?? '৳';
    $code = $activeCurrency?->code ?? 'BDT';
    $remainingBdt = bcsub((string) $invoice->total_bdt, (string) $invoice->paid_bdt, 2);
    $convertedTotal = bcmul((string) $invoice->total_bdt, $rate, 2);
    $convertedRemaining = bcmul($remainingBdt, $rate, 2);
@endphp

<header class="flex flex-wrap items-center justify-between gap-space-6">
    <div>
        <h1 class="font-display text-section-heading font-semibold">Invoice {{ $invoice->invoice_number }}</h1>
        <p class="mt-space-2 text-sm text-mc-ink/75">
            Patient: <strong>{{ $invoice->patient?->full_name }}</strong> ({{ $invoice->patient?->patient_code }}) &bull;
            Status: <span class="font-semibold">{{ ucfirst($invoice->status) }}</span>
        </p>
    </div>

    <div class="flex flex-wrap gap-space-4">
        <x-mc.button variant="secondary" href="{{ route('invoices.print', ['invoice' => $invoice->id, 'format' => '80mm']) }}">Print 80mm thermal</x-mc.button>
        <x-mc.button variant="lavender" href="{{ route('invoices.print', ['invoice' => $invoice->id, 'format' => 'a4']) }}">Print A4 invoice</x-mc.button>
    </div>
</header>

@if ($isLocked)
    <div class="rounded-lg border border-mc-ink bg-mc-surface-lavender p-space-7 text-sm font-semibold">
        This invoice is marked {{ strtoupper($invoice->status) }} and is strictly read-only.
    </div>
@endif

<div class="grid grid-cols-1 lg:grid-cols-12 gap-space-8">
    <div class="lg:col-span-7 space-y-space-8">
        <x-mc.card>
            <h2 class="font-display text-lg font-semibold mb-space-5">Itemized ledger (canonical BDT)</h2>
            <table class="w-full text-left border-collapse text-sm">
                <thead>
                    <tr class="border-b border-mc-ink bg-mc-surface-indigo">
                        <th class="p-space-4">Type</th>
                        <th class="p-space-4">Description</th>
                        <th class="p-space-4">Qty</th>
                        <th class="p-space-4 text-right">Line BDT</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-mc-ink/20">
                    @foreach ($invoice->items as $item)
                        <tr>
                            <td class="p-space-4">{{ ucfirst(str_replace('_', ' ', $item->item_type)) }}</td>
                            <td class="p-space-4">{{ $item->description }}</td>
                            <td class="p-space-4">{{ $item->quantity }}</td>
                            <td class="p-space-4 text-right font-medium">৳{{ number_format((float) $item->line_total_bdt, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <div class="mt-space-7 pt-space-6 border-t border-mc-ink space-y-space-2 text-sm">
                <div class="flex justify-between"><span>Subtotal (BDT)</span><span>৳{{ number_format((float) $invoice->subtotal_bdt, 2) }}</span></div>
                <div class="flex justify-between"><span>Discount (BDT)</span><span>-৳{{ number_format((float) $invoice->discount_bdt, 2) }}</span></div>
                <div class="flex justify-between font-semibold text-base">
                    <span>Net Total</span>
                    <span>{{ $symbol }}{{ number_format((float) $convertedTotal, 2) }} {{ $code }} (৳{{ number_format((float) $invoice->total_bdt, 2) }} BDT)</span>
                </div>
                <div class="flex justify-between"><span>Paid</span><span>৳{{ number_format((float) $invoice->paid_bdt, 2) }} BDT</span></div>
                <div class="flex justify-between font-semibold"><span>Remaining Balance</span><span>{{ $symbol }}{{ number_format((float) $convertedRemaining, 2) }} {{ $code }} (৳{{ number_format((float) $remainingBdt, 2) }} BDT)</span></div>
            </div>
        </x-mc.card>

        @if ($invoice->admission && $invoice->admission->wardStays->isNotEmpty())
            <x-mc.card>
                <h2 class="font-display text-lg font-semibold mb-space-4">IPD ward stay segments ({{ $invoice->admission->admission_code }})</h2>
                <div class="space-y-space-3 text-xs">
                    @foreach ($invoice->admission->wardStays as $stay)
                        <div class="flex flex-wrap items-center justify-between gap-space-4 rounded-md border border-mc-ink/30 bg-mc-bg px-space-5 py-space-3">
                            <span><strong>{{ $stay->ward?->name }}</strong> ({{ $stay->bed?->bed_number }}) &bull; {{ $stay->started_at?->format('M d H:i') }} – {{ $stay->ended_at?->format('M d H:i') ?? 'Active' }}</span>
                            <span><strong>{{ $stay->billed_days }} day(s)</strong> @ ৳{{ number_format((float) $stay->daily_rate_bdt_snapshot, 2) }}/day</span>
                        </div>
                    @endforeach
                </div>
            </x-mc.card>
        @endif

        <x-mc.card>
            <h2 class="font-display text-lg font-semibold mb-space-5">Payment history</h2>
            @if ($invoice->payments->isEmpty())
                <p class="text-xs text-mc-ink/75">No payments recorded against this invoice yet.</p>
            @else
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="border-b border-mc-ink bg-mc-surface-indigo">
                            <th class="p-space-3">Method &amp; Ref</th>
                            <th class="p-space-3">Currency</th>
                            <th class="p-space-3 text-right">BDT</th>
                            <th class="p-space-3">Received by</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-mc-ink/20">
                        @foreach ($invoice->payments as $payment)
                            <tr>
                                <td class="p-space-3">
                                    <span class="font-semibold">{{ ucfirst(str_replace('_', ' ', $payment->payment_method)) }}</span>
                                    @if ($payment->reference_no)
                                        <span class="block font-mono text-mc-ink/70">{{ $payment->reference_no }}</span>
                                    @endif
                                </td>
                                <td class="p-space-3">{{ number_format((float) $payment->paid_amount_foreign, 2) }} {{ $payment->paid_currency_code }}</td>
                                <td class="p-space-3 text-right font-semibold">৳{{ number_format((float) $payment->amount_bdt, 2) }}</td>
                                <td class="p-space-3">{{ $payment->receiver?->name ?? 'Desk' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </x-mc.card>

        @if (! $isLocked)
            <x-mc.card>
                <h2 class="font-display text-lg font-semibold mb-space-5">Add extra service / lab charge</h2>
                <form method="POST" action="{{ route('receptionist.invoices.items.store', $invoice) }}" class="grid grid-cols-1 sm:grid-cols-6 gap-space-4 items-end">
                    @csrf
                    <input type="hidden" name="item_type" value="service">
                    <div class="sm:col-span-3">
                        <label class="block text-xs font-medium mb-space-1">Description</label>
                        <input name="description" type="text" required placeholder="12-Lead ECG / Lab Panel" class="w-full rounded-md border border-mc-ink px-space-5 py-space-3 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium mb-space-1">Qty</label>
                        <input name="quantity" type="number" step="0.5" value="1" required class="w-full rounded-md border border-mc-ink px-space-4 py-space-3 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium mb-space-1">Unit BDT</label>
                        <input name="unit_price_bdt" type="number" step="0.01" required class="w-full rounded-md border border-mc-ink px-space-4 py-space-3 text-sm">
                    </div>
                    <x-mc.button type="submit">Add</x-mc.button>
                </form>
            </x-mc.card>
        @endif
    </div>

    <div class="lg:col-span-5 space-y-space-8">
        @if (! $isLocked)
            <x-mc.card tone="indigo">
                <h2 class="font-display text-lg font-semibold mb-space-5">Display currency &amp; discount</h2>
                <form method="POST" action="{{ route('receptionist.invoices.currency', $invoice) }}" class="flex gap-space-4 mb-space-6">
                    @csrf
                    <select name="currency_code" id="invoice-currency-select" class="flex-1 rounded-md border border-mc-ink bg-mc-white px-space-5 py-space-4 text-sm">
                        @foreach ($currencies as $curr)
                            <option value="{{ $curr->code }}" data-rate="{{ $curr->rate_from_bdt }}" data-symbol="{{ $curr->symbol }}" @selected($code === $curr->code)>
                                {{ $curr->code }} ({{ $curr->symbol }}) — rate {{ $curr->rate_from_bdt }}
                            </option>
                        @endforeach
                    </select>
                    <x-mc.button type="submit" variant="secondary">Apply currency</x-mc.button>
                </form>

                <form method="POST" action="{{ route('receptionist.invoices.discount', $invoice) }}" class="flex gap-space-4 items-end">
                    @csrf
                    <div class="flex-1">
                        <label for="discount_bdt" class="block text-xs font-medium mb-space-1">Discount (BDT — receptionist cap &le; min(10%, 500 BDT))</label>
                        <input id="discount_bdt" name="discount_bdt" type="number" step="0.01" value="{{ $invoice->discount_bdt }}" class="w-full rounded-md border border-mc-ink bg-mc-white px-space-5 py-space-3 text-sm">
                    </div>
                    <x-mc.button type="submit" variant="secondary">Set discount</x-mc.button>
                </form>
            </x-mc.card>

            <x-mc.card>
                <h2 class="font-display text-lg font-semibold mb-space-5">Record payment</h2>
                <form method="POST" action="{{ route('receptionist.invoices.payments.store', $invoice) }}" class="space-y-space-5" data-invoice-calc data-remaining-bdt="{{ $remainingBdt }}">
                    @csrf
                    <div>
                        <label for="pay-currency" class="block text-xs font-medium mb-space-1">Payment currency</label>
                        <select id="pay-currency" name="currency_code" class="w-full rounded-md border border-mc-ink px-space-5 py-space-4 text-sm">
                            @foreach ($currencies as $curr)
                                <option value="{{ $curr->code }}" data-rate="{{ $curr->rate_from_bdt }}" @selected($code === $curr->code)>{{ $curr->code }} ({{ $curr->symbol }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="pay-amount" class="block text-xs font-medium mb-space-1">Amount in selected currency</label>
                        <input id="pay-amount" name="amount" type="number" step="0.01" value="{{ $convertedRemaining }}" required class="w-full rounded-md border border-mc-ink px-space-5 py-space-4 text-sm">
                        <p id="pay-bdt-preview" class="mt-space-2 text-xs text-mc-ink/75"></p>
                    </div>
                    <div>
                        <label for="pay-method" class="block text-xs font-medium mb-space-1">Payment method</label>
                        <select id="pay-method" name="payment_method" class="w-full rounded-md border border-mc-ink px-space-5 py-space-4 text-sm">
                            <option value="cash">Cash</option>
                            <option value="card">Card</option>
                            <option value="mobile_banking">Mobile Banking</option>
                            <option value="bank_transfer">Bank Transfer</option>
                        </select>
                    </div>
                    <div>
                        <label for="pay-ref" class="block text-xs font-medium mb-space-1">Reference no. (optional)</label>
                        <input id="pay-ref" name="reference_no" type="text" class="w-full rounded-md border border-mc-ink px-space-5 py-space-4 text-sm">
                    </div>
                    <x-mc.button type="submit" class="w-full">Record payment &amp; open 80mm receipt</x-mc.button>
                </form>
            </x-mc.card>
        @endif
    </div>
</div>
@endsection
