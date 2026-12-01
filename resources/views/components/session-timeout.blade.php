<div class="modal fade" id="sessionTimeoutModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold">
                    <i class="bi bi-clock-history text-warning me-2"></i>
                    {{ __('Session bientôt expirée') }}
                </h5>
            </div>
            <div class="modal-body">
                <p class="text-muted">
                    {{ __('Votre session va expirer dans moins de 2 minutes en raison d\'inactivité.') }}
                    {{ __('Voulez-vous rester connecté ?') }}
                </p>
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
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    const lifetime = {{ config('session.lifetime') }} * 60 * 1000;
    const warningBefore = 2 * 60 * 1000;
    let timer = null;
    let modal = null;

    function startTimer() {
        clearTimeout(timer);
        timer = setTimeout(function () {
            if (!modal) {
                modal = new bootstrap.Modal(document.getElementById('sessionTimeoutModal'));
            }
            modal.show();
        }, lifetime - warningBefore);
    }

    document.getElementById('sessionExtendBtn')?.addEventListener('click', function () {
        fetch('{{ route('dashboard') }}', {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        }).catch(function () {
            window.location.reload();
        });
        modal?.hide();
        startTimer();
    });

    startTimer();
})();
</script>
