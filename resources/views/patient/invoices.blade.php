@extends('layouts.portal')

@section('title', 'My Invoices — MediCore Hospital')

@section('portal_content')
<header>
    <h1 class="font-display text-section-heading font-semibold">My hospital invoices</h1>
    <p class="mt-space-2 text-sm text-mc-ink/75">Review consultation and inpatient charges and print 80mm thermal or A4 invoices.</p>
</header>

@if ($invoices->isEmpty())
    <x-mc.card tone="indigo" class="text-center py-space-12">
        <p class="font-display text-lg font-semibold">No invoices generated yet</p>
        <p class="mt-space-2 text-sm text-mc-ink/75">Invoices appear automatically after consultations or inpatient discharge.</p>
    </x-mc.card>
@else
    <div class="space-y-space-6">
        @foreach ($invoices as $inv)
            <x-mc.card class="space-y-space-4">
                <div class="flex flex-wrap items-center justify-between gap-space-6">
                    <div>
                        @php $remainingBdt = bcsub((string) $inv->total_bdt, (string) $inv->paid_bdt, 2); @endphp
                        <p class="font-display text-lg font-semibold">{{ $inv->invoice_number }}</p>
                        <p class="text-sm">Total: <strong>৳{{ number_format((float) $inv->total_bdt, 2) }} BDT</strong> &bull; Paid: ৳{{ number_format((float) $inv->paid_bdt, 2) }} BDT &bull; Remaining: ৳{{ number_format((float) $remainingBdt, 2) }} BDT</p>
                        <p class="text-xs text-mc-ink/70">Subtotal: ৳{{ number_format((float) $inv->subtotal_bdt, 2) }} &bull; Discount: -৳{{ number_format((float) $inv->discount_bdt, 2) }}</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-space-4">
                        <x-mc.badge tone="{{ $inv->status === 'paid' ? 'lavender' : 'pink' }}">{{ ucfirst($inv->status) }}</x-mc.badge>
                        <x-mc.button variant="secondary" href="{{ route('invoices.print', ['invoice' => $inv->id, 'format' => '80mm']) }}">Print 80mm</x-mc.button>
                        <x-mc.button variant="lavender" href="{{ route('invoices.print', ['invoice' => $inv->id, 'format' => 'a4']) }}">Print A4</x-mc.button>
                    </div>
                </div>
                @if ($inv->items->isNotEmpty() || $inv->payments->isNotEmpty())
                    <div class="border-t border-mc-ink/20 pt-space-4 text-xs text-mc-ink/80 space-y-space-1">
                        @foreach ($inv->items as $item)
                            <p>&bull; {{ $item->description }} (&times;{{ $item->quantity }}) — ৳{{ number_format((float) $item->line_total_bdt, 2) }}</p>
                        @endforeach
                        @foreach ($inv->payments as $pay)
                            <p class="font-medium">&check; Paid ৳{{ number_format((float) $pay->amount_bdt, 2) }} ({{ ucfirst(str_replace('_', ' ', $pay->payment_method)) }}{{ $pay->reference_no ? " • Ref: {$pay->reference_no}" : '' }})</p>
                        @endforeach
                    </div>
                @endif
            </x-mc.card>
        @endforeach
    </div>
@endif
@endsection
