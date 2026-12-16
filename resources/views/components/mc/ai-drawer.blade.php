@php
    $user = auth()->user();
    $contextType = match (true) {
        request()->routeIs('doctor.consultations.*', 'doctor.queue') => 'soap',
        request()->routeIs('receptionist.invoices.*') => 'billing',
        request()->routeIs('receptionist.*') => 'triage',
        request()->routeIs('patient.*') => 'patient_explain',
        request()->routeIs('admin.*') => 'admin',
        default => 'department',
    };

    $contextLabel = match ($contextType) {
        'soap' => 'Clinical SOAP Copilot',
        'billing' => 'Billing Audit Assistant',
        'triage' => 'Reception Triage Copilot',
        'patient_explain' => 'Patient Visit Explainer',
        'admin' => 'Hospital Governance Copilot',
        default => 'Department Guide',
    };

    $quickPrompts = match ($contextType) {
        'soap' => ['Draft structured SOAP notes from intake vitals', 'Summarize key red flags and follow-up plan'],
        'billing' => ['Verify invoice subtotal, discount cap & currency math', 'Explain IPD noon-cutoff bed segment charges'],
        'triage' => ['Evaluate triage priority from vital thresholds', 'Recommend urgent vs normal queue handling'],
        'patient_explain' => ['Explain my latest consultation notes in plain English', 'How do I claim or cancel an appointment?'],
        'admin' => ['Summarize hospital operations, bed occupancy & telemetry', 'Check AI Copilot fallback rate & governance posture'],
        default => ['Which department should I book for chest tightness?', 'Which specialist handles child fever or skin rashes?'],
    };

    $entityId = '';
    if (isset($appointment) && is_object($appointment)) {
        $entityId = (string) $appointment->id;
    } elseif (isset($activeAppointment) && is_object($activeAppointment)) {
        $entityId = (string) $activeAppointment->id;
    } elseif (isset($invoice) && is_object($invoice)) {
        $entityId = (string) $invoice->id;
    }
@endphp

<div class="no-print" data-ai-copilot data-context-type="{{ $contextType }}" data-entity-id="{{ $entityId }}">
    <button type="button" id="ai-drawer-trigger"
        class="fixed bottom-space-10 right-space-10 z-40 rounded-full border border-mc-ink bg-mc-primary px-space-8 py-space-5 text-sm font-semibold text-mc-ink shadow-sm transition duration-fast hover:bg-mc-surface-lavender focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-mc-link">
        AI Copilot
    </button>

    <aside id="ai-copilot-drawer" role="dialog" aria-modal="true" aria-labelledby="ai-drawer-title"
        class="hidden fixed inset-y-0 right-0 z-50 w-full md:w-[440px] bg-mc-white border-l border-mc-ink shadow-lg flex flex-col">
        <div class="p-space-8 border-b border-mc-ink bg-mc-surface-indigo flex items-center justify-between gap-space-4">
            <div>
                <h2 id="ai-drawer-title" class="font-display text-lg font-semibold text-mc-ink">MediCore AI Copilot</h2>
                <p class="text-xs font-medium text-mc-ink/80">{{ $contextLabel }} &bull; PHI scrubbed</p>
            </div>
            <button type="button" id="ai-drawer-close"
                class="rounded-md border border-mc-ink bg-mc-white px-space-5 py-space-2 text-xs font-semibold hover:bg-mc-surface-pink">
                Close
            </button>
        </div>

        <div class="p-space-7 border-b border-mc-ink/20 bg-mc-bg flex flex-wrap gap-space-3">
            @foreach ($quickPrompts as $prompt)
                <button type="button" data-ai-quick-prompt="{{ $prompt }}"
                    class="rounded-full border border-mc-ink bg-mc-surface-lavender px-space-6 py-space-2 text-xs font-medium text-mc-ink hover:bg-mc-primary">
                    {{ $prompt }}
                </button>
            @endforeach
        </div>

        <div id="ai-thread" aria-live="polite" class="flex-1 overflow-y-auto p-space-8 space-y-space-5 text-sm leading-relaxed">
            <div class="rounded-lg border border-mc-ink bg-mc-surface-indigo p-space-6 leading-relaxed">
                Ask a question or pick a quick prompt above. All PII/PHI fields are stripped before leaving MediCore.
            </div>
        </div>

        <div class="p-space-7 border-t border-mc-ink bg-mc-white space-y-space-4">
            <form id="ai-copilot-form" class="flex gap-space-4">
                <input id="ai-prompt-input" type="text" required placeholder="Ask MediCore AI assistant..."
                    class="flex-1 rounded-md border border-mc-ink bg-mc-white px-space-6 py-space-4 text-sm">
                <button type="submit" id="ai-send-btn"
                    class="rounded-full border border-mc-ink bg-mc-primary px-space-7 py-space-4 text-sm font-semibold text-mc-ink shadow-sm hover:bg-mc-surface-lavender">
                    Send
                </button>
            </form>
            <p class="text-xs text-mc-ink/70">
                Informational clinical &amp; operational draft only; not an automated medical diagnosis. Clinician review required.
            </p>
        </div>
    </aside>
</div>
