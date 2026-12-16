@extends('layouts.portal')

@section('title', 'Receptionist Console — MediCore Hospital')

@section('portal_content')
<header class="flex flex-wrap items-center justify-between gap-space-6">
    <div>
        <h1 class="font-display text-section-heading font-semibold">Unified OPD queue &amp; walk-ins</h1>
        <p class="mt-space-2 text-sm text-mc-ink/75">Date: {{ $selectedDate }} &bull; Manage online bookings, walk-in serials, and arrival vitals.</p>
    </div>

    <div class="flex flex-wrap items-center gap-space-5">
        <form method="GET" action="{{ route('receptionist.dashboard') }}" class="flex items-center gap-space-4">
            <input type="date" name="date" value="{{ $selectedDate }}" aria-label="Filter queue date"
                class="rounded-md border border-mc-ink bg-mc-white px-space-6 py-space-4 text-sm">
            <x-mc.button type="submit" variant="secondary">Go</x-mc.button>
        </form>
        <x-mc.button type="button" data-mc-modal-open="walkin-modal">Register walk-in</x-mc.button>
    </div>
</header>

@if (session('walkin_slip'))
    @php $slip = session('walkin_slip'); @endphp
    <x-mc.card tone="lavender">
        <div class="flex flex-wrap items-center justify-between gap-space-6">
            <div class="text-sm space-y-space-1">
                <p class="font-display text-lg font-semibold">Walk-In Token Issued: {{ $slip['serial'] }}</p>
                <p><strong>Patient:</strong> {{ $slip['patient_name'] }} ({{ $slip['patient_code'] }})</p>
                <p><strong>One-Time Online Claim Code:</strong> <span class="font-mono font-semibold bg-mc-white px-space-4 py-space-1 rounded-sm border border-mc-ink">{{ $slip['claim_code'] }}</span></p>
            </div>
            <x-mc.badge tone="white">Give claim code to patient for /register merge</x-mc.badge>
        </div>
    </x-mc.card>
@endif

<section class="grid grid-cols-2 lg:grid-cols-4 gap-space-6">
    <x-mc.card><p class="text-xs text-mc-ink/70">Today's bookings</p><p class="mt-space-2 font-display text-2xl font-semibold">{{ $stats['total_bookings'] }}</p></x-mc.card>
    <x-mc.card tone="indigo"><p class="text-xs text-mc-ink/70">Checked-in waiting</p><p class="mt-space-2 font-display text-2xl font-semibold">{{ $stats['checked_in_waiting'] }}</p></x-mc.card>
    <x-mc.card tone="lavender"><p class="text-xs text-mc-ink/70">Available beds</p><p class="mt-space-2 font-display text-2xl font-semibold">{{ $stats['available_beds'] }}</p></x-mc.card>
    <x-mc.card><p class="text-xs text-mc-ink/70">Today's collections (BDT)</p><p class="mt-space-2 font-display text-2xl font-semibold">৳{{ number_format((float) $stats['today_collections_bdt'], 2) }}</p></x-mc.card>
</section>

<x-mc.card class="overflow-x-auto">
    <h2 class="font-display text-lg font-semibold mb-space-6">Live unified queue</h2>
    @if ($appointments->isEmpty())
        <p class="text-sm text-mc-ink/75">No appointments scheduled for {{ $selectedDate }}.</p>
    @else
        <table class="w-full text-left border-collapse text-sm">
            <thead>
                <tr class="border-b border-mc-ink bg-mc-surface-indigo">
                    <th class="p-space-5 font-semibold">Serial</th>
                    <th class="p-space-5 font-semibold">Patient</th>
                    <th class="p-space-5 font-semibold">Source</th>
                    <th class="p-space-5 font-semibold">Doctor &amp; shift</th>
                    <th class="p-space-5 font-semibold">Status &amp; triage</th>
                    <th class="p-space-5 font-semibold">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-mc-ink/20">
                @foreach ($appointments as $appt)
                    <tr>
                        <td class="p-space-5 font-semibold">{{ $appt->formattedSerial() }}</td>
                        <td class="p-space-5">
                            <p class="font-medium">{{ $appt->patient?->full_name }}</p>
                            <p class="text-xs text-mc-ink/70">{{ $appt->patient?->patient_code }} &bull; {{ $appt->patient?->phone }}</p>
                        </td>
                        <td class="p-space-5">
                            <x-mc.badge tone="{{ $appt->booking_source === 'walk_in' ? 'pink' : 'indigo' }}">
                                {{ $appt->booking_source === 'walk_in' ? 'Walk-In' : 'Online' }}
                            </x-mc.badge>
                        </td>
                        <td class="p-space-5">
                            <p>{{ $appt->doctor?->user?->name }}</p>
                            <p class="text-xs text-mc-ink/70">{{ $appt->doctorShift?->shift_name }}</p>
                        </td>
                        <td class="p-space-5">
                            <x-mc.badge tone="{{ $appt->vital?->triage_level === 'critical' ? 'critical' : 'lavender' }}">
                                {{ ucfirst(str_replace('_', ' ', $appt->status)) }}
                                @if ($appt->vital)
                                    ({{ ucfirst($appt->vital->triage_level) }})
                                @endif
                            </x-mc.badge>
                        </td>
                        <td class="p-space-5">
                            <div class="flex flex-wrap items-center gap-space-2">
                                @if (in_array($appt->status, ['booked', 'checked_in'], true))
                                    <button type="button"
                                        data-checkin-trigger
                                        data-action="{{ route('receptionist.appointments.checkin', $appt) }}"
                                        data-patient="{{ $appt->patient?->full_name }} ({{ $appt->formattedSerial() }})"
                                        class="rounded-full border border-mc-ink bg-mc-primary px-space-6 py-space-3 text-xs font-semibold text-mc-ink hover:bg-mc-surface-lavender">
                                        {{ $appt->vital ? 'Update vitals' : 'Check-in vitals' }}
                                    </button>
                                @else
                                    <span class="text-xs text-mc-ink/60">Finalized</span>
                                @endif
                                @if ($appt->invoice)
                                    <a href="{{ route('receptionist.invoices.show', $appt->invoice) }}"
                                        class="rounded-full border border-mc-ink bg-mc-surface-indigo px-space-5 py-space-2 text-xs font-semibold text-mc-ink hover:bg-mc-surface-lavender">
                                        Invoice
                                    </a>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</x-mc.card>

@if (isset($recentInvoices))
    <x-mc.card class="overflow-x-auto">
        <h2 class="font-display text-lg font-semibold mb-space-6">Recent &amp; open hospital invoices</h2>
        @if ($recentInvoices->isEmpty())
            <p class="text-sm text-mc-ink/75">No hospital invoices generated yet.</p>
        @else
            <table class="w-full text-left border-collapse text-sm">
                <thead>
                    <tr class="border-b border-mc-ink bg-mc-surface-indigo">
                        <th class="p-space-4 font-semibold">Invoice #</th>
                        <th class="p-space-4 font-semibold">Patient</th>
                        <th class="p-space-4 font-semibold text-right">Total (BDT)</th>
                        <th class="p-space-4 font-semibold text-right">Paid (BDT)</th>
                        <th class="p-space-4 font-semibold">Status</th>
                        <th class="p-space-4 font-semibold">Desk</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-mc-ink/20">
                    @foreach ($recentInvoices as $inv)
                        <tr>
                            <td class="p-space-4 font-semibold">{{ $inv->invoice_number }}</td>
                            <td class="p-space-4">{{ $inv->patient?->full_name }} ({{ $inv->patient?->patient_code }})</td>
                            <td class="p-space-4 text-right">৳{{ number_format((float) $inv->total_bdt, 2) }}</td>
                            <td class="p-space-4 text-right">৳{{ number_format((float) $inv->paid_bdt, 2) }}</td>
                            <td class="p-space-4">
                                <x-mc.badge tone="{{ $inv->status === 'paid' ? 'lavender' : 'pink' }}">{{ ucfirst($inv->status) }}</x-mc.badge>
                            </td>
                            <td class="p-space-4">
                                <a href="{{ route('receptionist.invoices.show', $inv) }}" class="text-xs font-semibold text-mc-link underline">Open desk</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </x-mc.card>
@endif

<x-mc.modal id="walkin-modal" title="Quick walk-in registration &amp; serial booking">
    <form method="POST" action="{{ route('receptionist.walkins.store') }}" class="space-y-space-6">
        @csrf
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-space-5">
            <div>
                <label for="wi-name" class="block text-xs font-medium mb-space-2">Full name</label>
                <input id="wi-name" name="full_name" type="text" required class="w-full rounded-md border border-mc-ink px-space-6 py-space-4 text-sm">
            </div>
            <div>
                <label for="wi-phone" class="block text-xs font-medium mb-space-2">Phone</label>
                <input id="wi-phone" name="phone" type="text" required class="w-full rounded-md border border-mc-ink px-space-6 py-space-4 text-sm">
            </div>
            <div>
                <label for="wi-dob" class="block text-xs font-medium mb-space-2">Date of birth</label>
                <input id="wi-dob" name="date_of_birth" type="date" required class="w-full rounded-md border border-mc-ink px-space-6 py-space-4 text-sm">
            </div>
            <div>
                <label for="wi-gender" class="block text-xs font-medium mb-space-2">Gender</label>
                <select id="wi-gender" name="gender" required class="w-full rounded-md border border-mc-ink px-space-6 py-space-4 text-sm">
                    <option value="male">Male</option>
                    <option value="female">Female</option>
                    <option value="other">Other</option>
                </select>
            </div>
            <div>
                <label for="wi-date" class="block text-xs font-medium mb-space-2">Appointment date</label>
                <input id="wi-date" name="appointment_date" type="date" value="{{ $selectedDate }}" required class="w-full rounded-md border border-mc-ink px-space-6 py-space-4 text-sm">
            </div>
            <div>
                <label for="wi-doctor" class="block text-xs font-medium mb-space-2">Doctor</label>
                <select id="wi-doctor" name="doctor_id" required class="w-full rounded-md border border-mc-ink px-space-6 py-space-4 text-sm">
                    @foreach ($doctors as $doc)
                        <option value="{{ $doc->id }}">{{ $doc->user?->name }} ({{ $doc->department?->name }})</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div>
            <label for="wi-shift" class="block text-xs font-medium mb-space-2">Shift</label>
            <select id="wi-shift" name="doctor_shift_id" required class="w-full rounded-md border border-mc-ink px-space-6 py-space-4 text-sm">
                @foreach ($doctors as $doc)
                    @foreach ($doc->shifts as $shift)
                        <option value="{{ $shift->id }}">{{ $doc->user?->name }} — {{ $shift->shift_name }} (Day {{ $shift->day_of_week }}, {{ substr((string) $shift->start_time, 0, 5) }}–{{ substr((string) $shift->end_time, 0, 5) }})</option>
                    @endforeach
                @endforeach
            </select>
        </div>
        <div>
            <label for="wi-allergies" class="block text-xs font-medium mb-space-2">Known allergies (optional)</label>
            <input id="wi-allergies" name="allergies_text" type="text" class="w-full rounded-md border border-mc-ink px-space-6 py-space-4 text-sm">
        </div>
        <x-mc.button type="submit" class="w-full">Register walk-in &amp; issue serial</x-mc.button>
    </form>
</x-mc.modal>

<x-mc.modal id="checkin-vitals-modal" title="Arrival check-in &amp; vitals">
    <form id="checkin-vitals-form" method="POST" action="" class="space-y-space-6">
        @csrf
        <p id="checkin-patient-label" class="text-sm font-semibold"></p>
        <div class="grid grid-cols-2 gap-space-5">
            <div>
                <label for="v-sys" class="block text-xs font-medium mb-space-2">BP systolic (mmHg)</label>
                <input id="v-sys" name="bp_systolic" type="number" min="50" max="300" placeholder="120" class="w-full rounded-md border border-mc-ink px-space-6 py-space-4 text-sm">
            </div>
            <div>
                <label for="v-dia" class="block text-xs font-medium mb-space-2">BP diastolic (mmHg)</label>
                <input id="v-dia" name="bp_diastolic" type="number" min="30" max="200" placeholder="80" class="w-full rounded-md border border-mc-ink px-space-6 py-space-4 text-sm">
            </div>
            <div>
                <label for="v-pulse" class="block text-xs font-medium mb-space-2">Pulse (bpm)</label>
                <input id="v-pulse" name="pulse_bpm" type="number" min="20" max="250" placeholder="76" class="w-full rounded-md border border-mc-ink px-space-6 py-space-4 text-sm">
            </div>
            <div>
                <label for="v-temp" class="block text-xs font-medium mb-space-2">Temperature (°C)</label>
                <input id="v-temp" name="temperature_c" type="number" step="0.1" min="30" max="45" placeholder="36.8" class="w-full rounded-md border border-mc-ink px-space-6 py-space-4 text-sm">
            </div>
            <div>
                <label for="v-spo2" class="block text-xs font-medium mb-space-2">SpO2 (%)</label>
                <input id="v-spo2" name="spo2_percent" type="number" min="40" max="100" placeholder="98" class="w-full rounded-md border border-mc-ink px-space-6 py-space-4 text-sm">
            </div>
            <div>
                <label for="v-weight" class="block text-xs font-medium mb-space-2">Weight (kg)</label>
                <input id="v-weight" name="weight_kg" type="number" step="0.1" min="0.5" max="400" placeholder="68.5" class="w-full rounded-md border border-mc-ink px-space-6 py-space-4 text-sm">
            </div>
        </div>
        <x-mc.button type="submit" class="w-full">Save vitals &amp; check in</x-mc.button>
    </form>
</x-mc.modal>
@endsection
