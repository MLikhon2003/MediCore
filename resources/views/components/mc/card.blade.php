@props([
    'tone' => 'white',
    'shadow' => 'sm',
])

@php
    $bg = match ($tone) {
        'indigo' => 'bg-mc-surface-indigo',
        'lavender' => 'bg-mc-surface-lavender',
        'pink' => 'bg-mc-surface-pink',
        'bg' => 'bg-mc-bg',
        default => 'bg-mc-white',
    };

    $shadowClass = match ($shadow) {
        'md' => 'shadow-md',
        'lg' => 'shadow-lg',
        'none' => '',
        default => 'shadow-sm',
    };
@endphp

<div {{ $attributes->merge(['class' => "rounded-7 border border-mc-ink $bg $shadowClass p-space-10"]) }}>
    {{ $slot }}
</div>
