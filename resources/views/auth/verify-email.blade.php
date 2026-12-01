<x-guest-layout box-class="login-box libertas-auth-box-sm">
    <x-slot:showcase>
        <div class="libertas-auth-showcase-card">
            <div class="libertas-auth-showcase-copy">
                <span class="libertas-auth-showcase-kicker">{{ __('Validation du compte') }}</span>
                <h2 class="libertas-auth-showcase-title">{{ __('Activez votre espace Auto Sur avant votre première connexion.') }}</h2>
                <p class="libertas-auth-showcase-text">
                    {{ __('Nous vous envoyons un lien sécurisé pour confirmer votre adresse et protéger l’accès à vos documents, rappels et paiements.') }}
                </p>
            </div>

            <div class="libertas-auth-showcase-dashboard">
                <div class="libertas-auth-mockup libertas-auth-mockup-main">
                    <div class="libertas-auth-mockup-header">
                        <span>{{ __('Validation sécurisée') }}</span>
                        <span class="libertas-auth-mockup-pill">{{ __('Compte presque prêt') }}</span>
                    </div>

                    <div class="libertas-auth-verify-showcase-list">
                        <div>
                            <strong>{{ __('Étape 1') }}</strong>
                            <span>{{ __('Ouvrez votre boîte mail') }}</span>
                        </div>
                        <div>
                            <strong>{{ __('Étape 2') }}</strong>
                            <span>{{ __('Cliquez sur le lien de confirmation') }}</span>
                        </div>
                        <div>
                            <strong>{{ __('Étape 3') }}</strong>
                            <span>{{ __('Revenez dans votre espace client') }}</span>
                        </div>
                    </div>
                </div>

                <div class="libertas-auth-mockup libertas-auth-mockup-floating">
                    <div class="libertas-auth-mockup-chip"></div>
                    <strong>{{ __('1 minute') }}</strong>
                    <span>{{ __('Temps moyen') }}</span>
                </div>

                <div class="libertas-auth-mockup libertas-auth-mockup-floating libertas-auth-mockup-floating-secondary">
                    <div class="libertas-auth-mini-ring" aria-hidden="true"></div>
                    <span>{{ __('Lien chiffré') }}</span>
                </div>
            </div>
        </div>
    </x-slot:showcase>

    <div class="libertas-auth-form-intro libertas-auth-verify-intro">
        <div class="libertas-auth-verify-icon" aria-hidden="true">
            <i class="bi bi-envelope-check"></i>
        </div>
        <h1>{{ __('Vérifiez votre email') }}</h1>
        <p>{{ __('Un lien de vérification a été envoyé à :email. Cliquez sur le lien pour activer votre compte.', ['email' => $verificationEmail]) }}</p>
    </div>

    @if(session('status') === 'verification-link-sent')
        <div class="alert alert-success border-0 libertas-auth-verify-alert mb-3" role="status">
            <i class="bi bi-check-circle-fill me-2"></i>{{ __('Un nouveau lien de vérification a été envoyé.') }}
        </div>
    @endif

    @if(session('warning'))
        <div class="alert alert-warning border-0 mb-3" role="status">
            <i class="bi bi-exclamation-circle-fill me-2"></i>{{ session('warning') }}
        </div>
    @endif

    <div class="libertas-auth-verify-panel">
        <div class="libertas-auth-verify-panel-copy">
            <h2>{{ __('Les actions encore bloquées') }}</h2>
            <p>
                {{ $canBrowseWithoutVerification
                    ? __('Vous pouvez consulter votre espace, mais certaines actions restent verrouillées tant que votre adresse n’est pas confirmée.')
                    : __('Votre accès restera bloqué tant que votre adresse n’est pas confirmée.') }}
            </p>
        </div>

        <ul class="list-unstyled mb-0 d-grid gap-2">
            @foreach($blockedActions as $blockedAction)
                <li class="d-flex align-items-center gap-2 text-muted">
                    <i class="bi bi-lock-fill text-primary"></i>
                    <span>{{ $blockedAction }}</span>
                </li>
            @endforeach
        </ul>
    </div>

    <div class="libertas-auth-verify-panel mt-3">
        <div class="libertas-auth-verify-panel-copy">
            <h2>{{ __('Le message n’est pas arrivé ?') }}</h2>
            <p>{{ __('Le lien arrive généralement en moins d’une minute. Pensez aussi à vérifier vos spams si nécessaire.') }}</p>
        </div>

        <form method="POST" action="{{ route('verification.send') }}" class="libertas-auth-verify-actions">
            @csrf
            <button type="submit" class="btn btn-primary w-100 libertas-auth-submit">
                {{ __('Renvoyer un lien de vérification') }}
            </button>
        </form>

        <form method="POST" action="{{ route('logout') }}" class="mt-3">
            @csrf
            <button type="submit" class="btn btn-outline-secondary w-100 libertas-auth-secondary-action">
                {{ __('Se déconnecter') }}
            </button>
        </form>
    </div>
</x-guest-layout>
