<section class="home-steps" id="how-it-works" aria-labelledby="home-steps-title">
    <div class="container">
        <div class="home-steps-heading">
            <h2 id="home-steps-title">{{ __('Comment ça marche ?') }}</h2>
            <p>{{ __('Trois étapes pour retrouver vos pièces et suivre leurs dates d’expiration.') }}</p>
        </div>

        <ol class="home-steps-list" role="list">
            <li class="home-step">
                <div class="home-step-copy">
                    <span class="home-step-index" aria-hidden="true">01</span>
                    <h3>{{ __('Créez votre compte') }}</h3>
                    <p>{{ __('Ouvrez votre espace personnel pour gérer vos véhicules au même endroit.') }}</p>
                </div>

                <div class="home-step-preview" aria-hidden="true">
                    <div class="home-step-window">
                        <div class="home-step-window-heading">
                            <span class="home-step-icon"><i class="bi bi-person"></i></span>
                            <strong>{{ __('Mon espace') }}</strong>
                        </div>
                        <div class="home-step-window-body">
                            <div class="home-step-field">
                                <span>{{ __('Adresse e-mail') }}</span>
                                <strong>conducteur@example.com</strong>
                            </div>
                            <span class="home-step-confirmation"><i class="bi bi-check2"></i>{{ __('Compte créé') }}</span>
                        </div>
                    </div>
                </div>
            </li>

            <li class="home-step">
                <div class="home-step-copy">
                    <span class="home-step-index" aria-hidden="true">02</span>
                    <h3>{{ __('Ajoutez vos véhicules et vos pièces') }}</h3>
                    <p>{{ __('Renseignez l’immatriculation et les échéances de votre assurance, de votre TVM et de votre visite technique.') }}</p>
                </div>

                <div class="home-step-preview" aria-hidden="true">
                    <div class="home-step-window">
                        <div class="home-step-window-heading">
                            <span class="home-step-icon"><i class="bi bi-car-front"></i></span>
                            <div>
                                <strong>Toyota Corolla</strong>
                                <span class="home-step-caption">{{ __('Mes documents') }}</span>
                            </div>
                        </div>
                        <ul class="home-step-documents">
                            @foreach ([__('Assurance'), __('TVM'), __('Visite technique')] as $document)
                                <li>
                                    <i class="bi bi-file-earmark-text"></i><span>{{ $document }}</span><i class="bi bi-check2"></i>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </li>

            <li class="home-step">
                <div class="home-step-copy">
                    <span class="home-step-index" aria-hidden="true">03</span>
                    <h3>{{ __('Recevez vos rappels') }}</h3>
                    <p>{{ __('AutoSûr vous prévient avant les échéances pour vous laisser le temps de renouveler vos pièces.') }}</p>
                </div>

                <div class="home-step-preview home-step-preview--reminder" aria-hidden="true">
                    <div class="home-step-window">
                        <div class="home-step-window-heading">
                            <span class="home-step-icon"><i class="bi bi-bell"></i></span>
                            <strong>{{ __('Rappel d’échéance') }}</strong>
                        </div>
                        <div class="home-step-window-body home-step-alert">
                            <div>
                                <strong>{{ __('Assurance') }}</strong>
                                <span class="home-step-caption">Toyota Corolla</span>
                            </div>
                            <span class="home-step-due"><i class="bi bi-clock"></i>{{ __('Expire dans 7 jours') }}</span>
                        </div>
                    </div>
                </div>
            </li>
        </ol>
    </div>
</section>
