(() => {
    const button = document.getElementById('nearby-use-location');
    if (!button) {
        return;
    }

    const filters = document.getElementById('nearby-filters');
    const results = document.getElementById('nearby-results');
    const status = document.getElementById('nearby-location-status');
    button.hidden = false;

    function finish(message = '') {
        status.textContent = message;
        results.removeAttribute('aria-busy');
        button.disabled = false;
    }

    button.addEventListener('click', () => {
        if (!window.isSecureContext || !navigator.geolocation) {
            finish(button.dataset.unavailable);
            return;
        }

        const payload = new URLSearchParams(new FormData(filters));
        status.textContent = button.dataset.loading;
        results.setAttribute('aria-busy', 'true');
        button.disabled = true;

        navigator.geolocation.getCurrentPosition(async ({ coords }) => {
            payload.set('latitude', coords.latitude);
            payload.set('longitude', coords.longitude);
            const request = new AbortController();
            const timeout = window.setTimeout(() => request.abort(), 10000);

            try {
                const response = await fetch(button.dataset.url, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': button.dataset.token, Accept: 'application/json' },
                    body: payload,
                    signal: request.signal,
                });
                if (!response.ok) {
                    throw new Error('Location search failed');
                }

                results.innerHTML = await response.text();
                finish();
                results.querySelector('h2')?.focus();
            } catch {
                finish(button.dataset.failed);
            } finally {
                window.clearTimeout(timeout);
            }
        }, error => {
            finish(error.code === error.PERMISSION_DENIED ? button.dataset.denied : button.dataset.unavailable);
        }, { timeout: 10000, maximumAge: 60000 });
    });
})();
