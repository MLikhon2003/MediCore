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
            <x-mc.card class="flex flex-wrap items-center justify-between gap-space-6">
                <div>
                    <p class="font-display text-lg font-semibold">{{ $inv->invoice_number }}</p>
                    <p class="text-sm">Total: <strong>৳{{ number_format((float) $inv->total_bdt, 2) }} BDT</strong> &bull; Paid: ৳{{ number_format((float) $inv->paid_bdt, 2) }} BDT</p>
                </div>
                <div class="flex flex-wrap items-center gap-space-4">
                    <x-mc.badge tone="{{ $inv->status === 'paid' ? 'lavender' : 'pink' }}">{{ ucfirst($inv->status) }}</x-mc.badge>
                    <x-mc.button variant="secondary" href="{{ route('invoices.print', ['invoice' => $inv->id, 'format' => '80mm']) }}">Print 80mm</x-mc.button>
                    <x-mc.button variant="lavender" href="{{ route('invoices.print', ['invoice' => $inv->id, 'format' => 'a4']) }}">Print A4</x-mc.button>
                </div>
            </x-mc.card>
        @endforeach
    </div>
@endif
@endsection
