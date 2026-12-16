@extends('layouts.portal')

@section('title', 'Admin Governance Console — MediCore Hospital')

@section('portal_content')
<header>
    <h1 class="font-display text-section-heading font-semibold">Admin governance console</h1>
    <p class="mt-space-2 text-sm text-mc-ink/75">Manage departments, staff activation, doctor fees, exchange rates, Groq AI telemetry, and audit logs.</p>
</header>

<section class="grid grid-cols-2 lg:grid-cols-4 gap-space-6">
    <x-mc.card><p class="text-xs text-mc-ink/70">AI interactions</p><p class="mt-space-2 font-display text-2xl font-semibold">{{ $aiStats['total'] }}</p></x-mc.card>
    <x-mc.card tone="indigo"><p class="text-xs text-mc-ink/70">AI accepted drafts</p><p class="mt-space-2 font-display text-2xl font-semibold">{{ $aiStats['accepted'] }}</p></x-mc.card>
    <x-mc.card tone="pink"><p class="text-xs text-mc-ink/70">AI fallbacks</p><p class="mt-space-2 font-display text-2xl font-semibold">{{ $aiStats['fallbacks'] }}</p></x-mc.card>
    <x-mc.card tone="lavender"><p class="text-xs text-mc-ink/70">Median/avg AI latency</p><p class="mt-space-2 font-display text-2xl font-semibold">{{ $aiStats['avg_latency_ms'] }} ms</p></x-mc.card>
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
                    class="w-full rounded-md border border-mc-ink bg-mc-white px-space-6 py-space-4 text-sm">
            </div>

            <div class="flex items-end pb-space-3">
                <label class="inline-flex items-center gap-space-4 cursor-pointer text-sm font-medium">
                    <input type="hidden" name="groq_enabled" value="0">
                    <input type="checkbox" name="groq_enabled" value="1" @checked($groqSettings['enabled']) class="rounded-sm border-mc-ink">
                    <span>Enable live Groq AI Copilot across portals</span>
                </label>
            </div>

            <div>
                <label for="groq_model_primary" class="block text-xs font-medium mb-space-2">Primary Groq model</label>
                <select id="groq_model_primary" name="groq_model_primary" class="w-full rounded-md border border-mc-ink bg-mc-white px-space-6 py-space-4 text-sm">
                    @foreach (['llama-3.3-70b-versatile', 'llama-3.1-8b-instant', 'mixtral-8x7b-32768', 'gemma2-9b-it'] as $model)
                        <option value="{{ $model }}" @selected($groqSettings['model_primary'] === $model)>{{ $model }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="groq_model_fallback" class="block text-xs font-medium mb-space-2">Fallback Groq model</label>
                <select id="groq_model_fallback" name="groq_model_fallback" class="w-full rounded-md border border-mc-ink bg-mc-white px-space-6 py-space-4 text-sm">
                    @foreach (['llama-3.1-8b-instant', 'llama-3.3-70b-versatile', 'mixtral-8x7b-32768', 'gemma2-9b-it'] as $model)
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

<div class="grid grid-cols-1 lg:grid-cols-2 gap-space-8">
    <x-mc.card>
        <h2 class="font-display text-lg font-semibold mb-space-5">Departments</h2>
        <form method="POST" action="{{ route('admin.departments.store') }}" class="flex gap-space-4 mb-space-6">
            @csrf
            <input name="name" type="text" required placeholder="New department name" class="flex-1 rounded-md border border-mc-ink px-space-5 py-space-3 text-sm">
            <x-mc.button type="submit">Add</x-mc.button>
        </form>
        <div class="space-y-space-3 text-sm">
            @foreach ($departments as $dept)
                <div class="flex justify-between items-center rounded-md border border-mc-ink/30 bg-mc-bg px-space-5 py-space-3">
                    <span class="font-medium">{{ $dept->name }}</span>
                    <x-mc.badge tone="indigo">{{ $dept->doctors_count }} doctors</x-mc.badge>
                </div>
            @endforeach
        </div>
    </x-mc.card>

    <x-mc.card>
        <h2 class="font-display text-lg font-semibold mb-space-5">Staff accounts</h2>
        <div class="space-y-space-3 text-sm">
            @foreach ($staffUsers as $staff)
                <div class="flex items-center justify-between gap-space-4 rounded-md border border-mc-ink/30 bg-mc-bg px-space-5 py-space-3">
                    <div>
                        <p class="font-medium">{{ $staff->name }}</p>
                        <p class="text-xs text-mc-ink/70">{{ $staff->email }} &bull; {{ ucfirst($staff->role) }}</p>
                    </div>
                    <form method="POST" action="{{ route('admin.users.toggle-active', $staff) }}">
                        @csrf
                        <button type="submit" class="rounded-full border border-mc-ink px-space-5 py-space-2 text-xs font-semibold {{ $staff->is_active ? 'bg-mc-surface-lavender' : 'bg-mc-surface-pink' }}">
                            {{ $staff->is_active ? 'Active (Deactivate)' : 'Inactive (Activate)' }}
                        </button>
                    </form>
                </div>
            @endforeach
        </div>
    </x-mc.card>

    <x-mc.card>
        <h2 class="font-display text-lg font-semibold mb-space-5">Doctor consultation fees (BDT)</h2>
        <div class="space-y-space-4 text-sm">
            @foreach ($doctors as $doc)
                <form method="POST" action="{{ route('admin.doctors.update', $doc) }}" class="flex flex-wrap items-center justify-between gap-space-4 rounded-md border border-mc-ink/30 bg-mc-bg p-space-4">
                    @csrf
                    @method('PUT')
                    <div>
                        <p class="font-medium">{{ $doc->user?->name }}</p>
                        <p class="text-xs text-mc-ink/70">{{ $doc->department?->name }}</p>
                    </div>
                    <div class="flex items-center gap-space-3">
                        <input name="consultation_fee_bdt" type="number" step="0.01" value="{{ $doc->consultation_fee_bdt }}" class="w-28 rounded-md border border-mc-ink bg-mc-white px-space-4 py-space-2 text-xs">
                        <button type="submit" class="rounded-full border border-mc-ink bg-mc-primary px-space-5 py-space-2 text-xs font-semibold">Save</button>
                    </div>
                </form>
            @endforeach
        </div>
    </x-mc.card>

    <x-mc.card>
        <h2 class="font-display text-lg font-semibold mb-space-5">Exchange rates (BDT canonical base)</h2>
        <div class="space-y-space-4 text-sm">
            @foreach ($currencies as $curr)
                <form method="POST" action="{{ route('admin.currencies.update', $curr) }}" class="flex items-center justify-between gap-space-4 rounded-md border border-mc-ink/30 bg-mc-bg p-space-4">
                    @csrf
                    @method('PUT')
                    <span><strong>{{ $curr->code }}</strong> ({{ $curr->symbol }}) — {{ $curr->name }}</span>
                    @if ($curr->is_primary)
                        <x-mc.badge tone="lavender">Primary (1.000000)</x-mc.badge>
                    @else
                        <div class="flex items-center gap-space-3">
                            <input name="rate_from_bdt" type="number" step="0.000001" value="{{ $curr->rate_from_bdt }}" class="w-32 rounded-md border border-mc-ink bg-mc-white px-space-4 py-space-2 text-xs">
                            <button type="submit" class="rounded-full border border-mc-ink bg-mc-primary px-space-5 py-space-2 text-xs font-semibold">Update</button>
                        </div>
                    @endif
                </form>
            @endforeach
        </div>
    </x-mc.card>
</div>

<x-mc.card class="overflow-x-auto">
    <h2 class="font-display text-lg font-semibold mb-space-5">Immutable audit logs (recent 30)</h2>
    <table class="w-full text-left border-collapse text-xs">
        <thead>
            <tr class="border-b border-mc-ink bg-mc-surface-indigo">
                <th class="p-space-3">Time</th>
                <th class="p-space-3">Actor</th>
                <th class="p-space-3">Action</th>
                <th class="p-space-3">Subject</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-mc-ink/20">
            @foreach ($auditLogs as $log)
                <tr>
                    <td class="p-space-3">{{ $log->created_at?->format('Y-m-d H:i:s') }}</td>
                    <td class="p-space-3">{{ $log->actor?->name ?? 'System' }} ({{ $log->actor_role ?? 'guest' }})</td>
                    <td class="p-space-3 font-semibold">{{ $log->action }}</td>
                    <td class="p-space-3">{{ class_basename($log->auditable_type) }} #{{ $log->auditable_id }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</x-mc.card>
@endsection
