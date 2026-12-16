@extends('layouts.portal')

@section('title', 'Vitals & Visit History — MediCore Hospital')

@section('portal_content')
<header>
    <h1 class="font-display text-section-heading font-semibold">Vitals &amp; visit history</h1>
    <p class="mt-space-2 text-sm text-mc-ink/75">Completed clinical consultations, triage vitals, and follow-up advice for {{ $patient->full_name }}.</p>
</header>

@if ($visits->isEmpty())
    <x-mc.card tone="indigo" class="text-center py-space-12">
        <p class="font-display text-lg font-semibold">No clinical visits recorded yet</p>
        <p class="mt-space-2 text-sm text-mc-ink/75">Once you check in or complete an OPD consultation, your vitals and SOAP notes appear here.</p>
    </x-mc.card>
@else
    <div class="space-y-space-8">
        @foreach ($visits as $visit)
            <x-mc.card>
                <div class="flex flex-wrap items-center justify-between gap-space-4">
                    <div>
                        <p class="font-display text-lg font-semibold">{{ $visit->doctor?->user?->name }} &bull; {{ $visit->doctor?->department?->name }}</p>
                        <p class="text-xs text-mc-ink/75">{{ $visit->appointment_date->toDateString() }} &bull; Serial {{ $visit->formattedSerial() }}</p>
                    </div>
                    <x-mc.badge tone="lavender">{{ ucfirst(str_replace('_', ' ', $visit->status)) }}</x-mc.badge>
                </div>

                @if ($visit->vital)
                    <div class="mt-space-6 rounded-lg border border-mc-ink bg-mc-surface-indigo p-space-6 space-y-space-3 text-xs">
                        <div class="grid grid-cols-2 sm:grid-cols-6 gap-space-4">
                            <div><strong>BP:</strong> {{ $visit->vital->bp_systolic }}/{{ $visit->vital->bp_diastolic }} mmHg</div>
                            <div><strong>Pulse:</strong> {{ $visit->vital->pulse_bpm }} bpm</div>
                            <div><strong>Temp:</strong> {{ $visit->vital->temperature_c }} °C</div>
                            <div><strong>SpO2:</strong> {{ $visit->vital->spo2_percent }}%</div>
                            <div><strong>Weight:</strong> {{ $visit->vital->weight_kg ? $visit->vital->weight_kg.' kg' : 'N/A' }}</div>
                            <div><strong>Triage:</strong> {{ ucfirst($visit->vital->triage_level) }}</div>
                        </div>
                        @if (!empty($visit->vital->red_flags_json))
                            <p class="font-semibold">Red flags: {{ implode(' • ', $visit->vital->red_flags_json) }}</p>
                        @endif
                    </div>
                @endif

                @if ($visit->consultation)
                    <div class="mt-space-6 space-y-space-3 text-sm">
                        <p><strong>Chief Complaint:</strong> {{ $visit->consultation->chief_complaint }}</p>
                        @if ($visit->consultation->history_of_illness)
                            <p><strong>History of Illness:</strong> {{ $visit->consultation->history_of_illness }}</p>
                        @endif
                        @if ($visit->consultation->examination_findings)
                            <p><strong>Examination Findings:</strong> {{ $visit->consultation->examination_findings }}</p>
                        @endif
                        <p><strong>Diagnosis:</strong> {{ $visit->consultation->diagnosis }}</p>
                        @if ($visit->consultation->clinical_advice)
                            <p><strong>Clinical Advice:</strong> {{ $visit->consultation->clinical_advice }}</p>
                        @endif
                        @if ($visit->consultation->follow_up_date)
                            <p><strong>Follow-Up Date:</strong> {{ $visit->consultation->follow_up_date->toDateString() }}</p>
                        @endif
                    </div>
                @endif
            </x-mc.card>
        @endforeach
    </div>
@endif
@endsection
