@extends('layouts.portal')

@section('title', 'Multi-Shift Schedule — MediCore Hospital')

@section('portal_content')
<header>
    <h1 class="font-display text-section-heading font-semibold">Multi-shift schedule &amp; limits</h1>
    <p class="mt-space-2 text-sm text-mc-ink/75">Configure non-overlapping morning and evening shifts for {{ $doctor->user?->name }}.</p>
</header>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-space-8">
    <x-mc.card class="lg:col-span-5">
        <h2 class="font-display text-lg font-semibold mb-space-6">Add new shift</h2>
        <form method="POST" action="{{ route('doctor.shifts.store') }}" class="space-y-space-5">
            @csrf
            <div>
                <label for="day_of_week" class="block text-xs font-medium mb-space-2">Day of week</label>
                <select id="day_of_week" name="day_of_week" class="w-full rounded-md border border-mc-ink px-space-6 py-space-4 text-sm">
                    @foreach ($dayNames as $num => $name)
                        <option value="{{ $num }}">{{ $name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="shift_name" class="block text-xs font-medium mb-space-2">Shift name</label>
                <input id="shift_name" name="shift_name" type="text" required placeholder="Afternoon Consultation" class="w-full rounded-md border border-mc-ink px-space-6 py-space-4 text-sm">
            </div>
            <div class="grid grid-cols-2 gap-space-4">
                <div>
                    <label for="start_time" class="block text-xs font-medium mb-space-2">Start time</label>
                    <input id="start_time" name="start_time" type="time" required class="w-full rounded-md border border-mc-ink px-space-6 py-space-4 text-sm">
                </div>
                <div>
                    <label for="end_time" class="block text-xs font-medium mb-space-2">End time</label>
                    <input id="end_time" name="end_time" type="time" required class="w-full rounded-md border border-mc-ink px-space-6 py-space-4 text-sm">
                </div>
            </div>
            <div>
                <label for="default_patient_limit" class="block text-xs font-medium mb-space-2">Daily patient limit</label>
                <input id="default_patient_limit" name="default_patient_limit" type="number" min="1" max="200" value="20" required class="w-full rounded-md border border-mc-ink px-space-6 py-space-4 text-sm">
            </div>
            <x-mc.button type="submit" class="w-full">Add shift</x-mc.button>
        </form>
    </x-mc.card>

    <x-mc.card class="lg:col-span-7">
        <h2 class="font-display text-lg font-semibold mb-space-6">Configured shifts</h2>
        <div class="space-y-space-4">
            @forelse ($shifts as $shift)
                @php $todayCounter = ($todayCounters ?? collect())->get($shift->id); @endphp
                <form method="POST" action="{{ route('doctor.shifts.update', $shift) }}" class="rounded-lg border border-mc-ink bg-mc-bg p-space-6 grid grid-cols-1 sm:grid-cols-6 gap-space-4 items-end text-sm">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="day_of_week" value="{{ $shift->day_of_week }}">
                    <div class="sm:col-span-2">
                        <p class="text-xs font-semibold text-mc-ink/70">{{ $dayNames[$shift->day_of_week] ?? 'Day' }}</p>
                        <input name="shift_name" type="text" value="{{ $shift->shift_name }}" required class="mt-space-1 w-full rounded-md border border-mc-ink bg-mc-white px-space-4 py-space-2 text-xs">
                        @if ($todayCounter)
                            <p class="mt-space-1 text-xs text-mc-ink/70">Today: {{ $todayCounter->active_bookings_count }}/{{ $todayCounter->patient_limit }} booked (Last #{{ str_pad((string) $todayCounter->last_issued_serial, 2, '0', STR_PAD_LEFT) }})</p>
                        @endif
                    </div>
                    <div>
                        <label class="text-xs">Start</label>
                        <input name="start_time" type="time" value="{{ substr((string) $shift->start_time, 0, 5) }}" required class="w-full rounded-md border border-mc-ink bg-mc-white px-space-3 py-space-2 text-xs">
                    </div>
                    <div>
                        <label class="text-xs">End</label>
                        <input name="end_time" type="time" value="{{ substr((string) $shift->end_time, 0, 5) }}" required class="w-full rounded-md border border-mc-ink bg-mc-white px-space-3 py-space-2 text-xs">
                    </div>
                    <div>
                        <label class="text-xs">Limit</label>
                        <input name="default_patient_limit" type="number" min="1" max="200" value="{{ $shift->default_patient_limit }}" required class="w-full rounded-md border border-mc-ink bg-mc-white px-space-3 py-space-2 text-xs">
                    </div>
                    <div>
                        <input type="hidden" name="is_active" value="1">
                        <button type="submit" class="w-full rounded-full border border-mc-ink bg-mc-primary px-space-4 py-space-2 text-xs font-semibold">Save</button>
                    </div>
                </form>
            @empty
                <p class="text-sm text-mc-ink/75">No shifts configured yet. Add your first shift using the form.</p>
            @endforelse
        </div>
    </x-mc.card>
</div>
@endsection
