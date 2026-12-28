(() => {
    const form = document.querySelector('[data-admin-document-form]');
    if (!form) return;

    const { vehicle_id: vehicle, type, start_date: start, expiry_date: expiry } = form.elements;
    const inspectionNotice = form.querySelector('[data-document-inspection]');
    const insuranceNotice = form.querySelector('[data-document-assurance]');
    const expiryNotice = form.querySelector('[data-document-old-expiry]');

    function updateVehicleNotices() {
        const selection = vehicle.selectedOptions?.[0] ?? vehicle;
        inspectionNotice.hidden = type.value !== 'visite_technique'
            || !['moto', 'tricycle'].includes(selection.dataset.type);
        insuranceNotice.hidden = type.value !== 'assurance' || selection.dataset.hasAssurance !== '1';
    }

    function updateDates() {
        expiry.min = start.value;
        expiryNotice.hidden = !expiry.value || expiry.value >= form.dataset.expiryCutoff;
    }

    vehicle.addEventListener('change', updateVehicleNotices);
    type.addEventListener('change', updateVehicleNotices);
    start.addEventListener('input', updateDates);
    expiry.addEventListener('input', updateDates);
    window.addEventListener('pageshow', () => {
        updateVehicleNotices();
        updateDates();
    });
    updateVehicleNotices();
    updateDates();

    const searchRegion = form.querySelector('[data-vehicle-search]');
    if (!searchRegion) return;

    const search = searchRegion.querySelector('input');
    const noMatch = form.querySelector('[data-no-vehicle-match]');
    const [placeholder, ...options] = vehicle.options;
    const normalize = (value) => value.normalize('NFD').replace(/\p{M}/gu, '').toLowerCase();
    const registrationKey = (value) => value.replace(/[^a-z0-9]/g, '');
    const vehicles = options.map((option) => ({
        option,
        label: normalize(option.textContent),
        registration: registrationKey(normalize(option.dataset.registration)),
    }));

    function filterVehicles() {
        const selected = vehicle.value;
        const terms = normalize(search.value).trim().split(/\s+/).filter(Boolean);
        const matches = vehicles.filter(({ label, registration }) => terms.every((term) => {
            const plate = registrationKey(term);
            return label.includes(term) || (plate && registration.includes(plate));
        }));
        const kept = new Set(matches);
        const visible = vehicles.filter((entry) => (
            kept.has(entry) || entry.option.value === selected
        ));

        vehicle.replaceChildren(placeholder, ...visible.map(({ option }) => option));
        vehicle.value = selected;
        noMatch.hidden = matches.length > 0;
    }

    search.addEventListener('input', filterVehicles);
    search.addEventListener('keydown', (event) => {
        if (event.key === 'Enter') {
            event.preventDefault();
            vehicle.focus();
        }
    });
    vehicle.addEventListener('change', filterVehicles);
    searchRegion.hidden = false;
    filterVehicles();
})();
