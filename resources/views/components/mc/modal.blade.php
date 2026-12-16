@props([
    'id',
    'title',
])

<div id="{{ $id }}" role="dialog" aria-modal="true" aria-labelledby="{{ $id }}-title"
    class="hidden fixed inset-0 z-50 flex items-center justify-center bg-mc-ink/40 p-space-8">
    <div class="w-full max-w-lg rounded-7 border border-mc-ink bg-mc-white shadow-lg p-space-11 max-h-[90vh] overflow-y-auto">
        <div class="flex items-start justify-between gap-space-6 mb-space-8">
            <h2 id="{{ $id }}-title" class="font-display text-lg font-semibold text-mc-ink">{{ $title }}</h2>
            <button type="button" data-mc-modal-close="{{ $id }}" aria-label="Close modal"
                class="rounded-md border border-mc-ink bg-mc-light px-space-5 py-space-2 text-xs font-semibold text-mc-ink hover:bg-mc-surface-pink">
                Close
            </button>
        </div>
        {{ $slot }}
    </div>
</div>
