@php
    $pages = [
        ['route' => 'home', 'label' => __('Accueil')],
        ['route' => 'public.solutions.fleet', 'label' => __('Entreprises')],
        ['route' => 'public.technical-visit', 'label' => __('Visite technique')],
        ['route' => 'public.nearby.index', 'label' => __('nearby.nav')],
        ['route' => 'public.tarifs', 'label' => __('Tarifs')],
        ['route' => 'public.contact', 'label' => __('Contact')],
    ];
@endphp

<header class="site-header">
    <a class="site-skip-link" href="#public-main">{{ __('Aller au contenu') }}</a>
    <nav class="container site-nav" aria-label="{{ __('Navigation principale') }}">
        <a class="site-brand" href="{{ route('home') }}">
            <x-brand.logo alt="AutoSûr" width="662" height="196" />
        </a>

        @if (!$publicViewer || $publicViewer->hasAppRole('client'))
            <a class="site-sign-in site-account-shortcut d-xl-none" href="{{ $publicPortalRoute ?? route('client.login') }}"
               @if (request()->routeIs('client.login')) aria-current="page" @endif>
                {{ __('client_portal.entry') }}
            </a>
        @endif

        <button class="site-menu-toggle" type="button" data-bs-toggle="collapse" data-bs-target="#public-navigation"
                aria-controls="public-navigation" aria-expanded="false">
            <i class="bi bi-list" aria-hidden="true"></i>
            <i class="bi bi-x-lg" aria-hidden="true"></i>
            <span class="site-menu-label">{{ __('Menu') }}</span>
        </button>

        <div class="collapse site-nav-content" id="public-navigation">
            <ul class="site-nav-pages">
                @foreach ($pages as $page)
                    <li>
                        <a href="{{ route($page['route']) }}" @if (request()->routeIs($page['route'])) aria-current="page" @endif>
                            {{ $page['label'] }}
                        </a>
                    </li>
                @endforeach
            </ul>

            <div class="site-nav-controls">
                <div class="site-language" role="group" aria-label="{{ __('Sélecteur de langue') }}">
                    @foreach (['fr' => 'Français', 'en' => 'English'] as $locale => $name)
                        <a href="{{ route('locale.switch', $locale) }}" lang="{{ $locale }}" hreflang="{{ $locale }}"
                           aria-label="{{ $name }}" @if (app()->getLocale() === $locale) aria-current="true" @endif>
                            {{ strtoupper($locale) }}
                        </a>
                    @endforeach
                </div>

                <div class="site-nav-account">
                    @auth
                        @if ($publicPortalRoute && $publicPortalLabel)
                            <a @class(['site-nav-cta', 'd-none d-xl-inline-flex' => $publicViewer->hasAppRole('client')]) href="{{ $publicPortalRoute }}">
                                {{ $publicPortalLabel }} <i class="bi bi-arrow-right" aria-hidden="true"></i>
                            </a>
                        @endif
                    @else
                        <a class="site-sign-in d-none d-xl-inline-flex" href="{{ route('client.login') }}"
                           @if (request()->routeIs('client.login')) aria-current="page" @endif>
                            {{ __('client_portal.entry') }}
                        </a>
                        @unless (request()->routeIs('client.register'))
                            <a class="site-nav-cta" href="{{ route('client.register') }}">
                                {{ __('Créer un compte') }} <i class="bi bi-arrow-right" aria-hidden="true"></i>
                            </a>
                        @endunless
                    @endauth
                </div>
            </div>
        </div>
    </nav>
</header>
