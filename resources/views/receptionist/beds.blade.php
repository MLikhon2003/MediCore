@extends('layouts.portal')

@section('title', 'IPD Ward & Bed Board — MediCore Hospital')

@section('portal_content')
<header class="flex flex-wrap items-center justify-between gap-space-6">
    <div>
        <h1 class="font-display text-section-heading font-semibold">IPD ward &amp; bed board</h1>
        <p class="mt-space-2 text-sm text-mc-ink/75">Atomic bed occupancy, 12:00 PM noon-cutoff stay calculation, and mid-stay ward transfers.</p>
    </div>
    <x-mc.button type="button" data-mc-modal-open="admit-modal">Admit inpatient</x-mc.button>
</header>

<section class="space-y-space-8">
    @foreach ($wards as $ward)
        <x-mc.card>
            <div class="flex flex-wrap items-center justify-between gap-space-4 mb-space-6">
                <div>
                    <h2 class="font-display text-lg font-semibold">{{ $ward->name }}</h2>
                    <p class="text-xs text-mc-ink/75">{{ $ward->floor_label }} &bull; Daily Rate: ৳{{ number_format((float) $ward->daily_rate_bdt, 2) }} BDT/day</p>
                </div>
                <x-mc.badge tone="indigo">{{ $ward->beds->where('status', 'available')->count() }} / {{ $ward->beds->count() }} available</x-mc.badge>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-space-5">
                @foreach ($ward->beds as $bed)
                    @php
                        $bg = match ($bed->status) {
                            'occupied' => 'bg-mc-surface-indigo',
                            'maintenance' => 'bg-mc-light opacity-75',
                            default => 'bg-mc-white',
                        };
                    @endphp
                    <div class="rounded-lg border border-mc-ink {{ $bg }} p-space-6 shadow-md flex flex-col justify-between gap-space-4">
                        <div class="flex items-center justify-between">
                            <span class="font-display text-base font-semibold">{{ $bed->bed_number }}</span>
                            <x-mc.badge tone="{{ $bed->status === 'occupied' ? 'lavender' : ($bed->status === 'maintenance' ? 'light' : 'white') }}">
                                {{ ucfirst($bed->status) }}
                            </x-mc.badge>
                        </div>

                        @if ($bed->status === 'occupied' && $bed->currentAdmission)
                            <div class="text-xs space-y-space-1">
                                <p class="font-semibold">{{ $bed->currentAdmission->patient?->full_name }}</p>
                                <p>{{ $bed->currentAdmission->patient?->patient_code }} &bull; {{ $bed->currentAdmission->admission_code }}</p>
                                <p>Doctor: {{ $bed->currentAdmission->admittingDoctor?->user?->name ?? 'Assigned' }}</p>
                                <p>Admitted: {{ $bed->currentAdmission->admitted_at?->format('M d, H:i') }}</p>
                            </div>
                        @elseif ($bed->status === 'available')
                            <button type="button"
                                data-admit-bed="{{ $bed->id }}"
                                class="rounded-full border border-mc-ink bg-mc-primary px-space-5 py-space-2 text-xs font-semibold text-mc-ink hover:bg-mc-surface-lavender">
                                Admit here
                            </button>
                        @endif
                    </div>
                @endforeach
            </div>
        </x-mc.card>
    @endforeach
</section>

<x-mc.card>
    <h2 class="font-display text-lg font-semibold mb-space-6">Active inpatient admissions</h2>
    @if ($activeAdmissions->isEmpty())
        <p class="text-sm text-mc-ink/75">No active inpatient admissions right now.</p>
    @else
        <div class="space-y-space-5">
            @foreach ($activeAdmissions as $adm)
                <div class="rounded-lg border border-mc-ink bg-mc-bg p-space-7 flex flex-col lg:flex-row lg:items-center justify-between gap-space-6 text-sm">
                    <div class="space-y-space-1">
                        <p class="font-semibold">{{ $adm->patient?->full_name }} ({{ $adm->admission_code }})</p>
                        <p class="text-xs text-mc-ink/75">
                            Current Bed: <strong>{{ $adm->currentBed?->bed_number }}</strong> ({{ $adm->currentBed?->ward?->name }}) &bull;
                            Segments: {{ $adm->wardStays->count() }} &bull;
                            Accrued Noon-Cutoff Preview: <strong>{{ $adm->getAttribute('preview_days') }} day(s) &bull; ৳{{ number_format((float) $adm->getAttribute('preview_total_bdt'), 2) }} BDT</strong>
                        </p>
                        <div class="flex flex-wrap gap-space-2 pt-space-1">
                            @foreach ($adm->wardStays as $stay)
                                <span class="rounded-full border border-mc-ink/40 bg-mc-white px-space-4 py-space-1 text-xs">
                                    {{ $stay->ward?->name }} ({{ $stay->bed?->bed_number }}) &bull; ৳{{ number_format((float) $stay->daily_rate_bdt_snapshot, 0) }}/d{{ $stay->ended_at ? " • {$stay->billed_days}d billed" : ' • active' }}
                                </span>
                            @endforeach
                        </div>
                    </div>
                    <div class="flex flex-wrap items-center gap-space-4">
                        <form method="POST" action="{{ route('receptionist.admissions.transfer', $adm) }}" class="flex items-center gap-space-3">
                            @csrf
                            <select name="target_bed_id" required aria-label="Target transfer bed" class="rounded-md border border-mc-ink bg-mc-white px-space-4 py-space-2 text-xs">
                                @foreach ($availableBeds as $avail)
                                    <option value="{{ $avail->id }}">{{ $avail->bed_number }} ({{ $avail->ward?->name }} — ৳{{ number_format((float) $avail->ward?->daily_rate_bdt, 0) }})</option>
                                @endforeach
                            </select>
                            <button type="submit" class="rounded-full border border-mc-ink bg-mc-surface-lavender px-space-6 py-space-2 text-xs font-semibold">Transfer</button>
                        </form>

                        <form method="POST" action="{{ route('receptionist.admissions.discharge', $adm) }}">
                            @csrf
                            <button type="submit" class="rounded-full border border-mc-ink bg-mc-primary px-space-6 py-space-2 text-xs font-semibold">Discharge &amp; bill</button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</x-mc.card>

<x-mc.modal id="admit-modal" title="Admit inpatient to bed">
    <form method="POST" action="{{ route('receptionist.admissions.admit') }}" class="space-y-space-6">
        @csrf
        <div>
            <label for="admit-patient" class="block text-xs font-medium mb-space-2">Patient</label>
            <select id="admit-patient" name="patient_id" required class="w-full rounded-md border border-mc-ink px-space-6 py-space-4 text-sm">
                @foreach ($patients as $pat)
                    <option value="{{ $pat->id }}">{{ $pat->full_name }} ({{ $pat->patient_code }})</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="admit-doctor" class="block text-xs font-medium mb-space-2">Admitting doctor</label>
            <select id="admit-doctor" name="admitting_doctor_id" required class="w-full rounded-md border border-mc-ink px-space-6 py-space-4 text-sm">
                @foreach ($doctors as $doc)
                    <option value="{{ $doc->id }}">{{ $doc->user?->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="admit-bed" class="block text-xs font-medium mb-space-2">Available bed</label>
            <select id="admit-bed" name="bed_id" required class="w-full rounded-md border border-mc-ink px-space-6 py-space-4 text-sm">
                @foreach ($availableBeds as $avail)
                    <option value="{{ $avail->id }}">{{ $avail->bed_number }} — {{ $avail->ward?->name }} (৳{{ number_format((float) $avail->ward?->daily_rate_bdt, 2) }}/day)</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="admit-reason" class="block text-xs font-medium mb-space-2">Admission reason</label>
            <textarea id="admit-reason" name="admission_reason" rows="2" required class="w-full rounded-md border border-mc-ink px-space-6 py-space-4 text-sm"></textarea>
        </div>
        <x-mc.button type="submit" class="w-full">Confirm admission</x-mc.button>
    </form>
</x-mc.modal>
@endsection
