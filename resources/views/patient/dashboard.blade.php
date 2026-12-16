@extends('layouts.portal')

@section('title', 'Patient Portal — MediCore Hospital')

@section('portal_content')
<header class="flex flex-wrap items-center justify-between gap-space-6">
    <div>
        <h1 class="font-display text-section-heading font-semibold">My serials &amp; bookings</h1>
        <p class="mt-space-2 text-sm text-mc-ink/75">{{ $patient->full_name }} &bull; Patient Code: <strong>{{ $patient->patient_code }}</strong> &bull; Phone: {{ $patient->phone }}</p>
    </div>
    <x-mc.button href="{{ route('doctors.index') }}">Book new serial</x-mc.button>
</header>

<x-mc.card tone="indigo" class="grid grid-cols-2 sm:grid-cols-4 gap-space-5 text-xs">
    <div>
        <span class="block text-mc-ink/70">Date of birth</span>
        <strong>{{ $patient->date_of_birth?->toDateString() ?? 'N/A' }}</strong>
    </div>
    <div>
        <span class="block text-mc-ink/70">Gender / Blood group</span>
        <strong>{{ ucfirst((string) $patient->gender) }}{{ $patient->blood_group ? ' • '.$patient->blood_group : '' }}</strong>
    </div>
    <div>
        <span class="block text-mc-ink/70">Allergies</span>
        <strong>{{ $patient->allergies_text ?: 'None recorded' }}</strong>
    </div>
    <div>
        <span class="block text-mc-ink/70">Chronic conditions</span>
        <strong>{{ $patient->chronic_conditions_text ?: 'None recorded' }}</strong>
    </div>
</x-mc.card>

@if (isset($admissions) && $admissions->isNotEmpty())
    <x-mc.card>
        <h2 class="font-display text-lg font-semibold mb-space-4">Inpatient admissions</h2>
        <div class="space-y-space-3 text-sm">
            @foreach ($admissions as $adm)
                <div class="rounded-lg border border-mc-ink/30 bg-mc-bg p-space-5 flex flex-wrap items-center justify-between gap-space-4">
                    <div>
                        <p class="font-semibold">{{ $adm->admission_code }} &bull; {{ $adm->currentBed?->ward?->name ?? 'Ward' }} ({{ $adm->currentBed?->bed_number ?? 'Discharged' }})</p>
                        <p class="text-xs text-mc-ink/75">
                            Admitted: {{ $adm->admitted_at?->format('Y-m-d H:i') }}
                            @if ($adm->discharged_at)
                                &bull; Discharged: {{ $adm->discharged_at->format('Y-m-d H:i') }}
                            @endif
                        </p>
                    </div>
                    <x-mc.badge tone="{{ $adm->status === 'admitted' ? 'lavender' : 'white' }}">{{ ucfirst($adm->status) }}</x-mc.badge>
                </div>
            @endforeach
        </div>
    </x-mc.card>
@endif

@if ($appointments->isEmpty())
    <x-mc.card tone="indigo" class="text-center py-space-12">
        <p class="font-display text-lg font-semibold">No appointments booked yet</p>
        <p class="mt-space-2 text-sm text-mc-ink/75">Browse our multi-shift specialists to reserve your next serial.</p>
        <div class="mt-space-6">
            <x-mc.button href="{{ route('doctors.index') }}">Explore doctors</x-mc.button>
        </div>
    </x-mc.card>
@else
    <div class="grid grid-cols-1 md:grid-cols-2 gap-space-8">
        @foreach ($appointments as $appt)
            <x-mc.card>
                <div class="flex items-start justify-between gap-space-4">
                    <div>
                        <span class="inline-flex rounded-full border border-mc-ink bg-mc-surface-lavender px-space-6 py-space-2 text-sm font-semibold">
                            Serial {{ $appt->formattedSerial() }}
                        </span>
                        <h2 class="mt-space-5 font-display text-lg font-semibold">{{ $appt->doctor?->user?->name }}</h2>
                        <p class="text-xs text-mc-ink/75">{{ $appt->doctor?->department?->name }} &bull; {{ $appt->doctorShift?->shift_name }}</p>
                    </div>
                    <div class="flex flex-wrap gap-space-2">
                        <x-mc.badge tone="{{ $appt->booking_source === 'walk_in' ? 'pink' : 'white' }}">
                            {{ $appt->booking_source === 'walk_in' ? 'Walk-In' : 'Online' }}
                        </x-mc.badge>
                        <x-mc.badge tone="{{ $appt->status === 'cancelled' ? 'pink' : 'indigo' }}">
                            {{ ucfirst(str_replace('_', ' ', $appt->status)) }}
                        </x-mc.badge>
                    </div>
                </div>

                <div class="mt-space-6 text-sm space-y-space-2">
                    <p><strong>Date:</strong> {{ $appt->appointment_date->toDateString() }}</p>
                    <p><strong>Shift Window:</strong> {{ substr((string) $appt->doctorShift?->start_time, 0, 5) }}–{{ substr((string) $appt->doctorShift?->end_time, 0, 5) }}</p>
                    @if ($appt->reason_for_visit)
                        <p><strong>Reason:</strong> {{ $appt->reason_for_visit }}</p>
                    @endif
                </div>

                @if ($appt->status === 'booked')
                    <div class="mt-space-7 pt-space-6 border-t border-mc-ink/20">
                        @if ($appt->getAttribute('can_cancel_online'))
                            <form method="POST" action="{{ route('patient.appointments.cancel', $appt) }}">
                                @csrf
                                <x-mc.button type="submit" variant="danger">Cancel appointment</x-mc.button>
                            </form>
                        @else
                            <p class="text-xs rounded-md border border-mc-ink bg-mc-surface-pink p-space-5">
                                Online cancellation closes 2 hours before shift start. Please contact reception.
                            </p>
                        @endif
                    </div>
                @endif
            </x-mc.card>
        @endforeach
    </div>
@endif
@endsection
