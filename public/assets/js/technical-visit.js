(() => {
    const form = document.querySelector('.visit-form');
    if (!form) return;

    const addressGroup = form.querySelector('[data-visit-address]');
    const address = form.elements.namedItem('pickup_address');
    const pickupMode = form.elements.namedItem('pickup_mode');

    const updateAddress = () => {
        const showAddress = pickupMode.value === addressGroup.dataset.visitAddress;
        addressGroup.hidden = !showAddress;
        address.disabled = !showAddress;
        address.required = showAddress;
    };

    form.addEventListener('change', (event) => {
        if (event.target.name === 'pickup_mode') updateAddress();
    });
    window.addEventListener('pageshow', updateAddress);
    updateAddress();

    document.querySelector('[data-visit-feedback]')?.focus();
})();
