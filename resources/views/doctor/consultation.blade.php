@extends('layouts.portal')

@section('title', 'SOAP Consultation — MediCore Hospital')

@section('portal_content')
<header class="flex flex-wrap items-center justify-between gap-space-6">
    <div>
        <a href="{{ route('doctor.queue') }}" class="text-sm font-medium text-mc-link underline">Back to live queue</a>
        <h1 class="mt-space-3 font-display text-section-heading font-semibold">
            {{ $appointment->patient?->full_name }} &bull; Serial {{ $appointment->formattedSerial() }}
        </h1>
        <p class="text-sm text-mc-ink/75">
            {{ $appointment->patient?->patient_code }} &bull; {{ ucfirst((string) $appointment->patient?->gender) }} &bull; DOB: {{ $appointment->patient?->date_of_birth?->toDateString() }}
        </p>
    </div>
    <x-mc.badge tone="lavender">{{ ucfirst(str_replace('_', ' ', $appointment->status)) }}</x-mc.badge>
</header>

@if ($appointment->patient?->allergies_text || $appointment->patient?->chronic_conditions_text)
    <div role="alert" class="rounded-lg border border-mc-ink bg-mc-surface-pink p-space-7 text-sm font-semibold space-y-space-1">
        @if ($appointment->patient?->allergies_text)
            <p>Allergies Banner: {{ $appointment->patient->allergies_text }}</p>
        @endif
        @if ($appointment->patient?->chronic_conditions_text)
            <p class="text-xs font-medium">Chronic Conditions: {{ $appointment->patient->chronic_conditions_text }}</p>
        @endif
    </div>
@endif

@if ($appointment->vital)
    <x-mc.card tone="indigo">
        <div class="flex flex-wrap items-center justify-between gap-space-4 mb-space-4">
            <h2 class="font-display text-lg font-semibold">Intake vitals</h2>
            <x-mc.badge tone="{{ $appointment->vital->triage_level === 'critical' ? 'critical' : 'lavender' }}">
                Triage: {{ ucfirst($appointment->vital->triage_level) }}
            </x-mc.badge>
        </div>
        <div class="grid grid-cols-2 sm:grid-cols-6 gap-space-4 text-sm">
            <div><strong>BP:</strong> {{ $appointment->vital->bp_systolic }}/{{ $appointment->vital->bp_diastolic }}</div>
            <div><strong>Pulse:</strong> {{ $appointment->vital->pulse_bpm }} bpm</div>
            <div><strong>Temp:</strong> {{ $appointment->vital->temperature_c }} °C</div>
            <div><strong>SpO2:</strong> {{ $appointment->vital->spo2_percent }}%</div>
            <div><strong>Weight:</strong> {{ $appointment->vital->weight_kg }} kg</div>
        </div>
        @if (!empty($appointment->vital->red_flags_json))
            <p class="mt-space-4 text-xs font-semibold">Red flags: {{ implode(' • ', $appointment->vital->red_flags_json) }}</p>
        @endif
    </x-mc.card>
@endif

@if ($pastConsultations->isNotEmpty())
    <details class="rounded-7 border border-mc-ink bg-mc-white shadow-sm p-space-8">
        <summary class="cursor-pointer font-display text-base font-semibold">Past visits ({{ $pastConsultations->count() }})</summary>
        <div class="mt-space-6 space-y-space-4">
            @foreach ($pastConsultations as $past)
                <div class="rounded-md border border-mc-ink/30 bg-mc-bg p-space-6 text-sm space-y-space-1">
                    <p class="font-semibold">{{ $past->created_at?->toDateString() }} — {{ $past->doctor?->user?->name }}</p>
                    <p><strong>Diagnosis:</strong> {{ $past->diagnosis }}</p>
                    <p><strong>Advice:</strong> {{ $past->clinical_advice }}</p>
                    @if ($past->appointment?->vital)
                        <p class="text-xs text-mc-ink/75">Prior Vitals: BP {{ $past->appointment->vital->bp_systolic }}/{{ $past->appointment->vital->bp_diastolic }} &bull; Temp {{ $past->appointment->vital->temperature_c }} °C &bull; SpO2 {{ $past->appointment->vital->spo2_percent }}%</p>
                    @endif
                </div>
            @endforeach
        </div>
    </details>
@endif

<x-mc.card>
    <div class="flex flex-wrap items-center justify-between gap-space-4 mb-space-6">
        <h2 class="font-display text-lg font-semibold">SOAP clinical notes</h2>
        <button type="button" data-open-ai-copilot
            class="rounded-full border border-mc-ink bg-mc-surface-lavender px-space-6 py-space-3 text-xs font-semibold text-mc-ink hover:bg-mc-primary">
            Open AI Copilot
        </button>
    </div>
    <form method="POST" action="{{ route('doctor.consultations.store', $appointment) }}" class="space-y-space-6">
        @csrf
        <input type="hidden" id="ai_draft_used" name="ai_draft_used" value="0">

        <div>
            <label for="chief_complaint" class="block text-sm font-medium mb-space-2">Subjective — Chief complaint</label>
            <textarea id="chief_complaint" name="chief_complaint" rows="2" required
                class="w-full rounded-md border border-mc-ink bg-mc-white px-space-7 py-space-5 text-sm">{{ old('chief_complaint', $appointment->consultation?->chief_complaint ?? $appointment->reason_for_visit) }}</textarea>
        </div>

        <div>
            <label for="history_of_illness" class="block text-sm font-medium mb-space-2">Subjective — History of present illness</label>
            <textarea id="history_of_illness" name="history_of_illness" rows="3"
                class="w-full rounded-md border border-mc-ink bg-mc-white px-space-7 py-space-5 text-sm">{{ old('history_of_illness', $appointment->consultation?->history_of_illness) }}</textarea>
        </div>

        <div>
            <label for="examination_findings" class="block text-sm font-medium mb-space-2">Objective — Examination findings</label>
            <textarea id="examination_findings" name="examination_findings" rows="3"
                class="w-full rounded-md border border-mc-ink bg-mc-white px-space-7 py-space-5 text-sm">{{ old('examination_findings', $appointment->consultation?->examination_findings) }}</textarea>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-space-6">
            <div>
                <label for="diagnosis" class="block text-sm font-medium mb-space-2">Assessment — Primary diagnosis</label>
                <input id="diagnosis" name="diagnosis" type="text" required value="{{ old('diagnosis', $appointment->consultation?->diagnosis) }}"
                    class="w-full rounded-md border border-mc-ink bg-mc-white px-space-7 py-space-5 text-sm">
            </div>
            <div>
                <label for="follow_up_date" class="block text-sm font-medium mb-space-2">Follow-up date (optional)</label>
                <input id="follow_up_date" name="follow_up_date" type="date" value="{{ old('follow_up_date', $appointment->consultation?->follow_up_date?->toDateString()) }}"
                    class="w-full rounded-md border border-mc-ink bg-mc-white px-space-7 py-space-5 text-sm">
            </div>
        </div>

        <div>
            <label for="clinical_advice" class="block text-sm font-medium mb-space-2">Plan — Clinical advice &amp; instructions</label>
            <textarea id="clinical_advice" name="clinical_advice" rows="3"
                class="w-full rounded-md border border-mc-ink bg-mc-white px-space-7 py-space-5 text-sm">{{ old('clinical_advice', $appointment->consultation?->clinical_advice) }}</textarea>
        </div>

        <x-mc.button type="submit">Complete consultation &amp; generate consultation invoice</x-mc.button>
    </form>
</x-mc.card>
@endsection
