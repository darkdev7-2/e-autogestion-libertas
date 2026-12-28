(() => {
    const form = document.querySelector('[data-payment-reconciliation]');
    if (form) {
        const amount = form.elements.refunded_amount;
        const net = form.querySelector('[data-refund-net]');
        const total = Number(form.dataset.amount);
        const format = new Intl.NumberFormat(document.documentElement.lang || 'fr', { maximumFractionDigits: 0 });

        const updatePreview = () => {
            const refund = amount.valueAsNumber;
            net.value = amount.validity.valid && Number.isSafeInteger(refund)
                ? format.format(total - refund) + ' FCFA'
                : '—';
        };

        form.querySelector('[data-refund-preview]').hidden = false;
        amount.addEventListener('input', updatePreview);
        window.addEventListener('pageshow', updatePreview);
        updatePreview();
    }

    const reference = document.querySelector('[data-payment-reference]');
    if (!reference || !navigator.clipboard?.writeText) return;

    const button = reference.querySelector('[data-payment-copy]');
    const status = reference.querySelector('[data-payment-copy-status]');
    const value = reference.querySelector('[data-payment-reference-value]').textContent.trim();

    button.hidden = false;
    button.addEventListener('click', async () => {
        try {
            await navigator.clipboard.writeText(value);
            status.textContent = button.dataset.copied;
        } catch {
            status.textContent = button.dataset.copyError;
        }
    });
})();
