<section class="home-pathways" id="pathways" aria-labelledby="home-pathways-title">
    <div class="container">
        <div class="home-pathways-heading">
            <h2 id="home-pathways-title">{{ __('Choisissez votre parcours') }}</h2>
            <p>{{ __('Suivez vos véhicules personnels ou centralisez les échéances de votre flotte.') }}</p>
        </div>

        <div class="home-pathways-grid">
            <article class="home-pathway" aria-labelledby="home-pathway-individuals">
                <header class="home-pathway-header">
                    <span class="home-pathway-icon" aria-hidden="true"><i class="bi bi-person"></i></span>
                    <h3 id="home-pathway-individuals">{{ __('Particuliers') }}</h3>
                    <p>{{ __('Pour retrouver vos documents et savoir quand les renouveler.') }}</p>
                </header>

                <div class="home-pathway-body">
                    <ul class="home-pathway-features" role="list">
                        @foreach ([__('Assurance, TVM et visite technique'), __('Rappels avant les échéances'), __('Demandes de renouvellement préremplies')] as $feature)
                            <li><i class="bi bi-check2" aria-hidden="true"></i><span>{{ $feature }}</span></li>
                        @endforeach
                    </ul>
                    <div class="home-pathway-actions">
                        <a href="{{ $primaryCtaHref }}" class="home-pathway-button">
                            {{ $primaryCtaLabel }} <i class="bi bi-arrow-right" aria-hidden="true"></i>
                        </a>
                        <a href="{{ route('public.solutions.particuliers') }}" class="home-pathway-link">
                            {{ __('Voir le parcours particulier') }}
                        </a>
                    </div>
                </div>
            </article>

            <article class="home-pathway home-pathway--fleet" aria-labelledby="home-pathway-fleets">
                <header class="home-pathway-header">
                    <span class="home-pathway-icon" aria-hidden="true"><i class="bi bi-truck"></i></span>
                    <h3 id="home-pathway-fleets">{{ __('Entreprises & flottes') }}</h3>
                    <p>{{ __('Pour garder une vue d’ensemble des véhicules de votre entreprise.') }}</p>
                </header>

                <div class="home-pathway-body">
                    <ul class="home-pathway-features" role="list">
                        @foreach ([__('Vue d’ensemble du parc'), __('Fiches et documents par véhicule'), __('Échéances prioritaires')] as $feature)
                            <li><i class="bi bi-check2" aria-hidden="true"></i><span>{{ $feature }}</span></li>
                        @endforeach
                    </ul>
                    <div class="home-pathway-actions">
                        <a href="{{ route('public.solutions.fleet') }}" class="home-pathway-button">
                            {{ __('Voir le parcours entreprise') }} <i class="bi bi-arrow-right" aria-hidden="true"></i>
                        </a>
                    </div>
                </div>
            </article>
        </div>
    </div>
</section>
