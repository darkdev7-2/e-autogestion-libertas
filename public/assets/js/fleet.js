(() => {
    const filters = document.querySelector('[data-fleet-filters]');
    if (!filters) return;

    const buttons = filters.querySelectorAll('[data-fleet-filter]');
    const rows = document.querySelectorAll('#fleet-deadline-rows tr');
    const results = filters.querySelector('[data-fleet-results]');

    filters.addEventListener('click', (event) => {
        const selectedButton = event.target.closest('[data-fleet-filter]');
        if (!selectedButton) return;

        const filter = selectedButton.dataset.fleetFilter;

        for (const row of rows) {
            row.hidden = filter !== 'all' && row.dataset.fleetGroup !== filter;
        }
        for (const button of buttons) {
            button.setAttribute('aria-pressed', String(button === selectedButton));
        }
        results.textContent = selectedButton.dataset.fleetMessage;
    });

    filters.hidden = false;
})();
