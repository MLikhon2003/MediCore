@extends('layouts.portal')

@section('title', 'Admin Governance Console — MediCore Hospital')

@section('portal_content')
<div data-admin-console class="space-y-space-8">
    <header>
        <h1 class="font-display text-section-heading font-semibold">Admin governance console</h1>
        <p class="mt-space-2 text-sm text-mc-ink/75">Manage departments, staff activation, doctor fees, exchange rates, Groq AI telemetry, and audit logs.</p>
    </header>

    <section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-space-6">
        <x-mc.card>
            <p class="text-xs text-mc-ink/70">Staff (Active / Total)</p>
            <p class="mt-space-2 font-display text-xl font-semibold tabular-nums whitespace-nowrap">{{ $overviewStats['active_staff'] ?? 0 }} / {{ $overviewStats['total_staff'] ?? 0 }}</p>
        </x-mc.card>
        <x-mc.card tone="indigo">
            <p class="text-xs text-mc-ink/70">Patients (Online / Walk-In)</p>
            <p class="mt-space-2 font-display text-xl font-semibold tabular-nums whitespace-nowrap">{{ $overviewStats['online_patients'] ?? 0 }} / {{ $overviewStats['walkin_patients'] ?? 0 }}</p>
        </x-mc.card>
        <x-mc.card tone="lavender">
            <p class="text-xs text-mc-ink/70">Today's appointments &amp; beds</p>
            <p class="mt-space-2 font-display text-lg font-semibold tabular-nums whitespace-nowrap">{{ $overviewStats['todays_appointments'] ?? 0 }} appts &bull; {{ $overviewStats['occupied_beds'] ?? 0 }}/{{ $overviewStats['total_beds'] ?? 0 }} beds</p>
        </x-mc.card>
        <x-mc.card>
            <p class="text-xs text-mc-ink/70">Revenue / Outstanding (BDT)</p>
            <p class="mt-space-2 font-display text-lg font-semibold tabular-nums whitespace-nowrap">৳{{ number_format((float) ($overviewStats['revenue_collected_bdt'] ?? 0), 2) }} / ৳{{ number_format((float) ($overviewStats['outstanding_balance_bdt'] ?? 0), 2) }}</p>
        </x-mc.card>
    </section>

    <section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-space-6">
        <x-mc.card>
            <p class="text-xs text-mc-ink/70">AI interactions</p>
            <p class="mt-space-2 font-display text-xl font-semibold tabular-nums whitespace-nowrap">{{ $aiStats['total'] }}</p>
        </x-mc.card>
        <x-mc.card tone="indigo">
            <p class="text-xs text-mc-ink/70">AI accepted drafts</p>
            <p class="mt-space-2 font-display text-xl font-semibold tabular-nums whitespace-nowrap">{{ $aiStats['accepted'] }}</p>
        </x-mc.card>
        <x-mc.card tone="pink">
            <p class="text-xs text-mc-ink/70">AI fallbacks</p>
            <p class="mt-space-2 font-display text-xl font-semibold tabular-nums whitespace-nowrap">{{ $aiStats['fallbacks'] }}</p>
        </x-mc.card>
        <x-mc.card tone="lavender">
            <p class="text-xs text-mc-ink/70">Median/avg AI latency</p>
            <p class="mt-space-2 font-display text-xl font-semibold tabular-nums whitespace-nowrap">{{ $aiStats['avg_latency_ms'] }} ms</p>
        </x-mc.card>
    </section>

    <x-mc.card>
        <div class="flex flex-wrap items-center justify-between gap-space-4 mb-space-6">
            <div>
                <h2 class="font-display text-lg font-semibold">AI Copilot &amp; Groq API Configuration</h2>
                <p class="mt-space-1 text-xs text-mc-ink/75">Store an encrypted Groq API key in MySQL, select active models, and test connectivity without editing server files.</p>
            </div>
            @if ($groqSettings['masked_key'])
                <x-mc.badge tone="lavender">Configured: {{ $groqSettings['masked_key'] }}</x-mc.badge>
            @elseif ($groqSettings['has_env_fallback'])
                <x-mc.badge tone="indigo">Using .env fallback key</x-mc.badge>
            @else
                <x-mc.badge tone="pink">Not Configured</x-mc.badge>
            @endif
        </div>

        <div id="groq-test-status" role="status" class="hidden mb-space-6 rounded-lg border border-mc-ink p-space-5 text-sm font-medium"></div>

        <form method="POST" action="{{ route('admin.settings.groq.update') }}" class="space-y-space-6">
            @csrf
            <div class="grid grid-cols-1 md:grid-cols-2 gap-space-6">
                <div>
                    <label for="groq_api_key" class="block text-xs font-medium mb-space-2">Groq API key (leave blank to keep existing)</label>
                    <input id="groq_api_key" name="groq_api_key" type="password" autocomplete="new-password"
                        placeholder="{{ $groqSettings['masked_key'] ? 'Enter new gsk_... key to rotate' : 'gsk_...' }}"
                        class="w-full rounded-lg border border-mc-ink bg-mc-white px-space-6 py-space-4 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-mc-link">
                </div>

                <div class="flex items-end pb-space-3">
                    <label class="inline-flex items-center gap-space-4 cursor-pointer text-sm font-medium">
                        <input type="hidden" name="groq_enabled" value="0">
                        <input type="checkbox" name="groq_enabled" value="1" @checked($groqSettings['enabled']) class="rounded-sm border-mc-ink focus-visible:ring-2 focus-visible:ring-mc-link">
                        <span>Enable live Groq AI Copilot across portals</span>
                    </label>
                </div>

                <div>
                    <label for="groq_model_primary" class="block text-xs font-medium mb-space-2">Primary Groq model</label>
                    <select id="groq_model_primary" name="groq_model_primary" class="w-full rounded-lg border border-mc-ink bg-mc-white px-space-6 py-space-4 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-mc-link">
                        @foreach (($groqSettings['available_models'] ?? ['qwen/qwen3.8-27b', 'openai/gpt-oss-120b', 'openai/gpt-oss-20b', 'llama-3.3-70b-versatile', 'llama-3.1-8b-instant']) as $model)
                            <option value="{{ $model }}" @selected($groqSettings['model_primary'] === $model)>{{ $model }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="groq_model_fallback" class="block text-xs font-medium mb-space-2">Fallback Groq model</label>
                    <select id="groq_model_fallback" name="groq_model_fallback" class="w-full rounded-lg border border-mc-ink bg-mc-white px-space-6 py-space-4 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-mc-link">
                        @foreach (($groqSettings['available_models'] ?? ['openai/gpt-oss-20b', 'qwen/qwen3.8-27b', 'openai/gpt-oss-120b', 'llama-3.1-8b-instant', 'llama-3.3-70b-versatile']) as $model)
                            <option value="{{ $model }}" @selected($groqSettings['model_fallback'] === $model)>{{ $model }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-space-4">
                <x-mc.button type="submit">Save AI Settings</x-mc.button>
                <x-mc.button type="button" id="groq-test-btn" variant="secondary" data-test-url="{{ route('admin.settings.groq.test') }}">
                    Test Connection
                </x-mc.button>
            </div>
        </form>

        @if ($groqSettings['masked_key'])
            <form method="POST" action="{{ route('admin.settings.groq.delete-key') }}" class="mt-space-5 pt-space-5 border-t border-mc-ink/20">
                @csrf
                @method('DELETE')
                <x-mc.button type="submit" variant="danger">Remove Key</x-mc.button>
            </form>
        @endif
    </x-mc.card>

    {{-- Row 1: Departments (natural height) & Staff accounts (340px scroll + search/filter/sort) --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-space-8 items-start">
        <x-mc.card>
            <h2 class="font-display text-lg font-semibold mb-space-5">Departments</h2>
            <form method="POST" action="{{ route('admin.departments.store') }}" class="flex gap-space-4 mb-space-6">
                @csrf
                <input name="name" type="text" required placeholder="New department name"
                    class="flex-1 rounded-lg border border-mc-ink bg-mc-white px-space-5 py-space-3 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-mc-link">
                <x-mc.button type="submit">Add</x-mc.button>
            </form>
            <div class="space-y-space-3 text-sm {{ $departments->count() > 6 ? 'max-h-[280px] overflow-y-auto pr-space-2' : '' }}">
                @forelse ($departments as $dept)
                    <div class="flex justify-between items-center rounded-md border border-mc-ink/30 bg-mc-bg px-space-5 py-space-3">
                        <span class="font-medium">{{ $dept->name }}</span>
                        <x-mc.badge tone="indigo">{{ $dept->doctors_count }} doctors</x-mc.badge>
                    </div>
                @empty
                    <p class="text-xs text-mc-ink/70">No departments configured yet.</p>
                @endforelse
            </div>
        </x-mc.card>

        <x-mc.card>
            <div class="flex flex-wrap items-center justify-between gap-space-3 mb-space-4">
                <h2 class="font-display text-lg font-semibold">User accounts</h2>
                <span data-admin-count="staff" class="text-xs font-medium text-mc-ink/70">Showing {{ $allUsers->count() }} of {{ $allUsers->count() }}</span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-space-3 mb-space-5">
                <input type="search" data-admin-filter="staff-search" aria-label="Search user accounts" placeholder="Search name, email, or patient code..."
                    class="sm:col-span-2 rounded-lg border border-mc-ink bg-mc-white px-space-5 py-space-3 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-mc-link">
                <select data-admin-filter="staff-role" aria-label="Filter users by role"
                    class="rounded-lg border border-mc-ink bg-mc-white px-space-4 py-space-3 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-mc-link">
                    <option value="">All roles</option>
                    <option value="admin">Admin</option>
                    <option value="doctor">Doctor</option>
                    <option value="receptionist">Receptionist</option>
                    <option value="patient">Patient</option>
                </select>
                <div class="grid grid-cols-2 gap-space-3">
                    <select data-admin-filter="staff-status" aria-label="Filter users by status"
                        class="rounded-lg border border-mc-ink bg-mc-white px-space-4 py-space-3 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-mc-link">
                        <option value="">All</option>
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                    </select>
                    <select data-admin-filter="staff-sort" aria-label="Sort user accounts"
                        class="rounded-lg border border-mc-ink bg-mc-white px-space-4 py-space-3 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-mc-link">
                        <option value="default">Default order</option>
                        <option value="name-asc">Name A–Z</option>
                        <option value="name-desc">Name Z–A</option>
                        <option value="role">Role</option>
                    </select>
                </div>
            </div>

            <div data-admin-list="staff" class="space-y-space-3 text-sm max-h-[340px] overflow-y-auto pr-space-2">
                @forelse ($allUsers as $account)
                    @php
                        $patientCode = $account->patient?->patient_code;
                        $isSelf = $account->id === auth()->id();
                    @endphp
                    <div data-admin-item="staff"
                        data-search="{{ strtolower($account->name.' '.$account->email.' '.($patientCode ?? '')) }}"
                        data-name="{{ strtolower($account->name) }}"
                        data-role="{{ strtolower($account->role) }}"
                        data-status="{{ $account->is_active ? 'active' : 'inactive' }}"
                        class="flex flex-wrap items-center justify-between gap-space-4 rounded-md border border-mc-ink/30 bg-mc-bg px-space-5 py-space-3">
                        <div class="min-w-0">
                            <p class="font-medium truncate">
                                {{ $account->name }}
                                @if ($isSelf)
                                    <span class="ml-space-2 rounded-full border border-mc-ink/40 bg-mc-surface-indigo px-space-3 py-space-1 text-xs font-medium">You</span>
                                @endif
                            </p>
                            <p class="text-xs text-mc-ink/70 truncate">
                                {{ $account->email }} &bull; {{ ucfirst($account->role) }}{{ $patientCode ? ' • '.$patientCode : '' }}
                            </p>
                        </div>
                        @if ($isSelf)
                            <span class="rounded-full border border-mc-ink/40 bg-mc-surface-indigo px-space-4 py-space-2 text-xs font-medium text-mc-ink/80">
                                Current session
                            </span>
                        @else
                            <div class="flex items-center gap-space-2 shrink-0">
                                <form method="POST" action="{{ route('admin.users.toggle-active', $account) }}">
                                    @csrf
                                    <button type="submit" class="rounded-full border border-mc-ink px-space-4 py-space-2 text-xs font-semibold focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-mc-link {{ $account->is_active ? 'bg-mc-surface-lavender' : 'bg-mc-surface-pink' }}">
                                        {{ $account->is_active ? 'Active (Deactivate)' : 'Inactive (Activate)' }}
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('admin.users.destroy', $account) }}"
                                    data-confirm-delete="Permanently delete user {{ $account->name }} ({{ $account->email }})?">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="rounded-full border border-mc-ink bg-mc-surface-pink px-space-4 py-space-2 text-xs font-semibold text-mc-ink hover:bg-mc-primary/30 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-mc-link">
                                        Delete
                                    </button>
                                </form>
                            </div>
                        @endif
                    </div>
                @empty
                    <p class="text-xs text-mc-ink/70">No user accounts found.</p>
                @endforelse
            </div>

            <div data-admin-empty="staff" class="hidden mt-space-4 rounded-lg border border-mc-ink/40 bg-mc-surface-indigo p-space-5 text-xs flex items-center justify-between gap-space-4">
                <span>No user accounts match your filter.</span>
                <button type="button" data-admin-reset="staff" class="rounded-full border border-mc-ink bg-mc-white px-space-5 py-space-2 font-semibold hover:bg-mc-bg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-mc-link">Reset</button>
            </div>
        </x-mc.card>
    </div>

    {{-- Row 2: Doctors & consultation fees (360px scroll + search/filter/sort) & Exchange rates (natural height) --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-space-8 items-start">
        <x-mc.card>
            <div class="flex flex-wrap items-center justify-between gap-space-3 mb-space-4">
                <h2 class="font-display text-lg font-semibold">Doctor consultation fees (BDT)</h2>
                <span data-admin-count="doctors" class="text-xs font-medium text-mc-ink/70">Showing {{ $doctors->count() }} of {{ $doctors->count() }}</span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-space-3 mb-space-5">
                <input type="search" data-admin-filter="doctor-search" aria-label="Search doctors" placeholder="Search doctor or registration no..."
                    class="sm:col-span-2 rounded-lg border border-mc-ink bg-mc-white px-space-5 py-space-3 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-mc-link">
                <select data-admin-filter="doctor-dept" aria-label="Filter doctors by department"
                    class="rounded-lg border border-mc-ink bg-mc-white px-space-4 py-space-3 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-mc-link">
                    <option value="">All departments</option>
                    @foreach ($departments as $dept)
                        <option value="{{ $dept->id }}">{{ $dept->name }}</option>
                    @endforeach
                </select>
                <div class="grid grid-cols-2 gap-space-3">
                    <select data-admin-filter="doctor-avail" aria-label="Filter doctors by availability"
                        class="rounded-lg border border-mc-ink bg-mc-white px-space-4 py-space-3 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-mc-link">
                        <option value="">All</option>
                        <option value="available">Available</option>
                        <option value="unavailable">Unavailable</option>
                    </select>
                    <select data-admin-filter="doctor-sort" aria-label="Sort doctors"
                        class="rounded-lg border border-mc-ink bg-mc-white px-space-4 py-space-3 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-mc-link">
                        <option value="default">Default order</option>
                        <option value="name-asc">Name A–Z</option>
                        <option value="fee-asc">Fee: Low to High</option>
                        <option value="fee-desc">Fee: High to Low</option>
                    </select>
                </div>
            </div>

            <div data-admin-list="doctors" class="space-y-space-4 text-sm max-h-[360px] overflow-y-auto pr-space-2">
                @forelse ($doctors as $doc)
                    <form method="POST" action="{{ route('admin.doctors.update', $doc) }}"
                        data-admin-item="doctors"
                        data-search="{{ strtolower(($doc->user?->name ?? '').' '.($doc->registration_no ?? '').' '.($doc->specialization ?? '')) }}"
                        data-name="{{ strtolower($doc->user?->name ?? '') }}"
                        data-dept="{{ $doc->department_id }}"
                        data-avail="{{ $doc->is_available ? 'available' : 'unavailable' }}"
                        data-fee="{{ $doc->consultation_fee_bdt }}"
                        class="flex flex-wrap items-center justify-between gap-space-4 rounded-md border border-mc-ink/30 bg-mc-bg p-space-4">
                        @csrf
                        @method('PUT')
                        <div>
                            <p class="font-medium">{{ $doc->user?->name }}</p>
                            <p class="text-xs text-mc-ink/70">{{ $doc->department?->name }} &bull; {{ $doc->qualification }} &bull; {{ $doc->specialization }}</p>
                            <p class="text-xs text-mc-ink/70">Reg: {{ $doc->registration_no }} &bull; {{ $doc->is_available ? 'Available' : 'Unavailable' }}</p>
                        </div>
                        <div class="flex items-center gap-space-3">
                            <input name="consultation_fee_bdt" type="number" step="0.01" value="{{ $doc->consultation_fee_bdt }}" aria-label="Consultation fee for {{ $doc->user?->name }}"
                                class="w-28 rounded-lg border border-mc-ink bg-mc-white px-space-4 py-space-2 text-xs focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-mc-link">
                            <button type="submit" class="rounded-full border border-mc-ink bg-mc-primary px-space-5 py-space-2 text-xs font-semibold text-mc-ink hover:bg-mc-surface-lavender focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-mc-link">Save</button>
                        </div>
                    </form>
                @empty
                    <p class="text-xs text-mc-ink/70">No doctor profiles found.</p>
                @endforelse
            </div>

            <div data-admin-empty="doctors" class="hidden mt-space-4 rounded-lg border border-mc-ink/40 bg-mc-surface-indigo p-space-5 text-xs flex items-center justify-between gap-space-4">
                <span>No doctors match your search criteria.</span>
                <button type="button" data-admin-reset="doctors" class="rounded-full border border-mc-ink bg-mc-white px-space-5 py-space-2 font-semibold hover:bg-mc-bg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-mc-link">Reset</button>
            </div>
        </x-mc.card>

        <x-mc.card>
            <h2 class="font-display text-lg font-semibold mb-space-5">Exchange rates (BDT canonical base)</h2>
            <div class="space-y-space-4 text-sm">
                @forelse ($currencies as $curr)
                    <form method="POST" action="{{ route('admin.currencies.update', $curr) }}" class="flex items-center justify-between gap-space-4 rounded-md border border-mc-ink/30 bg-mc-bg p-space-4">
                        @csrf
                        @method('PUT')
                        <span><strong>{{ $curr->code }}</strong> ({{ $curr->symbol }}) — {{ $curr->name }} ({{ $curr->is_active ? 'Active' : 'Inactive' }})</span>
                        @if ($curr->is_primary)
                            <x-mc.badge tone="lavender">Primary (1.000000)</x-mc.badge>
                        @else
                            <div class="flex items-center gap-space-3">
                                <input name="rate_from_bdt" type="number" step="0.000001" value="{{ $curr->rate_from_bdt }}" aria-label="Exchange rate for {{ $curr->code }}"
                                    class="w-32 rounded-lg border border-mc-ink bg-mc-white px-space-4 py-space-2 text-xs focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-mc-link">
                                <button type="submit" class="rounded-full border border-mc-ink bg-mc-primary px-space-5 py-space-2 text-xs font-semibold text-mc-ink hover:bg-mc-surface-lavender focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-mc-link">Update</button>
                            </div>
                        @endif
                    </form>
                @empty
                    <p class="text-xs text-mc-ink/70">No currencies configured.</p>
                @endforelse
            </div>
        </x-mc.card>
    </div>

    {{-- Wards & beds overview (natural height + pill filters) --}}
    <x-mc.card>
        <div class="flex flex-wrap items-center justify-between gap-space-4 mb-space-4">
            <h2 class="font-display text-lg font-semibold">Wards &amp; beds overview</h2>
            <span data-admin-count="wards" class="text-xs font-medium text-mc-ink/70">Showing {{ $wards->count() }} of {{ $wards->count() }}</span>
        </div>

        <div class="flex flex-wrap gap-space-3 mb-space-5" role="group" aria-label="Filter wards">
            @foreach ([
                'all' => 'All',
                'general' => 'General',
                'semi_private' => 'Semi-Private',
                'private_cabin' => 'Private Cabin',
                'icu' => 'ICU',
                'available' => 'Has Available Beds',
            ] as $pillKey => $pillLabel)
                <button type="button"
                    data-ward-pill="{{ $pillKey }}"
                    aria-pressed="{{ $pillKey === 'all' ? 'true' : 'false' }}"
                    class="rounded-full border border-mc-ink px-space-5 py-space-2 text-xs transition duration-fast focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-mc-link {{ $pillKey === 'all' ? 'bg-mc-surface-lavender font-semibold' : 'bg-mc-white hover:bg-mc-bg' }}">
                    {{ $pillLabel }}
                </button>
            @endforeach
        </div>

        <div data-admin-list="wards" class="grid grid-cols-1 md:grid-cols-2 gap-space-5">
            @forelse ($wards as $ward)
                @php $freeCount = $ward->beds->where('status', 'available')->count(); @endphp
                <div data-admin-item="wards"
                    data-ward-type="{{ strtolower($ward->ward_type) }}"
                    data-free-beds="{{ $freeCount }}"
                    class="rounded-lg border border-mc-ink/30 bg-mc-bg p-space-5 space-y-space-3">
                    <div class="flex items-center justify-between gap-space-3">
                        <div>
                            <p class="font-semibold text-sm">{{ $ward->name }} ({{ ucfirst(str_replace('_', ' ', $ward->ward_type)) }})</p>
                            <p class="text-xs text-mc-ink/70">{{ $ward->floor_label }} &bull; ৳{{ number_format((float) $ward->daily_rate_bdt, 2) }} BDT/day</p>
                        </div>
                        <x-mc.badge tone="indigo">{{ $freeCount }}/{{ $ward->beds->count() }} free</x-mc.badge>
                    </div>
                    <div class="flex flex-wrap gap-space-2">
                        @forelse ($ward->beds as $bed)
                            <span class="rounded-full border border-mc-ink/40 px-space-4 py-space-1 text-xs {{ $bed->status === 'occupied' ? 'bg-mc-surface-lavender font-semibold' : ($bed->status === 'maintenance' ? 'bg-mc-light' : 'bg-mc-white') }}">
                                {{ $bed->bed_number }} ({{ ucfirst($bed->status) }}{{ $bed->current_admission_id ? " • Adm #{$bed->current_admission_id}" : '' }})
                            </span>
                        @empty
                            <span class="text-xs text-mc-ink/60">No beds configured.</span>
                        @endforelse
                    </div>
                </div>
            @empty
                <p class="text-xs text-mc-ink/70">No wards configured yet.</p>
            @endforelse
        </div>

        <div data-admin-empty="wards" class="hidden mt-space-4 rounded-lg border border-mc-ink/40 bg-mc-surface-indigo p-space-5 text-xs flex items-center justify-between gap-space-4">
            <span>No wards match the selected filter.</span>
            <button type="button" data-admin-reset="wards" class="rounded-full border border-mc-ink bg-mc-white px-space-5 py-space-2 font-semibold hover:bg-mc-bg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-mc-link">Reset</button>
        </div>
    </x-mc.card>

    {{-- Recent AI Copilot telemetry (280px scroll + sticky header) --}}
    <x-mc.card>
        <div class="flex flex-wrap items-center justify-between gap-space-4 mb-space-4">
            <h2 class="font-display text-lg font-semibold">Recent AI Copilot telemetry (recent 20)</h2>
            <span data-admin-count="ai" class="text-xs font-medium text-mc-ink/70">Showing {{ $aiInteractions->count() }} of {{ $aiInteractions->count() }}</span>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-space-3 mb-space-5">
            <select data-admin-filter="ai-role" aria-label="Filter telemetry by role"
                class="rounded-lg border border-mc-ink bg-mc-white px-space-4 py-space-3 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-mc-link">
                <option value="">All roles</option>
                <option value="admin">Admin</option>
                <option value="doctor">Doctor</option>
                <option value="receptionist">Receptionist</option>
                <option value="patient">Patient</option>
                <option value="public">Public</option>
            </select>
            <select data-admin-filter="ai-status" aria-label="Filter telemetry by outcome"
                class="rounded-lg border border-mc-ink bg-mc-white px-space-4 py-space-3 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-mc-link">
                <option value="">All outcomes</option>
                <option value="live">Live</option>
                <option value="fallback">Fallback</option>
            </select>
            <select data-admin-filter="ai-sort" aria-label="Sort AI telemetry"
                class="rounded-lg border border-mc-ink bg-mc-white px-space-4 py-space-3 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-mc-link">
                <option value="newest">Newest</option>
                <option value="latency-desc">Latency: High to Low</option>
                <option value="latency-asc">Latency: Low to High</option>
            </select>
        </div>

        @if ($aiInteractions->isEmpty())
            <p class="text-xs text-mc-ink/70">No AI Copilot interactions logged yet.</p>
        @else
            <div class="max-h-[280px] overflow-y-auto overflow-x-auto rounded-md border border-mc-ink/30">
                <table class="w-full text-left border-collapse text-xs">
                    <thead class="sticky top-0 z-10 bg-mc-surface-indigo">
                        <tr class="border-b border-mc-ink">
                            <th class="p-space-3">User</th>
                            <th class="p-space-3">Role / Feature</th>
                            <th class="p-space-3">Model</th>
                            <th class="p-space-3">Latency</th>
                            <th class="p-space-3">Outcome</th>
                        </tr>
                    </thead>
                    <tbody data-admin-list="ai" class="divide-y divide-mc-ink/20 bg-mc-white">
                        @foreach ($aiInteractions as $aiLog)
                            <tr data-admin-item="ai"
                                data-role="{{ strtolower($aiLog->role_context) }}"
                                data-status="{{ $aiLog->was_fallback ? 'fallback' : 'live' }}"
                                data-latency="{{ (int) $aiLog->latency_ms }}">
                                <td class="p-space-3">{{ $aiLog->user?->name ?? 'Public Visitor' }}</td>
                                <td class="p-space-3">{{ $aiLog->role_context }} / {{ $aiLog->feature_type }}</td>
                                <td class="p-space-3">{{ $aiLog->model_used }}</td>
                                <td class="p-space-3 tabular-nums">{{ $aiLog->latency_ms }} ms</td>
                                <td class="p-space-3">
                                    {{ $aiLog->was_fallback ? 'Fallback' : 'Live' }}
                                    @if ($aiLog->accepted_by_user)
                                        &bull; Accepted
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div data-admin-empty="ai" class="hidden mt-space-4 rounded-lg border border-mc-ink/40 bg-mc-surface-indigo p-space-5 text-xs flex items-center justify-between gap-space-4">
                <span>No AI telemetry records match your filter.</span>
                <button type="button" data-admin-reset="ai" class="rounded-full border border-mc-ink bg-mc-white px-space-5 py-space-2 font-semibold hover:bg-mc-bg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-mc-link">Reset</button>
            </div>
        @endif
    </x-mc.card>

    {{-- Immutable audit logs (380px scroll + sticky header + search/filter/sort) --}}
    <x-mc.card>
        <div class="flex flex-wrap items-center justify-between gap-space-4 mb-space-4">
            <h2 class="font-display text-lg font-semibold">Immutable audit logs (recent 30)</h2>
            <span data-admin-count="audit" class="text-xs font-medium text-mc-ink/70">Showing {{ $auditLogs->count() }} of {{ $auditLogs->count() }}</span>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-4 gap-space-3 mb-space-5">
            <input type="search" data-admin-filter="audit-search" aria-label="Search audit logs" placeholder="Search actor, subject, or changes..."
                class="sm:col-span-2 rounded-lg border border-mc-ink bg-mc-white px-space-5 py-space-3 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-mc-link">
            <select data-admin-filter="audit-action" aria-label="Filter audit logs by action"
                class="rounded-lg border border-mc-ink bg-mc-white px-space-4 py-space-3 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-mc-link">
                <option value="">All actions</option>
                <option value="created">Created</option>
                <option value="updated">Updated</option>
                <option value="deleted">Deleted</option>
            </select>
            <select data-admin-filter="audit-sort" aria-label="Sort audit logs"
                class="rounded-lg border border-mc-ink bg-mc-white px-space-4 py-space-3 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-mc-link">
                <option value="newest">Newest first</option>
                <option value="oldest">Oldest first</option>
            </select>
        </div>

        @if ($auditLogs->isEmpty())
            <p class="text-xs text-mc-ink/70">No audit entries recorded yet.</p>
        @else
            <div class="max-h-[380px] overflow-y-auto overflow-x-auto rounded-md border border-mc-ink/30">
                <table class="w-full text-left border-collapse text-xs">
                    <thead class="sticky top-0 z-10 bg-mc-surface-indigo">
                        <tr class="border-b border-mc-ink">
                            <th class="p-space-3">Time &amp; IP</th>
                            <th class="p-space-3">Actor</th>
                            <th class="p-space-3">Action</th>
                            <th class="p-space-3">Subject</th>
                            <th class="p-space-3">Changes</th>
                        </tr>
                    </thead>
                    <tbody data-admin-list="audit" class="divide-y divide-mc-ink/20 bg-mc-white">
                        @foreach ($auditLogs as $log)
                            @php
                                $changes = $log->formattedChanges();
                                $changeSearchText = collect($changes)->map(fn (array $c) => $c['label'].' '.$c['text'])->implode(' ');
                            @endphp
                            <tr data-admin-item="audit"
                                data-action="{{ strtolower($log->action) }}"
                                data-search="{{ strtolower(($log->actor?->name ?? 'System').' '.($log->actor_role ?? 'guest').' '.class_basename($log->auditable_type).' #'.$log->auditable_id.' '.$changeSearchText) }}">
                                <td class="p-space-3 whitespace-nowrap">{{ $log->created_at?->format('Y-m-d H:i:s') }}<span class="block text-mc-ink/60">{{ $log->ip_address ?? '-' }}</span></td>
                                <td class="p-space-3">{{ $log->actor?->name ?? 'System' }} ({{ ucfirst($log->actor_role ?? 'guest') }})</td>
                                <td class="p-space-3 font-semibold">{{ ucfirst($log->action) }}</td>
                                <td class="p-space-3 whitespace-nowrap">{{ class_basename($log->auditable_type) }} #{{ $log->auditable_id }}</td>
                                <td class="p-space-3 text-xs max-w-md">
                                    @if ($changes === [])
                                        <span class="text-mc-ink/60">Recorded</span>
                                    @else
                                        <ul class="space-y-space-1">
                                            @foreach ($changes as $change)
                                                <li><span class="font-semibold">{{ $change['label'] }}:</span> {{ $change['text'] }}</li>
                                            @endforeach
                                        </ul>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div data-admin-empty="audit" class="hidden mt-space-4 rounded-lg border border-mc-ink/40 bg-mc-surface-indigo p-space-5 text-xs flex items-center justify-between gap-space-4">
                <span>No audit logs match your filter.</span>
                <button type="button" data-admin-reset="audit" class="rounded-full border border-mc-ink bg-mc-white px-space-5 py-space-2 font-semibold hover:bg-mc-bg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-mc-link">Reset</button>
            </div>
        @endif
    </x-mc.card>
</div>
@endsection
