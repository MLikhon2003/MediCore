export function initSlotChecker() {
    document.addEventListener('click', async (event) => {
        const trigger = event.target.closest('[data-book-shift]');
        if (!trigger) return;

        const modal = document.getElementById('book-serial-modal');
        if (!modal) return;

        const shiftId = trigger.dataset.shiftId;
        const shiftDate = trigger.dataset.shiftDate;

        const setField = (id, value) => {
            const el = document.getElementById(id);
            if (!el) return;
            if ('value' in el && el.tagName === 'INPUT') {
                el.value = value;
            } else {
                el.textContent = value;
            }
        };

        setField('modal-doctor-id', trigger.dataset.doctorId || '');
        setField('modal-shift-id', shiftId || '');
        setField('modal-appointment-date', shiftDate || '');
        setField('modal-doctor-name', trigger.dataset.doctorName || '');
        setField('modal-shift-label', trigger.dataset.shiftLabel || '');
        setField('modal-date-display', shiftDate || '');
        setField('modal-next-serial', trigger.dataset.nextSerial || '#01');
        setField('modal-remaining', trigger.dataset.remaining || '0');
        setField('modal-fee-display', trigger.dataset.feeDisplay || '');

        modal.classList.remove('hidden');

        if (shiftId && shiftDate) {
            try {
                const res = await fetch(`/api/shifts/${shiftId}/availability?date=${encodeURIComponent(shiftDate)}`);
                if (res.ok) {
                    const info = await res.json();
                    setField('modal-next-serial', `#${String(info.next_serial).padStart(2, '0')}`);
                    setField('modal-remaining', String(info.remaining));
                }
            } catch {
                // Keep initial data attribute values on transient network error
            }
        }
    });

    document.addEventListener('click', (event) => {
        const checkinBtn = event.target.closest('[data-checkin-trigger]');
        if (!checkinBtn) return;

        const modal = document.getElementById('checkin-vitals-modal');
        const form = document.getElementById('checkin-vitals-form');
        const label = document.getElementById('checkin-patient-label');

        if (form) form.action = checkinBtn.dataset.action || '';
        if (label) label.textContent = checkinBtn.dataset.patient || '';
        if (modal) modal.classList.remove('hidden');
    });
}
