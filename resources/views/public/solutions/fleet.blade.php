@extends('layouts.public')

@section('title', __('Gestion de flotte — Solutions Autosûr'))
@section('meta_description', __("Gérez l'intégralité de votre flotte de véhicules depuis un seul tableau de bord. Rappels groupés, gestion des rôles, rapports automatisés et accès API."))

@section('content')
@php
    $primaryCtaHref  = auth()->check() ? route('dashboard') : route('client.register');
    $primaryCtaLabel = auth()->check() ? __('Accéder à mon espace') : __('Créer mon espace');
@endphp

{{-- HERO --}}
<section class="ud-hero" style="padding-top: 150px; padding-bottom: 80px;">
  <div class="container">
    <div class="row align-items-center g-5">
      {{-- GAUCHE : Texte + CTA --}}
      <div class="col-lg-6 wow fadeInUp" data-wow-delay=".1s">
        <div class="ud-hero-content">
          <nav aria-label="breadcrumb" class="mb-4">
            <ol class="breadcrumb">
              <li class="breadcrumb-item"><a href="{{ route('home') }}" class="text-white text-opacity-75 text-decoration-none">{{ __('Accueil') }}</a></li>
              <li class="breadcrumb-item text-white text-opacity-75">{{ __('Solutions') }}</li>
              <li class="breadcrumb-item active text-white fw-bold">{{ __('Gestion de flotte') }}</li>
            </ol>
          </nav>
          <h1 class="ud-hero-title" style="font-size: 42px;">
            {{ __('Gérez toute votre flotte') }}<br>
            <span>{{ __('depuis un seul endroit.') }}</span>
          </h1>
          <p class="ud-hero-desc">
            {{ __('Entreprises, transporteurs et organisations : Autosûr vous offre une vue centralisée de tous vos véhicules, leurs documents et leurs échéances critiques.') }}
          </p>
          <ul class="ud-hero-buttons">
            <li><a href="{{ $primaryCtaHref }}" class="ud-main-btn ud-white-btn">{{ $primaryCtaLabel }}</a></li>
            <li>
              <a href="{{ route('public.contact') }}" class="ud-main-btn ud-link-btn">
                {{ __("Parler à l'équipe") }} <i class="lni lni-arrow-right ms-1"></i>
              </a>
            </li>
          </ul>
        </div>
      </div>

      {{-- DROITE : Dashboard mockup (Fleet version) --}}
      <div class="col-lg-6 wow fadeInUp" data-wow-delay=".3s">
        <div class="ud-hero-image">
          <div class="card border-0 shadow-lg rounded-4 overflow-hidden">
            {{-- Barre navigateur --}}
            <div class="bg-dark px-3 py-2 d-flex align-items-center gap-2" style="border-bottom:1px solid rgba(255,255,255,.05);">
              <span class="rounded-circle bg-danger" style="width:10px;height:10px;display:inline-block;"></span>
              <span class="rounded-circle bg-warning" style="width:10px;height:10px;display:inline-block;"></span>
              <span class="rounded-circle bg-success" style="width:10px;height:10px;display:inline-block;"></span>
              <span class="text-secondary small ms-2">myautosur.bj/fleet</span>
            </div>
            {{-- Contenu dashboard --}}
            <div class="bg-light p-4">
              {{-- Statistiques Fleet --}}
              <div class="row g-3 mb-4">
                <div class="col-4">
                  <div class="rounded-3 p-3 text-white" style="background:#1d4ed8;">
                    <div class="small fw-semibold opacity-75">{{ __('Flotte active') }}</div>
                    <div class="fs-3 fw-bold ud-counter" data-target="154">0</div>
                  </div>
                </div>
                <div class="col-4">
                  <div class="rounded-3 p-3 text-white" style="background:#0B7A4B;">
                    <div class="small fw-semibold opacity-75">{{ __('En règle') }}</div>
                    <div class="fs-3 fw-bold ud-counter" data-target="148">0</div>
                  </div>
                </div>
                <div class="col-4">
                  <div class="rounded-3 p-3 text-white bg-danger">
                    <div class="small fw-semibold opacity-75">{{ __('Urgences') }}</div>
                    <div class="fs-3 fw-bold ud-counter" data-target="6">0</div>
                  </div>
                </div>
              </div>
              {{-- Liste --}}
              <div class="d-flex justify-content-between align-items-center mb-2 px-1">
                <span class="text-uppercase text-muted small fw-bold" style="letter-spacing:.06em;">{{ __('Véhicules à risque') }}</span>
              </div>
              <div class="d-flex flex-column gap-2">
                <div class="bg-white rounded-3 p-3 d-flex justify-content-between align-items-center shadow-sm border border-danger border-opacity-25">
                  <div>
                    <div class="fw-semibold small">Volvo FH16 - AA-123-BB</div>
                    <div class="text-muted" style="font-size:.75rem;">Visite technique expirée</div>
                  </div>
                  <span class="badge bg-danger bg-opacity-10 text-danger rounded-pill">Expiré</span>
                </div>
                <div class="bg-white rounded-3 p-3 d-flex justify-content-between align-items-center shadow-sm">
                  <div>
                    <div class="fw-semibold small">Renault Master - CD-456-EF</div>
                    <div class="text-muted" style="font-size:.75rem;">Assurance dans 3 jours</div>
                  </div>
                  <span class="badge bg-warning bg-opacity-10 text-warning rounded-pill">J-3</span>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

{{-- FEATURES --}}
<section class="ud-features" style="background-color: #f8f9ff;" id="features">
    <div class="container">
        <div class="row">
            <div class="col-lg-12">
                <div class="ud-section-title text-center mx-auto mb-5">
                    <span class="ud-section-tag">{{ __('Fonctionnalités') }}</span>
                    <h2>{{ __('Tout ce dont vous avez besoin pour gérer votre flotte') }}</h2>
                </div>
            </div>
        </div>
        <div class="row g-4">
            @php
                $features = [
                    ['icon' => 'lni-grid-alt',    'color' => '#1d4ed8', 'delay' => '.1s', 'title' => __('Tableau de bord centralisé'),
                     'desc' => __("Vue d'ensemble de toute votre flotte : statuts, échéances et alertes en un coup d'œil.")],
                    ['icon' => 'lni-users',       'color' => '#1d4ed8', 'delay' => '.2s', 'title' => __('Gestion des rôles'),
                     'desc' => __('Attribuez des accès admin, gestionnaire ou lecteur à chaque membre de votre équipe.')],
                    ['icon' => 'lni-bar-chart',   'color' => '#1d4ed8', 'delay' => '.3s', 'title' => __('Rapports automatisés'),
                     'desc' => __('Rapports hebdomadaires PDF envoyés par email. Exportez aussi en CSV pour votre comptabilité.')],
                    ['icon' => 'lni-alarm',       'color' => '#1d4ed8', 'delay' => '.4s', 'title' => __('Alertes groupées'),
                     'desc' => __("Recevez une seule notification consolidée pour l'ensemble de vos véhicules chaque matin.")],
                    ['icon' => 'lni-code',        'color' => '#1d4ed8', 'delay' => '.5s', 'title' => __('API REST & webhooks'),
                     'desc' => __('Intégrez Autosûr à votre ERP ou système métier via notre API documentée.')],
                    ['icon' => 'lni-support',     'color' => '#1d4ed8', 'delay' => '.6s', 'title' => __('Accompagnement dédié'),
                     'desc' => __("Un expert Autosûr vous accompagne à la prise en main et reste disponible par téléphone.")],
                ];
            @endphp
            @foreach($features as $f)
            <div class="col-xl-4 col-lg-4 col-md-6">
                <div class="ud-single-feature h-100 wow fadeInUp" data-wow-delay="{{ $f['delay'] }}">
                    <div class="ud-feature-icon">
                        <i class="lni {{ $f['icon'] }}" style="color:{{ $f['color'] }};"></i>
                    </div>
                    <div class="ud-feature-content">
                        <h3 class="ud-feature-title">{{ $f['title'] }}</h3>
                        <p class="ud-feature-desc">{{ $f['desc'] }}</p>
                    </div>
                </div>
            </div>
            @endforeach
        </div>
    </div>
</section>

{{-- POUR QUI --}}
<section class="ud-about" id="whois" style="background-color: #ffffff;">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="ud-about-content text-center mx-auto mb-5 wow fadeInUp" data-wow-delay=".1s">
                    <span class="ud-section-tag">{{ __('Pour qui ?') }}</span>
                    <h2 class="mb-3">{{ __('La solution fleet pour chaque organisation') }}</h2>
                    <p>{{ __("Que vous gériez 5 ou 500 véhicules, Autosûr s'adapte. Transporteurs routiers, sociétés de taxi, administrations, flottes corporate — notre moteur tourne pour vous.") }}</p>
                </div>
            </div>
        </div>
        
        <div class="row justify-content-center g-4">
            @php
                $profiles = [
                    ['icon' => 'lni-car-alt',  'delay' => '.2s', 'title' => __('Transporteurs routiers'), 'desc' => __("Gérez les documents d'une flotte de camions ou bus depuis un back-office unique.")],
                    ['icon' => 'lni-taxi',     'delay' => '.3s', 'title' => __('Opérateurs de taxi/VTC'), 'desc' => __('Suivez les visites techniques, assurances et licences de chaque chauffeur.')],
                    ['icon' => 'lni-apartment','delay' => '.4s', 'title' => __('Entreprises & admin.'), 'desc' => __('Centralisez votre parc de véhicules de service avec contrôle des accès.')],
                    ['icon' => 'lni-shop',     'delay' => '.5s', 'title' => __('Concessionnaires'), 'desc' => __("Gérez votre stock de véhicules neufs et d'occasion avec alertes d'échéances.")],
                ];
            @endphp
            @foreach($profiles as $p)
            <div class="col-xl-3 col-lg-4 col-md-6">
                <div class="ud-single-feature h-100 wow fadeInUp" data-wow-delay="{{ $p['delay'] }}" style="padding: 30px 24px;">
                    <div class="ud-feature-icon" style="width: 50px; height: 50px; margin-bottom: 20px;">
                        <i class="lni {{ $p['icon'] }}" style="color: #1d4ed8; font-size: 24px;"></i>
                    </div>
                    <div class="ud-feature-content">
                        <h3 class="ud-feature-title" style="font-size: 16px;">{{ $p['title'] }}</h3>
                        <p class="ud-feature-desc" style="font-size: 14px;">{{ $p['desc'] }}</p>
                    </div>
                </div>
            </div>
            @endforeach
        </div>
        <div class="row">
            <div class="col-12 text-center mt-5 wow fadeInUp" data-wow-delay=".6s">
                <a href="{{ route('public.contact') }}" class="ud-main-btn">{{ __('Demander une démo') }}</a>
            </div>
        </div>
    </div>
</section>

{{-- CTA --}}
<section class="ud-cta">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-7">
                <div class="ud-cta-content wow fadeInUp" data-wow-delay=".2s">
                    <h2 class="ud-cta-title">{{ __('Prêt à centraliser votre flotte ?') }}</h2>
                    <p class="ud-cta-desc">{{ __("Contactez notre équipe pour une démo personnalisée ou créez votre espace dès maintenant.") }}</p>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="ud-cta-btn wow fadeInUp" data-wow-delay=".2s">
                    <a class="ud-main-btn ud-white-btn w-100" href="{{ $primaryCtaHref }}" style="max-width: 300px;">{{ $primaryCtaLabel }}</a>
                    <a class="ud-main-btn ud-link-btn w-100" href="{{ route('public.contact') }}" style="max-width: 300px;">
                        {{ __('Demander une démo') }} <i class="lni lni-arrow-right ms-1"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
