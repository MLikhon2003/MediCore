export function initDirectoryFilter() {
    const form = document.getElementById('directory-filter-form');
    const results = document.getElementById('directory-results');
    if (!form || !results) return;

    const inputs = ['dir-q', 'dir-department', 'dir-day', 'dir-currency']
        .map((id) => document.getElementById(id))
        .filter(Boolean);

    let timer = null;

    const runSearch = async () => {
        const params = new URLSearchParams(new FormData(form));
        const url = new URL(window.location.href);
        url.search = params.toString();
        window.history.replaceState({}, '', url.toString());

        const response = await fetch(`/api/doctors/search?${params.toString()}`, {
            headers: { Accept: 'application/json' },
        });
        if (!response.ok) return;

        const payload = await response.json();
        const doctors = payload.data || [];

        results.innerHTML = '';
        if (!doctors.length) {
            const empty = document.createElement('div');
            empty.className = 'md:col-span-2 rounded-7 border border-mc-ink bg-mc-surface-indigo p-space-12 text-center';
            const title = document.createElement('p');
            title.className = 'font-display text-lg font-semibold';
            title.textContent = 'No matching doctors found';
            const sub = document.createElement('p');
            sub.className = 'mt-space-2 text-sm text-mc-ink/75';
            sub.textContent = 'Try clearing your search filter or choosing another visiting day.';
            empty.append(title, sub);
            results.appendChild(empty);
            return;
        }

        doctors.forEach((doc) => {
            const article = document.createElement('article');
            article.className = 'rounded-7 border border-mc-ink bg-mc-white shadow-sm p-space-10 flex flex-col justify-between gap-space-8';

            const top = document.createElement('div');
            top.className = 'flex items-start gap-space-7';

            const img = document.createElement('img');
            img.src = doc.avatar_path || '/images/medicore/dr-marcus-lee.webp';
            img.alt = doc.name;
            img.className = 'w-20 h-20 rounded-7 border border-mc-ink object-cover shrink-0';

            const info = document.createElement('div');
            info.className = 'min-w-0 flex-1';

            const head = document.createElement('div');
            head.className = 'flex flex-wrap items-center justify-between gap-space-4';
            const h2 = document.createElement('h2');
            h2.className = 'font-display text-lg font-semibold';
            h2.textContent = doc.name;
            const deptBadge = document.createElement('span');
            deptBadge.className = 'inline-flex items-center rounded-full border border-mc-ink bg-mc-surface-pink px-space-6 py-space-2 text-xs font-medium';
            deptBadge.textContent = doc.department;
            head.append(h2, deptBadge);

            const qual = document.createElement('p');
            qual.className = 'mt-space-2 text-xs font-medium text-mc-ink/75';
            qual.textContent = `${doc.qualification} • ${doc.specialization}`;

            const fee = document.createElement('p');
            fee.className = 'mt-space-4 text-sm font-semibold text-mc-ink';
            fee.textContent = `Consultation Fee: ${doc.currency_symbol}${Number(doc.fee_converted).toFixed(2)} ${doc.currency}`;

            info.append(head, qual, fee);
            top.append(img, info);

            const shiftsWrap = document.createElement('div');
            shiftsWrap.className = 'space-y-space-4';
            const shiftsLabel = document.createElement('p');
            shiftsLabel.className = 'text-xs font-semibold uppercase tracking-wider text-mc-ink/70';
            shiftsLabel.textContent = 'Available shifts';

            const shiftsRow = document.createElement('div');
            shiftsRow.className = 'flex flex-wrap gap-space-4';

            (doc.shifts || []).forEach((shift) => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.dataset.bookShift = '';
                btn.dataset.doctorId = String(doc.id);
                btn.dataset.doctorName = doc.name;
                btn.dataset.shiftId = String(shift.id);
                btn.dataset.shiftLabel = `${shift.shift_name} (${shift.start_time}–${shift.end_time})`;
                btn.dataset.shiftDate = shift.date;
                btn.dataset.nextSerial = `#${String(shift.next_serial).padStart(2, '0')}`;
                btn.dataset.remaining = String(shift.remaining);
                btn.dataset.feeDisplay = `${doc.currency_symbol}${Number(doc.fee_converted).toFixed(2)} ${doc.currency}`;
                btn.className = 'rounded-full border border-mc-ink bg-mc-surface-lavender hover:bg-mc-primary px-space-7 py-space-4 text-xs font-semibold text-mc-ink transition duration-fast';
                btn.textContent = `${shift.shift_name} ${shift.start_time}–${shift.end_time} • ${shift.remaining} left (${shift.date})`;
                shiftsRow.appendChild(btn);
            });

            shiftsWrap.append(shiftsLabel, shiftsRow);
            article.append(top, shiftsWrap);
            results.appendChild(article);
        });
    };

    inputs.forEach((input) => {
        const evt = input.tagName === 'SELECT' ? 'change' : 'input';
        input.addEventListener(evt, () => {
            window.clearTimeout(timer);
            timer = window.setTimeout(runSearch, 220);
        });
    });
}
