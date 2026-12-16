@props([
    'variant' => 'primary',
    'type' => 'button',
    'href' => null,
])

@php
    $base = 'inline-flex items-center justify-center gap-space-4 rounded-full border border-mc-ink px-space-9 py-space-6 text-sm font-semibold text-mc-ink transition duration-fast ease-standard focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-mc-link focus-visible:ring-offset-2 active:translate-x-[1px] active:translate-y-[1px] disabled:bg-mc-light disabled:opacity-60 disabled:cursor-not-allowed';

    $styles = match ($variant) {
        'secondary' => 'bg-mc-white shadow-sm hover:bg-mc-surface-indigo',
        'lavender' => 'bg-mc-surface-lavender shadow-sm hover:bg-mc-surface-indigo',
        'danger' => 'bg-mc-surface-pink shadow-sm hover:bg-mc-surface-pink/80',
        'ghost' => 'bg-transparent border-transparent hover:bg-mc-surface-indigo',
        default => 'bg-mc-primary shadow-sm hover:bg-mc-surface-lavender',
    };
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => "$base $styles"]) }}>
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => "$base $styles"]) }}>
        {{ $slot }}
    </button>
@endif
