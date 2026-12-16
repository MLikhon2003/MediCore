export function initBedBoard() {
    document.addEventListener('click', (event) => {
        const btn = event.target.closest('[data-admit-bed]');
        if (!btn) return;

        const modal = document.getElementById('admit-modal');
        const select = document.getElementById('admit-bed');
        if (select) select.value = btn.dataset.admitBed || '';
        if (modal) modal.classList.remove('hidden');
    });
}
