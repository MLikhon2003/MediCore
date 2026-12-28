@extends('layouts.app')

@section('title', 'Find Doctors & Book Serials')
@section('seo_description', 'Browse MediCore Hospital specialists by department, compare multi-shift morning and evening schedules, and book sequential OPD serial tokens online.')
@section('seo_canonical', route('doctors.index'))
@section('seo_keywords', 'MediCore Doctors, Cardiology, Neurology, Pediatrics, Orthopedics, Dermatology, OPD Serial Booking')

@section('content')
@php
    $dayNames = [0 => 'Sunday', 1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday'];
@endphp
<div class="min-h-screen bg-mc-bg py-space-10 px-space-8">
    <div class="max-w-[1280px] mx-auto space-y-space-10">
        <header class="rounded-full bg-mc-white border border-mc-ink shadow-sm px-space-8 py-space-5 flex flex-wrap items-center justify-between gap-space-6">
            <a href="{{ route('home') }}" class="font-display text-lg font-semibold text-mc-ink">MediCore Hospital</a>
            <div class="flex items-center gap-space-6 text-sm font-medium">
                <a href="{{ route('home') }}" class="hover:text-mc-link">Home</a>
                @auth
                    <a href="{{ route(auth()->user()->dashboardRoute()) }}" class="text-mc-link underline">My portal</a>
                @else
                    <a href="{{ route('login') }}" class="hover:text-mc-link">Portal sign in</a>
                    <x-mc.button href="{{ route('register') }}">Create patient account</x-mc.button>
                @endauth
            </div>
        </header>

        <section class="rounded-7 border border-mc-ink bg-mc-surface-indigo shadow-sm p-space-11">
            <h1 class="font-display text-section-heading font-semibold">Find a specialist &amp; book a serial</h1>
            <p class="mt-space-3 text-sm text-mc-ink/80">Search by doctor or specialty, inspect morning and evening shift capacity, and reserve your sequential serial.</p>

            <form id="directory-filter-form" method="GET" action="{{ route('doctors.index') }}" class="mt-space-8 grid grid-cols-1 md:grid-cols-12 gap-space-6">
                <input id="dir-q" name="q" type="search" value="{{ $filters['q'] }}" placeholder="Search doctor, qualification, or specialty..."
                    class="md:col-span-4 rounded-md border border-mc-ink bg-mc-white px-space-7 py-space-5 text-sm">

                <select id="dir-department" name="department_id" class="md:col-span-3 rounded-md border border-mc-ink bg-mc-white px-space-7 py-space-5 text-sm">
                    <option value="">All departments</option>
                    @foreach ($departments as $dept)
                        <option value="{{ $dept->id }}" @selected((string) $filters['department_id'] === (string) $dept->id)>{{ $dept->name }} ({{ $dept->doctors_count ?? 0 }})</option>
                    @endforeach
                </select>

                <select id="dir-day" name="day" class="md:col-span-2 rounded-md border border-mc-ink bg-mc-white px-space-7 py-space-5 text-sm">
                    <option value="">Any visiting day</option>
                    @foreach ($dayNames as $num => $label)
                        <option value="{{ $num }}" @selected((string) $filters['day'] === (string) $num)>{{ $label }}</option>
                    @endforeach
                </select>

                <select id="dir-currency" name="currency" class="md:col-span-2 rounded-md border border-mc-ink bg-mc-white px-space-7 py-space-5 text-sm">
                    @foreach ($currencies as $curr)
                        <option value="{{ $curr->code }}" @selected($filters['currency'] === $curr->code)>{{ $curr->code }} ({{ $curr->symbol }})</option>
                    @endforeach
                </select>

                <button type="submit" class="md:col-span-1 rounded-md border border-mc-ink bg-mc-primary px-space-6 py-space-5 text-sm font-semibold text-mc-ink shadow-sm hover:bg-mc-surface-lavender">
                    Filter
                </button>
            </form>
        </section>

        @if ($errors->any())
            <div role="alert" class="rounded-lg border border-mc-ink bg-mc-surface-pink px-space-8 py-space-6 text-sm">
                {{ $errors->first() }}
            </div>
        @endif

        <section id="directory-results" class="grid grid-cols-1 md:grid-cols-2 gap-space-8" aria-live="polite">
            @forelse ($doctors as $doc)
                <article class="rounded-7 border border-mc-ink bg-mc-white shadow-sm p-space-10 flex flex-col justify-between gap-space-8">
                    <div class="flex items-start gap-space-7">
                        <img src="{{ asset(ltrim((string) ($doc['avatar_path'] ?: '/images/medicore/dr-marcus-lee.webp'), '/')) }}"
                            alt="{{ $doc['name'] }}" loading="lazy" decoding="async" class="w-20 h-20 rounded-7 border border-mc-ink object-cover shrink-0">
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center justify-between gap-space-4">
                                <h2 class="font-display text-lg font-semibold">{{ $doc['name'] }}</h2>
                                <x-mc.badge tone="pink">{{ $doc['department'] }}</x-mc.badge>
                            </div>
                            <p class="mt-space-2 text-xs font-medium text-mc-ink/75">
                                {{ $doc['qualification'] }} &bull; {{ $doc['specialization'] }}
                                @if (!empty($doc['registration_no']))
                                    &bull; Reg: {{ $doc['registration_no'] }}
                                @endif
                            </p>
                            <p class="mt-space-4 text-sm font-semibold text-mc-ink">
                                Consultation Fee: {{ $doc['currency_symbol'] }}{{ number_format($doc['fee_converted'], 2) }} {{ $doc['currency'] }}
                                @if ($doc['currency'] !== 'BDT')
                                    <span class="text-xs font-normal text-mc-ink/70">(৳{{ number_format($doc['fee_bdt'], 2) }} BDT)</span>
                                @endif
                            </p>
                        </div>
                    </div>

                    <div class="space-y-space-4">
                        <p class="text-xs font-semibold uppercase tracking-wider text-mc-ink/70">Available shifts</p>
                        <div class="flex flex-wrap gap-space-4">
                            @forelse ($doc['shifts'] as $shift)
                                <button type="button"
                                    data-book-shift
                                    data-doctor-id="{{ $doc['id'] }}"
                                    data-doctor-name="{{ $doc['name'] }}"
                                    data-shift-id="{{ $shift['id'] }}"
                                    data-shift-label="{{ $shift['shift_name'] }} ({{ $shift['start_time'] }}–{{ $shift['end_time'] }})"
                                    data-shift-date="{{ $shift['date'] }}"
                                    data-next-serial="#{{ str_pad((string) $shift['next_serial'], 2, '0', STR_PAD_LEFT) }}"
                                    data-remaining="{{ $shift['remaining'] }}"
                                    data-fee-display="{{ $doc['currency_symbol'] }}{{ number_format($doc['fee_converted'], 2) }} {{ $doc['currency'] }}"
                                    class="rounded-full border border-mc-ink bg-mc-surface-lavender hover:bg-mc-primary px-space-7 py-space-4 text-xs font-semibold text-mc-ink transition duration-fast">
                                    {{ $shift['shift_name'] }} {{ $shift['start_time'] }}–{{ $shift['end_time'] }} &bull; {{ $shift['remaining'] }} left ({{ $shift['date'] }})
                                </button>
                            @empty
                                <span class="text-xs text-mc-ink/60">No active shifts scheduled for this date.</span>
                            @endforelse
                        </div>
                    </div>
                </article>
            @empty
                <div class="md:col-span-2 rounded-7 border border-mc-ink bg-mc-surface-indigo p-space-12 text-center">
                    <p class="font-display text-lg font-semibold">No matching doctors found</p>
                    <p class="mt-space-2 text-sm text-mc-ink/75">Try clearing your search filter or choosing another visiting day.</p>
                </div>
            @endforelse
        </section>
    </div>
</div>

<x-mc.modal id="book-serial-modal" title="Confirm sequential serial booking">
    @auth
        @if (auth()->user()->role === 'patient')
            <form method="POST" action="{{ route('patient.appointments.store') }}" class="space-y-space-7">
                @csrf
                <input type="hidden" name="doctor_id" id="modal-doctor-id">
                <input type="hidden" name="doctor_shift_id" id="modal-shift-id">
                <input type="hidden" name="appointment_date" id="modal-appointment-date">

                <div class="rounded-lg border border-mc-ink bg-mc-surface-indigo p-space-7 space-y-space-2 text-sm">
                    <p><strong>Doctor:</strong> <span id="modal-doctor-name"></span></p>
                    <p><strong>Shift:</strong> <span id="modal-shift-label"></span></p>
                    <p><strong>Date:</strong> <span id="modal-date-display"></span></p>
                    <p><strong>Estimated Next Serial:</strong> <span id="modal-next-serial" class="font-semibold"></span> (<span id="modal-remaining"></span> slots left)</p>
                    <p><strong>Consultation Fee:</strong> <span id="modal-fee-display"></span></p>
                </div>

                <div>
                    <label for="reason_for_visit" class="block text-sm font-medium mb-space-2">Reason for visit (optional)</label>
                    <textarea id="reason_for_visit" name="reason_for_visit" rows="3" placeholder="Briefly describe symptoms or follow-up reason..."
                        class="w-full rounded-md border border-mc-ink bg-mc-white px-space-7 py-space-5 text-sm"></textarea>
                </div>

                <x-mc.button type="submit" class="w-full">Confirm serial booking</x-mc.button>
            </form>
        @else
            <p class="text-sm text-mc-ink/80">You are signed in as {{ auth()->user()->role }}. Staff register walk-ins from the Receptionist Dashboard.</p>
        @endif
    @else
        <div class="space-y-space-6 text-sm">
            <p>Please sign in as a patient (or register / claim a walk-in slip) to confirm this sequential serial.</p>
            <div class="flex flex-wrap gap-space-4">
                <x-mc.button href="{{ route('login') }}">Sign in</x-mc.button>
                <x-mc.button variant="secondary" href="{{ route('register') }}">Create patient account</x-mc.button>
            </div>
        </div>
    @endauth
</x-mc.modal>
@endsection
