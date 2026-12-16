@props([
    'tone' => 'indigo',
])

@php
    $toneClass = match ($tone) {
        'lavender' => 'bg-mc-surface-lavender text-mc-ink border-mc-ink',
        'pink', 'critical' => 'bg-mc-surface-pink text-mc-ink border-mc-ink',
        'primary' => 'bg-mc-primary text-mc-ink border-mc-ink',
        'light' => 'bg-mc-light text-mc-ink border-mc-ink/40',
        'white' => 'bg-mc-white text-mc-ink border-mc-ink',
        default => 'bg-mc-surface-indigo text-mc-ink border-mc-ink',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center gap-space-2 rounded-full border px-space-6 py-space-2 text-xs font-medium $toneClass"]) }}>
    {{ $slot }}
</span>
