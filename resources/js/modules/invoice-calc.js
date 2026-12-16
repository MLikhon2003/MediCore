export function initInvoiceCalc() {
    const form = document.querySelector('[data-invoice-calc]');
    if (!form) return;

    const currencySelect = document.getElementById('pay-currency');
    const amountInput = document.getElementById('pay-amount');
    const preview = document.getElementById('pay-bdt-preview');
    const remainingBdt = Number(form.dataset.remainingBdt || 0);

    const updatePreview = () => {
        if (!currencySelect || !amountInput || !preview) return;
        const opt = currencySelect.options[currencySelect.selectedIndex];
        const rate = Number(opt?.dataset.rate || 1);
        const amount = Number(amountInput.value || 0);
        const equivalentBdt = rate > 0 ? amount / rate : amount;

        preview.textContent = `Canonical ledger credit: ৳${equivalentBdt.toFixed(2)} BDT (Remaining: ৳${remainingBdt.toFixed(2)} BDT)`;
    };

    currencySelect?.addEventListener('change', () => {
        const opt = currencySelect.options[currencySelect.selectedIndex];
        const rate = Number(opt?.dataset.rate || 1);
        if (amountInput && rate > 0) {
            amountInput.value = (remainingBdt * rate).toFixed(2);
        }
        updatePreview();
    });

    amountInput?.addEventListener('input', updatePreview);
    updatePreview();
}
