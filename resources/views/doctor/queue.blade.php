@extends('layouts.portal')

@section('title', 'Live Serial Queue — MediCore Hospital')

@section('portal_content')
<header class="flex flex-wrap items-center justify-between gap-space-6">
    <div>
        <h1 class="font-display text-section-heading font-semibold">Doctor live serial queue</h1>
        <p class="mt-space-2 text-sm text-mc-ink/75">
            {{ $doctor->user?->name }} &bull; {{ $doctor->department?->name }} &bull; {{ $selectedDate }}
        </p>
        <p class="mt-space-1 text-xs text-mc-ink/70">
            {{ $doctor->qualification }} &bull; {{ $doctor->specialization }} &bull; Reg: {{ $doctor->registration_no }} &bull; Fee: ৳{{ number_format((float) $doctor->consultation_fee_bdt, 2) }} BDT
        </p>
    </div>
    <form method="GET" action="{{ route('doctor.queue') }}" class="flex items-center gap-space-4">
        <input type="date" name="date" value="{{ $selectedDate }}" aria-label="Queue date" class="rounded-md border border-mc-ink bg-mc-white px-space-6 py-space-4 text-sm">
        <x-mc.button type="submit" variant="secondary">Load date</x-mc.button>
    </form>
</header>

@if (isset($queueStats))
    <section class="grid grid-cols-3 gap-space-6">
        <x-mc.card><p class="text-xs text-mc-ink/70">Active serials ({{ $selectedDate }})</p><p class="mt-space-2 font-display text-2xl font-semibold">{{ $queueStats['total_active'] }}</p></x-mc.card>
        <x-mc.card tone="indigo"><p class="text-xs text-mc-ink/70">Checked-in waiting</p><p class="mt-space-2 font-display text-2xl font-semibold">{{ $queueStats['waiting'] }}</p></x-mc.card>
        <x-mc.card tone="lavender"><p class="text-xs text-mc-ink/70">Completed consults</p><p class="mt-space-2 font-display text-2xl font-semibold">{{ $queueStats['completed'] }}</p></x-mc.card>
    </section>
@endif

<div class="grid grid-cols-1 lg:grid-cols-12 gap-space-8">
    <div class="lg:col-span-5 space-y-space-5">
        <x-mc.card>
            <h2 class="font-display text-lg font-semibold mb-space-5">Ordered queue</h2>
            @if ($appointments->isEmpty())
                <p class="text-sm text-mc-ink/75">No appointments scheduled for {{ $selectedDate }}.</p>
            @else
                <div class="space-y-space-4">
                    @foreach ($appointments as $appt)
                        <div class="rounded-lg border border-mc-ink p-space-6 {{ $activeAppointment?->id === $appt->id ? 'bg-mc-surface-lavender' : 'bg-mc-bg' }}">
                            <div class="flex items-center justify-between gap-space-4">
                                <div>
                                    <span class="font-semibold">{{ $appt->formattedSerial() }}</span>
                                    <span class="ml-space-3 font-medium">{{ $appt->patient?->full_name }}</span>
                                    <p class="text-xs text-mc-ink/70">
                                        {{ $appt->patient?->patient_code }} &bull; {{ ucfirst((string) $appt->patient?->gender) }} &bull; DOB: {{ $appt->patient?->date_of_birth?->toDateString() }}
                                    </p>
                                    <p class="text-xs text-mc-ink/70">
                                        {{ $appt->doctorShift?->shift_name }} &bull; {{ $appt->booking_source === 'walk_in' ? 'Walk-In' : 'Online' }} &bull; {{ ucfirst(str_replace('_', ' ', $appt->status)) }}
                                    </p>
                                    @if ($appt->patient?->allergies_text)
                                        <p class="text-xs font-semibold text-mc-ink mt-space-1">Allergy: {{ $appt->patient->allergies_text }}</p>
                                    @endif
                                    @if ($appt->vital)
                                        <p class="text-xs text-mc-ink/80 mt-space-1">BP {{ $appt->vital->bp_systolic }}/{{ $appt->vital->bp_diastolic }} &bull; SpO2 {{ $appt->vital->spo2_percent }}%</p>
                                    @endif
                                </div>
                                <x-mc.badge tone="{{ $appt->vital?->triage_level === 'critical' ? 'critical' : 'white' }}">
                                    {{ $appt->vital ? ucfirst($appt->vital->triage_level) : 'No vitals' }}
                                </x-mc.badge>
                            </div>

                            @if (in_array($appt->status, ['booked', 'checked_in', 'in_consultation'], true))
                                <div class="mt-space-5 flex flex-wrap gap-space-3">
                                    <form method="POST" action="{{ route('doctor.appointments.call', $appt) }}">
                                        @csrf
                                        <button type="submit" class="rounded-full border border-mc-ink bg-mc-primary px-space-6 py-space-2 text-xs font-semibold">Call / Open</button>
                                    </form>
                                    <form method="POST" action="{{ route('doctor.appointments.skip', $appt) }}">
                                        @csrf
                                        <button type="submit" class="rounded-full border border-mc-ink bg-mc-white px-space-6 py-space-2 text-xs font-semibold">Skip to end</button>
                                    </form>
                                    <form method="POST" action="{{ route('doctor.appointments.noshow', $appt) }}">
                                        @csrf
                                        <button type="submit" class="rounded-full border border-mc-ink bg-mc-surface-pink px-space-6 py-space-2 text-xs font-semibold">No-show</button>
                                    </form>
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </x-mc.card>
    </div>

    <div class="lg:col-span-7">
        @if ($activeAppointment)
            <x-mc.card>
                <div class="flex items-center justify-between gap-space-4 mb-space-6">
                    <div>
                        <h2 class="font-display text-xl font-semibold">Active patient: {{ $activeAppointment->patient?->full_name }}</h2>
                        <p class="text-xs text-mc-ink/75">{{ $activeAppointment->patient?->patient_code }} &bull; Serial {{ $activeAppointment->formattedSerial() }}</p>
                    </div>
                    <x-mc.button href="{{ route('doctor.consultations.show', $activeAppointment) }}">Open full SOAP workspace</x-mc.button>
                </div>

                @if ($activeAppointment->patient?->allergies_text)
                    <div class="mb-space-6 rounded-lg border border-mc-ink bg-mc-surface-pink p-space-6 text-sm font-medium">
                        Allergies alert: {{ $activeAppointment->patient->allergies_text }}
                    </div>
                @endif

                @if ($activeAppointment->vital)
                    <div class="mb-space-6 rounded-lg border border-mc-ink bg-mc-surface-indigo p-space-6 grid grid-cols-3 gap-space-4 text-xs">
                        <div><strong>BP:</strong> {{ $activeAppointment->vital->bp_systolic }}/{{ $activeAppointment->vital->bp_diastolic }}</div>
                        <div><strong>Temp:</strong> {{ $activeAppointment->vital->temperature_c }} °C</div>
                        <div><strong>SpO2:</strong> {{ $activeAppointment->vital->spo2_percent }}%</div>
                    </div>
                @endif

                <p class="text-sm text-mc-ink/80">Click <strong>Open full SOAP workspace</strong> to document history, findings, diagnosis, and auto-generate the consultation invoice.</p>
            </x-mc.card>
        @else
            <x-mc.card tone="indigo" class="text-center py-space-12">
                <p class="font-display text-lg font-semibold">Queue clear</p>
                <p class="mt-space-2 text-sm text-mc-ink/75">Select or call a checked-in patient from the queue list to begin consultation.</p>
            </x-mc.card>
        @endif
    </div>
</div>
@endsection
