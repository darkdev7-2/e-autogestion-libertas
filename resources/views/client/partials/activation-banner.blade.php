@php
    $activationUser = auth()->user();
    $showActivationBanner = $activationUser instanceof \App\Models\User && ! $activationUser->hasVerifiedContact();

    $activationContext = $showActivationBanner
        ? match (true) {
            $activationUser->hasAppRole('client') => [
                'title' => __('Confirmez votre email pour débloquer vos actions importantes'),
                'body' => __('Votre espace reste consultable, mais AutoSûr vous demandera une adresse confirmée avant d’ajouter un véhicule, un document ou de payer une formule.'),
                'items' => [
                    __('Ajouter un véhicule'),
                    __('Ajouter un document'),
                    __('Payer un abonnement'),
                ],
            ],
            $activationUser->hasAppRole('partner') => [
                'title' => __('Confirmez votre email pour reprendre le traitement des dossiers'),
                'body' => __('Votre accès partenaire reste limité tant que votre adresse n’est pas validée. La confirmation réactive les dossiers attribués et les actions de devis.'),
                'items' => [
                    __('Accéder aux dossiers attribués'),
                    __('Émettre un devis'),
                    __('Clôturer une prestation'),
                ],
            ],
            default => [
                'title' => __('Confirmez votre email pour finaliser l’accès à votre espace'),
                'body' => __('La confirmation de votre adresse sécurise votre compte et rouvre les actions qui demandent une identité vérifiée.'),
                'items' => [
                    __('Accéder à votre espace sécurisé'),
                ],
            ],
        }
        : null;

    $activationMessage = is_array($activationContext) ? ($message ?? $activationContext['body']) : null;
@endphp

@if($showActivationBanner && is_array($activationContext))
<div class="card border-0 shadow-sm autosur-activation-banner mb-4">
    <div class="card-body p-4">
        <div class="d-flex flex-column flex-xl-row gap-4 align-items-xl-center justify-content-between">
            <div class="flex-grow-1">
                <p class="autosur-activation-banner__eyebrow mb-2">{{ __('Activation en attente') }}</p>
                <h2 class="h5 fw-bold text-dark mb-2">{{ $activationContext['title'] }}</h2>
                <p class="text-muted mb-3">{{ $activationMessage }}</p>

                <div class="d-flex flex-wrap gap-2">
                    @foreach($activationContext['items'] as $activationItem)
                        <span class="autosur-activation-banner__chip">
                            <i class="bi bi-lock-fill" aria-hidden="true"></i>
                            <span>{{ $activationItem }}</span>
                        </span>
                    @endforeach
                </div>
            </div>

            <div class="autosur-activation-banner__actions">
                <a href="{{ route('verification.notice') }}" class="btn btn-primary fw-semibold">
                    <i class="bi bi-shield-check me-1"></i>{{ __('Ouvrir la vérification') }}
                </a>

                <form method="POST" action="{{ route('verification.send') }}">
                    @csrf
                    <button type="submit" class="btn btn-outline-primary fw-semibold w-100">
                        <i class="bi bi-envelope-arrow-up me-1"></i>{{ __('Renvoyer le lien') }}
                    </button>
                </form>

                @if(session('status') === 'verification-link-sent')
                    <div class="autosur-activation-banner__feedback">
                        <i class="bi bi-check-circle-fill" aria-hidden="true"></i>
                        <span>{{ __('Un nouveau lien vient d’être envoyé.') }}</span>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endif
