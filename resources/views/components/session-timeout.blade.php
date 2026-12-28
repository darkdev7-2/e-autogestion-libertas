<div class="modal fade" id="sessionTimeoutModal" tabindex="-1" aria-hidden="true" aria-labelledby="sessionTimeoutTitle" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold" id="sessionTimeoutTitle">
                    <i class="bi bi-clock-history text-warning me-2" aria-hidden="true"></i>
                    {{ __('Session bientôt expirée') }}
                </h5>
            </div>
            <div class="modal-body">
                <p class="text-muted mb-0" id="sessionTimeoutMessage" aria-live="polite">{{ __('session_recovery.warning') }}</p>
            </div>
            <div class="modal-footer border-0">
                <form id="session-logout-form" action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="btn btn-outline-secondary">
                        {{ __('Déconnexion') }}
                    </button>
                </form>
                <button type="button" class="btn btn-primary" id="sessionExtendBtn">
                    {{ __('Rester connecté') }}
                </button>
                <a id="sessionReconnectLink" class="btn btn-primary d-none"
                   href="{{ route(\App\Support\SessionRecovery::loginRoute(request()), absolute: false) }}">
                    {{ __('session_recovery.sign_in') }}
                </a>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    const lifetime = @js((int) config('session.lifetime')) * 60 * 1000;
    const warningBefore = Math.min(2 * 60 * 1000, lifetime / 2);
    const warning = @js(__('session_recovery.warning'));
    const dialog = document.getElementById('sessionTimeoutModal');
    const title = document.getElementById('sessionTimeoutTitle');
    const message = document.getElementById('sessionTimeoutMessage');
    const extend = document.getElementById('sessionExtendBtn');
    const logout = document.getElementById('session-logout-form');
    const reconnect = document.getElementById('sessionReconnectLink');
    const profileUrl = @js(route('profile.edit', absolute: false));
    const dashboardUrl = @js(route('dashboard', absolute: false));
    const csrfSelector = 'meta[name="csrf-token"]';
    const pageToken = document.querySelector(csrfSelector)?.content;
    let timer = null;
    let modal = null;

    function startTimer() {
        clearTimeout(timer);
        timer = setTimeout(function () {
            modal ??= new bootstrap.Modal(dialog);
            message.textContent = warning;
            modal.show();
        }, lifetime - warningBefore);
    }

    function showRecovery() {
        title.textContent = @js(__('session_recovery.expired'));
        message.textContent = @js(__('session_recovery.sign_in_to_continue'));
        extend.classList.add('d-none');
        logout.classList.add('d-none');
        reconnect.classList.remove('d-none');
        reconnect.focus();
    }

    extend.addEventListener('click', async function () {
        extend.disabled = true;

        try {
            const response = await fetch(profileUrl, {
                headers: { Accept: 'application/json' },
                cache: 'no-store',
            });

            if (response.status === 401 || response.status === 419) {
                showRecovery();
                return;
            }

            if (!response.ok) {
                throw new Error();
            }

            const profile = new DOMParser().parseFromString(await response.text(), 'text/html');
            const currentToken = profile.querySelector(csrfSelector)?.content;

            if (!currentToken || currentToken !== pageToken) {
                reconnect.href = dashboardUrl;
                reconnect.textContent = @js(__('session_recovery.dashboard'));
                showRecovery();
                message.textContent = @js(__('session_recovery.reload_to_continue'));
                return;
            }

            modal?.hide();
            startTimer();
        } catch {
            message.textContent = @js(__('session_recovery.check_failed'));
        } finally {
            extend.disabled = false;
        }
    });

    startTimer();
})();
</script>
