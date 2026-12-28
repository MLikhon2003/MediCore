export function initAdminDashboard() {
    const consoleRoot = document.querySelector('[data-admin-console]');
    if (!consoleRoot) return;

    consoleRoot.addEventListener('submit', (event) => {
        const form = event.target.closest('form[data-confirm-delete]');
        if (!form) return;

        const message = form.getAttribute('data-confirm-delete') || 'Are you sure you want to delete this user?';
        if (!window.confirm(message)) {
            event.preventDefault();
        }
    });

    const bindSection = ({
        listSelector,
        itemSelector,
        countSelector,
        emptySelector,
        resetSelector,
        controls,
        onReset,
        matches,
        compare,
    }) => {
        const listEl = consoleRoot.querySelector(listSelector);
        if (!listEl) return;

        const items = Array.from(listEl.querySelectorAll(itemSelector));
        items.forEach((el, idx) => {
            if (!el.dataset.originalIndex) {
                el.dataset.originalIndex = String(idx);
            }
        });

        const countEl = consoleRoot.querySelector(countSelector);
        const emptyEl = consoleRoot.querySelector(emptySelector);
        const resetBtn = consoleRoot.querySelector(resetSelector);

        const update = () => {
            const visible = [];
            items.forEach((el) => {
                const isMatch = matches(el);
                el.classList.toggle('hidden', !isMatch);
                if (isMatch) {
                    visible.push(el);
                }
            });

            if (compare) {
                const sortedAll = [...items].sort((a, b) => compare(a, b));
                sortedAll.forEach((el) => listEl.appendChild(el));
            }

            if (countEl) {
                countEl.textContent = `Showing ${visible.length} of ${items.length}`;
            }

            if (emptyEl) {
                emptyEl.classList.toggle('hidden', items.length === 0 || visible.length > 0);
            }
        };

        controls.forEach((ctrl) => {
            if (!ctrl) return;
            const evt = ctrl.tagName === 'SELECT' ? 'change' : 'input';
            ctrl.addEventListener(evt, update);
        });

        resetBtn?.addEventListener('click', () => {
            onReset?.();
            update();
        });

        return update;
    };

    // 1. Staff Accounts: search, role, status, sort
    const staffSearch = consoleRoot.querySelector('[data-admin-filter="staff-search"]');
    const staffRole = consoleRoot.querySelector('[data-admin-filter="staff-role"]');
    const staffStatus = consoleRoot.querySelector('[data-admin-filter="staff-status"]');
    const staffSort = consoleRoot.querySelector('[data-admin-filter="staff-sort"]');

    bindSection({
        listSelector: '[data-admin-list="staff"]',
        itemSelector: '[data-admin-item="staff"]',
        countSelector: '[data-admin-count="staff"]',
        emptySelector: '[data-admin-empty="staff"]',
        resetSelector: '[data-admin-reset="staff"]',
        controls: [staffSearch, staffRole, staffStatus, staffSort],
        onReset: () => {
            if (staffSearch) staffSearch.value = '';
            if (staffRole) staffRole.value = '';
            if (staffStatus) staffStatus.value = '';
            if (staffSort) staffSort.value = 'default';
        },
        matches: (el) => {
            const q = (staffSearch?.value || '').trim().toLowerCase();
            const role = staffRole?.value || '';
            const status = staffStatus?.value || '';
            if (q && !(el.dataset.search || '').includes(q)) return false;
            if (role && el.dataset.role !== role) return false;
            if (status && el.dataset.status !== status) return false;
            return true;
        },
        compare: (a, b) => {
            const mode = staffSort?.value || 'default';
            if (mode === 'name-asc') return (a.dataset.name || '').localeCompare(b.dataset.name || '');
            if (mode === 'name-desc') return (b.dataset.name || '').localeCompare(a.dataset.name || '');
            if (mode === 'role') {
                const roleDiff = (a.dataset.role || '').localeCompare(b.dataset.role || '');
                return roleDiff !== 0 ? roleDiff : (a.dataset.name || '').localeCompare(b.dataset.name || '');
            }
            return Number(a.dataset.originalIndex) - Number(b.dataset.originalIndex);
        },
    });

    // 2. Doctors & Consultation Fees: search, department, availability, sort
    const docSearch = consoleRoot.querySelector('[data-admin-filter="doctor-search"]');
    const docDept = consoleRoot.querySelector('[data-admin-filter="doctor-dept"]');
    const docAvail = consoleRoot.querySelector('[data-admin-filter="doctor-avail"]');
    const docSort = consoleRoot.querySelector('[data-admin-filter="doctor-sort"]');

    bindSection({
        listSelector: '[data-admin-list="doctors"]',
        itemSelector: '[data-admin-item="doctors"]',
        countSelector: '[data-admin-count="doctors"]',
        emptySelector: '[data-admin-empty="doctors"]',
        resetSelector: '[data-admin-reset="doctors"]',
        controls: [docSearch, docDept, docAvail, docSort],
        onReset: () => {
            if (docSearch) docSearch.value = '';
            if (docDept) docDept.value = '';
            if (docAvail) docAvail.value = '';
            if (docSort) docSort.value = 'default';
        },
        matches: (el) => {
            const q = (docSearch?.value || '').trim().toLowerCase();
            const dept = docDept?.value || '';
            const avail = docAvail?.value || '';
            if (q && !(el.dataset.search || '').includes(q)) return false;
            if (dept && el.dataset.dept !== dept) return false;
            if (avail && el.dataset.avail !== avail) return false;
            return true;
        },
        compare: (a, b) => {
            const mode = docSort?.value || 'default';
            if (mode === 'name-asc') return (a.dataset.name || '').localeCompare(b.dataset.name || '');
            if (mode === 'fee-asc') return Number(a.dataset.fee || 0) - Number(b.dataset.fee || 0);
            if (mode === 'fee-desc') return Number(b.dataset.fee || 0) - Number(a.dataset.fee || 0);
            return Number(a.dataset.originalIndex) - Number(b.dataset.originalIndex);
        },
    });

    // 3. Wards & Beds Overview: filter pills
    let activeWardFilter = 'all';
    const wardPills = Array.from(consoleRoot.querySelectorAll('[data-ward-pill]'));
    const syncWardPills = () => {
        wardPills.forEach((pill) => {
            const active = pill.dataset.wardPill === activeWardFilter;
            pill.setAttribute('aria-pressed', active ? 'true' : 'false');
            pill.classList.toggle('bg-mc-surface-lavender', active);
            pill.classList.toggle('font-semibold', active);
            pill.classList.toggle('bg-mc-white', !active);
            pill.classList.toggle('hover:bg-mc-bg', !active);
        });
    };

    const updateWards = bindSection({
        listSelector: '[data-admin-list="wards"]',
        itemSelector: '[data-admin-item="wards"]',
        countSelector: '[data-admin-count="wards"]',
        emptySelector: '[data-admin-empty="wards"]',
        resetSelector: '[data-admin-reset="wards"]',
        controls: [],
        onReset: () => {
            activeWardFilter = 'all';
            syncWardPills();
        },
        matches: (el) => {
            if (activeWardFilter === 'all') return true;
            if (activeWardFilter === 'available') return Number(el.dataset.freeBeds || 0) > 0;
            return el.dataset.wardType === activeWardFilter;
        },
    });

    wardPills.forEach((pill) => {
        pill.addEventListener('click', () => {
            activeWardFilter = pill.dataset.wardPill || 'all';
            syncWardPills();
            updateWards?.();
        });
    });

    // 4. Recent AI Copilot Telemetry: role, status, sort
    const aiRole = consoleRoot.querySelector('[data-admin-filter="ai-role"]');
    const aiStatus = consoleRoot.querySelector('[data-admin-filter="ai-status"]');
    const aiSort = consoleRoot.querySelector('[data-admin-filter="ai-sort"]');

    bindSection({
        listSelector: '[data-admin-list="ai"]',
        itemSelector: '[data-admin-item="ai"]',
        countSelector: '[data-admin-count="ai"]',
        emptySelector: '[data-admin-empty="ai"]',
        resetSelector: '[data-admin-reset="ai"]',
        controls: [aiRole, aiStatus, aiSort],
        onReset: () => {
            if (aiRole) aiRole.value = '';
            if (aiStatus) aiStatus.value = '';
            if (aiSort) aiSort.value = 'newest';
        },
        matches: (el) => {
            const role = aiRole?.value || '';
            const status = aiStatus?.value || '';
            if (role && el.dataset.role !== role) return false;
            if (status && el.dataset.status !== status) return false;
            return true;
        },
        compare: (a, b) => {
            const mode = aiSort?.value || 'newest';
            if (mode === 'latency-desc') return Number(b.dataset.latency || 0) - Number(a.dataset.latency || 0);
            if (mode === 'latency-asc') return Number(a.dataset.latency || 0) - Number(b.dataset.latency || 0);
            return Number(a.dataset.originalIndex) - Number(b.dataset.originalIndex);
        },
    });

    // 5. Immutable Audit Logs: search, action, sort
    const auditSearch = consoleRoot.querySelector('[data-admin-filter="audit-search"]');
    const auditAction = consoleRoot.querySelector('[data-admin-filter="audit-action"]');
    const auditSort = consoleRoot.querySelector('[data-admin-filter="audit-sort"]');

    bindSection({
        listSelector: '[data-admin-list="audit"]',
        itemSelector: '[data-admin-item="audit"]',
        countSelector: '[data-admin-count="audit"]',
        emptySelector: '[data-admin-empty="audit"]',
        resetSelector: '[data-admin-reset="audit"]',
        controls: [auditSearch, auditAction, auditSort],
        onReset: () => {
            if (auditSearch) auditSearch.value = '';
            if (auditAction) auditAction.value = '';
            if (auditSort) auditSort.value = 'newest';
        },
        matches: (el) => {
            const q = (auditSearch?.value || '').trim().toLowerCase();
            const action = auditAction?.value || '';
            if (q && !(el.dataset.search || '').includes(q)) return false;
            if (action && el.dataset.action !== action) return false;
            return true;
        },
        compare: (a, b) => {
            const mode = auditSort?.value || 'newest';
            if (mode === 'oldest') return Number(b.dataset.originalIndex) - Number(a.dataset.originalIndex);
            return Number(a.dataset.originalIndex) - Number(b.dataset.originalIndex);
        },
    });
}
