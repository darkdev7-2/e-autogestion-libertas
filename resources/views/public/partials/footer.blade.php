<footer class="site-footer">
    <div class="container">
        <div class="site-footer-grid">
            <div class="site-footer-brand">
                <a class="site-brand" href="{{ route('home') }}">
                    <x-brand.logo alt="AutoSûr" width="662" height="196" loading="lazy" />
                </a>
                <p>{{ __('Vos documents et échéances automobiles au Bénin.') }}</p>

                <div class="site-footer-account">
                    @auth
                        @if ($publicPortalRoute && $publicPortalLabel)
                            <a href="{{ $publicPortalRoute }}">{{ $publicPortalLabel }} <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
                        @endif
                    @else
                        <a href="{{ route('client.register') }}">{{ __('Créer un compte') }} <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
                        <a href="{{ route('client.login') }}">{{ __('client_portal.entry') }}</a>
                    @endauth
                </div>
            </div>

            <nav aria-labelledby="public-footer-solutions">
                <h2 id="public-footer-solutions">{{ __('Solutions') }}</h2>
                <ul class="site-footer-links">
                    <li><a href="{{ route('public.solutions') }}#particuliers">{{ __('Particuliers') }}</a></li>
                    <li><a href="{{ route('public.solutions.fleet') }}">{{ __('Gestion de flotte') }}</a></li>
                    <li><a href="{{ route('public.technical-visit') }}">{{ __('Visite technique') }}</a></li>
                    <li><a href="{{ route('public.nearby.index') }}">{{ __('nearby.title') }}</a></li>
                    <li><a href="{{ route('public.solutions') }}#documents">{{ __('Assurances & documents') }}</a></li>
                    <li><a href="{{ route('public.solutions') }}#rappels">{{ __('Rappels automatiques') }}</a></li>
                </ul>
            </nav>

            <nav aria-labelledby="public-footer-resources">
                <h2 id="public-footer-resources">{{ __('Ressources') }}</h2>
                <ul class="site-footer-links">
                    <li><a href="{{ route('home') }}#how-it-works">{{ __('Comment ça marche') }}</a></li>
                    <li><a href="{{ route('home') }}#why-autosur">{{ __('Pourquoi AutoSûr') }}</a></li>
                    <li><a href="{{ route('public.tarifs') }}">{{ __('Tarifs') }}</a></li>
                    <li><a href="{{ route('public.contact') }}#faq">{{ __('FAQ') }}</a></li>
                </ul>
            </nav>

            <section class="site-footer-contact" aria-labelledby="public-footer-contact">
                <h2 id="public-footer-contact">{{ __('Contact') }}</h2>
                <address>
                    <span><i class="bi bi-geo-alt" aria-hidden="true"></i>{{ __('Cotonou, Bénin') }}</span>
                    <a href="mailto:contact@myautosur.bj"><i class="bi bi-envelope" aria-hidden="true"></i>contact@myautosur.bj</a>
                </address>
                <a class="site-footer-contact-link" href="{{ route('public.contact') }}">
                    {{ __('Nous contacter') }} <i class="bi bi-arrow-right" aria-hidden="true"></i>
                </a>
            </section>
        </div>

        <div class="site-footer-bottom">
            <p>&copy; {{ date('Y') }} AutoSûr. {{ __('Tous droits réservés.') }}</p>
            <ul class="site-footer-legal">
                <li><a href="{{ route('public.privacy') }}">{{ __('Confidentialité') }}</a></li>
                <li><a href="{{ route('public.legal') }}">{{ __('Mentions légales') }}</a></li>
            </ul>
        </div>
    </div>
</footer>
