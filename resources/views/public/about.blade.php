@extends('layouts.public')

@section('title', __('À propos de Autosûr'))
@section('meta_description', __("Découvrez l'histoire, la mission et les valeurs de Autosûr — la startup béninoise derrière myautosur.bj."))

@section('content')

{{-- HERO --}}
<section class="ud-hero" id="home">
    <div class="container">
        <div class="row align-items-center justify-content-center">
            <div class="col-lg-8 text-center">
                <div class="ud-hero-content wow fadeInUp" data-wow-delay=".2s">
                    <h1 class="ud-hero-title text-center">
                        {{ __('La technologie au service de la mobilité béninoise') }}
                    </h1>
                    <p class="ud-hero-desc text-center mx-auto" style="max-width: 600px;">
                        {{ __("Autosûr est née d'un constat simple : gérer ses obligations automobiles au Bénin est trop complexe. Nous avons décidé de changer ça.") }}
                    </p>
                    <ul class="ud-hero-buttons justify-content-center">
                        <li>
                            <a href="{{ route('client.register') }}" class="ud-main-btn ud-white-btn">
                                {{ __('Créer mon espace') }}
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('public.contact') }}" class="ud-main-btn ud-link-btn">
                                {{ __('Nous contacter') }} <i class="lni lni-arrow-right"></i>
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
    <div class="ud-hero-image" style="display:none;"></div>
</section>

{{-- HISTOIRE --}}
<section class="ud-about" id="about" style="padding-top: 80px; padding-bottom: 80px; background-color: #fff;">
    <div class="container">
        <div class="ud-about-wrapper wow fadeInUp" data-wow-delay=".2s">
            <div class="row align-items-center">

                {{-- Texte --}}
                <div class="col-lg-6">
                    <div class="ud-about-content-wrapper mb-5 mb-lg-0">
                        <div class="ud-about-content">
                            <span class="ud-section-tag" style="font-weight: 600; font-size: 13px; text-transform: uppercase; letter-spacing: 0.08em; color: var(--primary-color); background: rgba(48, 86, 211, 0.08); padding: 5px 16px; border-radius: 50px; display: inline-block; margin-bottom: 14px;">
                                {{ __('Notre histoire') }}
                            </span>
                            <h2 style="font-size: 32px; font-weight: 700; margin-bottom: 20px; color: var(--heading-color);">{{ __('Qui sommes-nous ?') }}</h2>
                            <p style="font-size: 16px; line-height: 1.6; color: var(--body-color); margin-bottom: 15px;">
                                {{ __('Autosûr est une initiative portée par des tech-entrepreneurs béninois qui ont vécu de près la complexité de la gestion administrative automobile. Entre les assurances, la TVM, les visites techniques et les cartes grises, il est facile de se retrouver hors délai.') }}
                            </p>
                            <p style="font-size: 16px; line-height: 1.6; color: var(--body-color); margin-bottom: 30px;">
                                {!! __('Après 2 ans de R&D pour comprendre les besoins réels des conducteurs locaux, nous avons lancé <strong>myautosur.bj</strong> — la première plateforme de gestion automobile pensée pour le contexte béninois.') !!}
                            </p>
                            <a href="{{ route('public.solutions') }}" class="ud-main-btn">{{ __('Découvrir nos solutions') }}</a>
                        </div>
                    </div>
                </div>

                {{-- Timeline --}}
                <div class="col-lg-6">
                    <div class="ps-lg-5">
                        <div class="card border-0" style="background: #f8f9ff; padding: 40px; border-radius: 16px; box-shadow: 0 10px 30px rgba(0,0,0,0.02);">
                            @php
                                $timeline = [
                                    ['year' => '2022', 'color' => '#3056d3', 'title' => __("L'idée"),       'desc' => __('Constat de la complexité administrative et première étude terrain auprès de 200+ propriétaires à Cotonou.')],
                                    ['year' => '2023', 'color' => '#1d4ed8', 'title' => __('La R&D'),        'desc' => __("Conception de l'architecture, partenariats locaux, et développement du moteur d'échéances.")],
                                    ['year' => '2024', 'color' => '#1e40af', 'title' => __('Le lancement'),  'desc' => __("Lancement en version bêta avec 50 clients pilotes. Premiers retours, premières itérations.")],
                                    ['year' => '2025', 'color' => '#172554', 'title' => __('La croissance'), 'desc' => __("Plus de 500 véhicules gérés. Intégration des paiements en ligne. Ouverture de l'espace partenaires.")],
                                ];
                            @endphp
                            <div class="position-relative ps-4" style="border-left:2px solid rgba(48, 86, 211, 0.15);">
                                @foreach($timeline as $item)
                                <div class="mb-4 position-relative">
                                    <div class="position-absolute rounded-circle"
                                         style="width:14px;height:14px;background:{{ $item['color'] }};left:-24px;top:6px;border:3px solid #fff;box-shadow:0 0 0 2px {{ $item['color'] }};">
                                    </div>
                                    <div>
                                        <span class="badge rounded-pill mb-2" style="background: rgba(48, 86, 211, 0.1); color: var(--primary-color); font-weight: 600;">{{ $item['year'] }}</span>
                                        <h5 class="fw-bold mb-1" style="font-size: 18px; color: var(--heading-color);">{{ $item['title'] }}</h5>
                                        <p class="text-muted small mb-0" style="font-size: 14px; line-height: 1.5;">{{ $item['desc'] }}</p>
                                    </div>
                                </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>
</section>

{{-- VALEURS --}}
<section class="ud-features" id="values" style="background-color: #f8f9ff; padding-top: 80px; padding-bottom: 80px;">
    <div class="container">
        <div class="row">
            <div class="col-lg-12">
                <div class="ud-section-title text-center mx-auto mb-5">
                    <span class="ud-section-tag">{{ __('Ce qui nous anime') }}</span>
                    <h2>{{ __('Nos valeurs fondamentales') }}</h2>
                </div>
            </div>
        </div>
        <div class="row g-4 justify-content-center">
            @php
                $values = [
                    ['icon' => 'lni-eye',      'color' => '#3056d3', 'title' => __('Transparence'),    'desc' => __('Aucun frais caché. Nous vous aidons à anticiper vos vraies dépenses administratives.')],
                    ['icon' => 'lni-bulb',     'color' => '#3056d3', 'title' => __('Innovation'),      'desc' => __("Nos algorithmes s'améliorent en permanence pour anticiper vos besoins.")],
                    ['icon' => 'lni-users',    'color' => '#3056d3', 'title' => __("Local d'abord"),   'desc' => __("100% béninois. Nous connaissons les réalités du terrain et les spécificités locales.")],
                    ['icon' => 'lni-shield',   'color' => '#3056d3', 'title' => __('Sécurité'),        'desc' => __('Vos données personnelles et documents sont traités avec le plus haut niveau de protection.')],
                ];
            @endphp
            @foreach($values as $v)
            <div class="col-xl-3 col-lg-3 col-md-6">
                <div class="card border-0 h-100 text-center wow fadeInUp" data-wow-delay=".1s" style="padding: 35px 25px; border-radius: 12px; background: #fff; box-shadow: 0 4px 15px rgba(0,0,0,0.03); transition: transform 0.3s ease;">
                    <div class="mx-auto mb-4 d-flex align-items-center justify-content-center" style="width: 60px; height: 60px; border-radius: 50%; background: rgba(48, 86, 211, 0.08);">
                        <i class="lni {{ $v['icon'] }}" style="color:{{ $v['color'] }}; font-size: 28px;"></i>
                    </div>
                    <h4 class="mb-3" style="font-size: 18px; color: var(--heading-color); font-weight: 700;">{{ $v['title'] }}</h4>
                    <p class="text-muted mb-0" style="font-size: 14px; line-height: 1.6;">{{ $v['desc'] }}</p>
                </div>
            </div>
            @endforeach
        </div>
    </div>
</section>

{{-- STATS --}}
<section class="ud-cta" style="background: var(--primary-color); padding: 60px 0;">
    <div class="container">
        <div class="row justify-content-center text-center gy-5">
            @php
                $stats = [
                    ['value' => '500+',  'label' => __('Véhicules gérés')],
                    ['value' => '98%',   'label' => __('Clients satisfaits')],
                    ['value' => '< 24h', 'label' => __('Délai de support')],
                    ['value' => '100%',  'label' => __('Béninois & fiers')],
                ];
            @endphp
            @foreach($stats as $s)
            <div class="col-6 col-md-3 wow fadeInUp" data-wow-delay=".1s">
                <div class="fs-1 fw-bold text-white mb-2" style="font-size: 36px;">{{ $s['value'] }}</div>
                <div class="text-white small text-uppercase" style="letter-spacing:.08em; opacity: 0.9;">{{ $s['label'] }}</div>
            </div>
            @endforeach
        </div>
    </div>
</section>

{{-- CTA --}}
<section class="ud-pricing py-5" style="background-color: #fff;">
    <div class="container py-4">
        <div class="row justify-content-center">
            <div class="col-lg-8 text-center">
                <div class="ud-section-title mx-auto mb-4">
                    <h2 style="font-size: 32px; font-weight: 700;">{{ __("Rejoignez l'écosystème Autosûr") }}</h2>
                    <p style="font-size: 16px; margin-top: 15px;">{{ __('Accédez à votre espace pour suivre vos véhicules, ou échangez avec notre équipe si vous préparez un besoin plus large.') }}</p>
                </div>
                <div class="d-flex flex-wrap justify-content-center gap-3">
                    @auth
                        <a href="{{ url('/dashboard') }}" class="ud-main-btn ud-base-btn" style="border-radius: 8px;">{{ __('Accéder à mon espace') }}</a>
                    @else
                        <a href="{{ route('client.register') }}" class="ud-main-btn ud-base-btn" style="border-radius: 8px; background: var(--primary-color);">{{ __('Créer mon espace') }}</a>
                    @endauth
                    <a href="{{ route('public.contact') }}" class="ud-main-btn" style="border-radius: 8px; background: transparent; border: 1px solid #cbd5e1; color: var(--heading-color);">{{ __("Parler à l'équipe") }}</a>
                </div>
            </div>
        </div>
    </div>
</section>

@endsection
