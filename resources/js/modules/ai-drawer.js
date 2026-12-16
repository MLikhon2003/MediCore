export function initAiDrawer() {
    const root = document.querySelector('[data-ai-copilot]');
    if (!root) return;

    const trigger = document.getElementById('ai-drawer-trigger');
    const drawer = document.getElementById('ai-copilot-drawer');
    const closeBtn = document.getElementById('ai-drawer-close');
    const form = document.getElementById('ai-copilot-form');
    const input = document.getElementById('ai-prompt-input');
    const thread = document.getElementById('ai-thread');
    const sendBtn = document.getElementById('ai-send-btn');

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const contextType = root.dataset.contextType || 'department';
    const entityId = root.dataset.entityId ? Number(root.dataset.entityId) : null;

    const openDrawer = () => {
        drawer?.classList.remove('hidden');
        input?.focus();
    };

    const closeDrawer = () => {
        drawer?.classList.add('hidden');
        trigger?.focus();
    };

    trigger?.addEventListener('click', openDrawer);
    closeBtn?.addEventListener('click', closeDrawer);
    document.querySelectorAll('[data-open-ai-copilot]').forEach((btn) => {
        btn.addEventListener('click', openDrawer);
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && drawer && !drawer.classList.contains('hidden')) {
            closeDrawer();
        }
    });

    const appendBubble = (text, isUser, extra = {}) => {
        if (!thread) return;
        const box = document.createElement('div');
        box.className = isUser
            ? 'rounded-lg border border-mc-ink bg-mc-surface-lavender p-space-6 ml-space-8'
            : 'rounded-lg border border-mc-ink bg-mc-white p-space-6 mr-space-4 space-y-space-3';

        const p = document.createElement('p');
        p.className = 'whitespace-pre-line';
        p.textContent = text;
        box.appendChild(p);

        if (!isUser && extra.fallback) {
            const note = document.createElement('p');
            note.className = 'text-xs font-semibold rounded-sm border border-mc-ink bg-mc-surface-pink px-space-4 py-space-1';
            note.textContent = `Fallback mode (${extra.model || 'offline template'})`;
            box.appendChild(note);
        }

        if (!isUser && extra.structured_draft) {
            const insertBtn = document.createElement('button');
            insertBtn.type = 'button';
            insertBtn.className = 'rounded-full border border-mc-ink bg-mc-primary px-space-6 py-space-2 text-xs font-semibold text-mc-ink hover:bg-mc-surface-lavender';
            insertBtn.textContent = 'Insert Draft into Form';
            insertBtn.addEventListener('click', async () => {
                const draft = extra.structured_draft;
                const setIfEmptyOrDraft = (id, val) => {
                    const el = document.getElementById(id);
                    if (el && val) el.value = val;
                };
                setIfEmptyOrDraft('chief_complaint', draft.chief_complaint);
                setIfEmptyOrDraft('history_of_illness', draft.history_of_illness);
                setIfEmptyOrDraft('examination_findings', draft.examination_findings);
                setIfEmptyOrDraft('clinical_advice', draft.clinical_advice);

                const flag = document.getElementById('ai_draft_used');
                if (flag) flag.value = '1';

                if (extra.interaction_id) {
                    fetch(`/ai/copilot/${extra.interaction_id}/accept`, {
                        method: 'POST',
                        headers: { 'X-CSRF-TOKEN': csrfToken, Accept: 'application/json' },
                    }).catch(() => {});
                }
                insertBtn.textContent = 'Draft inserted (review before saving)';
            });
            box.appendChild(insertBtn);
        }

        thread.appendChild(box);
        thread.scrollTop = thread.scrollHeight;
    };

    const submitPrompt = async (message) => {
        if (!message.trim()) return;
        appendBubble(message, true);
        if (input) input.value = '';
        if (sendBtn) sendBtn.disabled = true;

        try {
            const res = await fetch('/ai/copilot/chat', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    Accept: 'application/json',
                },
                body: JSON.stringify({
                    context_type: contextType,
                    entity_id: entityId,
                    message,
                }),
            });

            const data = await res.json();
            if (!res.ok) {
                appendBubble(data.message || 'Rate limit reached. Please wait a moment or continue manually.', false, { fallback: true });
            } else {
                appendBubble(data.reply, false, data);
            }
        } catch {
            appendBubble('Network error contacting AI Copilot. Clinical and billing forms remain active.', false, { fallback: true });
        } finally {
            if (sendBtn) sendBtn.disabled = false;
        }
    };

    form?.addEventListener('submit', (event) => {
        event.preventDefault();
        submitPrompt(input?.value || '');
    });

    root.querySelectorAll('[data-ai-quick-prompt]').forEach((btn) => {
        btn.addEventListener('click', () => {
            submitPrompt(btn.dataset.aiQuickPrompt || '');
        });
    });

    const groqTestBtn = document.getElementById('groq-test-btn');
    const groqStatusEl = document.getElementById('groq-test-status');
    const groqKeyInput = document.getElementById('groq_api_key');

    groqTestBtn?.addEventListener('click', async () => {
        if (!groqStatusEl) return;
        groqTestBtn.disabled = true;
        groqStatusEl.classList.remove('hidden', 'bg-mc-surface-pink', 'bg-mc-surface-lavender');
        groqStatusEl.classList.add('bg-mc-surface-indigo');
        groqStatusEl.textContent = 'Testing Groq API connection...';

        try {
            const payload = {};
            if (groqKeyInput && groqKeyInput.value.trim() !== '') {
                payload.groq_api_key = groqKeyInput.value.trim();
            }

            const res = await fetch(groqTestBtn.dataset.testUrl || '/admin/settings/groq/test', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    Accept: 'application/json',
                },
                body: JSON.stringify(payload),
            });

            const data = await res.json();
            groqStatusEl.classList.remove('bg-mc-surface-indigo');
            groqStatusEl.classList.add(data.ok ? 'bg-mc-surface-lavender' : 'bg-mc-surface-pink');
            groqStatusEl.textContent = data.message || (res.ok ? 'Check complete.' : 'Validation failed.');
        } catch {
            groqStatusEl.classList.remove('bg-mc-surface-indigo');
            groqStatusEl.classList.add('bg-mc-surface-pink');
            groqStatusEl.textContent = 'Network error running Groq connection test.';
        } finally {
            groqTestBtn.disabled = false;
        }
    });
}
