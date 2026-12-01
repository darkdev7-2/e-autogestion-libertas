@extends('layouts.public')

@section('title', __('Services aux particuliers — Solutions Autosûr'))
@section('meta_description', __('Autosûr simplifie la vie des propriétaires de véhicules : rappels automatiques, coffre-fort numérique sécurisé et paiements en ligne pour chaque conducteur béninois.'))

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
              <li class="breadcrumb-item active text-white fw-bold">{{ __('Particuliers') }}</li>
            </ol>
          </nav>
          <h1 class="ud-hero-title" style="font-size: 42px;">
            {{ __('Concentrez-vous sur la route,') }}<br>
            <span>{{ __('pas sur la paperasse.') }}</span>
          </h1>
          <p class="ud-hero-desc">
            {{ __('Autosûr gère votre administration véhicule de A à Z : rappels, documents, paiements. Tout est automatisé, sécurisé et accessible depuis votre téléphone.') }}
          </p>
          <ul class="ud-hero-buttons">
            <li><a href="{{ $primaryCtaHref }}" class="ud-main-btn ud-white-btn">{{ $primaryCtaLabel }}</a></li>
            <li>
              <a href="{{ route('public.tarifs') }}" class="ud-main-btn ud-link-btn">
                {{ __('Voir les formules') }} <i class="lni lni-arrow-right ms-1"></i>
              </a>
            </li>
          </ul>
        </div>
      </div>

      {{-- DROITE : Dashboard mockup (Particulier) --}}
      <div class="col-lg-6 wow fadeInUp" data-wow-delay=".3s">
        <div class="ud-hero-image">
          <div class="card border-0 shadow-lg rounded-4 overflow-hidden">
            {{-- Barre navigateur --}}
            <div class="bg-dark px-3 py-2 d-flex align-items-center gap-2" style="border-bottom:1px solid rgba(255,255,255,.05);">
              <span class="rounded-circle bg-danger" style="width:10px;height:10px;display:inline-block;"></span>
              <span class="rounded-circle bg-warning" style="width:10px;height:10px;display:inline-block;"></span>
              <span class="rounded-circle bg-success" style="width:10px;height:10px;display:inline-block;"></span>
              <span class="text-secondary small ms-2">myautosur.bj/dashboard</span>
            </div>
            {{-- Contenu dashboard --}}
            <div class="bg-light p-4">
              {{-- Véhicules --}}
              <div class="d-flex justify-content-between align-items-center mb-3">
                <span class="text-uppercase text-muted small fw-bold" style="letter-spacing:.06em;">{{ __('Mes Véhicules') }}</span>
              </div>
              <div class="row g-3 mb-4">
                <div class="col-6">
                  <div class="bg-white rounded-3 p-3 shadow-sm border border-light">
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <i class="lni lni-car-alt text-primary fs-4"></i>
                        <span class="fw-bold small">Toyota Corolla</span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="badge bg-success bg-opacity-10 text-success rounded-pill" style="font-size: 0.7rem;">En règle</span>
                        <span class="text-muted" style="font-size: 0.7rem;">2 docs</span>
                    </div>
                  </div>
                </div>
                <div class="col-6">
                  <div class="bg-white rounded-3 p-3 shadow-sm border border-danger border-opacity-25">
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <i class="lni lni-car-alt text-primary fs-4"></i>
                        <span class="fw-bold small">Honda CR-V</span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="badge bg-danger bg-opacity-10 text-danger rounded-pill" style="font-size: 0.7rem;">Action requise</span>
                    </div>
                  </div>
                </div>
              </div>
              {{-- Prochains rappels --}}
              <div class="d-flex justify-content-between align-items-center mb-2 px-1">
                <span class="text-uppercase text-muted small fw-bold" style="letter-spacing:.06em;">{{ __('Prochains rappels') }}</span>
              </div>
              <div class="d-flex flex-column gap-2">
                <div class="bg-white rounded-3 p-3 d-flex justify-content-between align-items-center shadow-sm">
                  <div>
                    <div class="fw-semibold small">Visite technique · Honda CR-V</div>
                    <div class="text-muted" style="font-size:.75rem;">Échéance le 12 Juin 2026</div>
                  </div>
                  <span class="badge bg-warning bg-opacity-10 text-warning rounded-pill">J-21</span>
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
                    <h2>{{ __('Tout pour gérer vos véhicules simplement') }}</h2>
                </div>
            </div>
        </div>
        <div class="row g-4">
            @php
                $features = [
                    ['icon' => 'lni-dashboard',   'color' => '#1d4ed8', 'delay' => '.1s', 'title' => __('Tableau de bord personnel'),
                     'desc' => __("Tous vos véhicules et documents en un seul regard. Statuts en temps réel, prochaines échéances.")],
                    ['icon' => 'lni-alarm',       'color' => '#1d4ed8', 'delay' => '.2s', 'title' => __('Rappels automatiques'),
                     'desc' => __('Alertes par SMS, email et WhatsApp à J-30, J-7 et J-1. Ne manquez plus jamais un renouvellement.')],
                    ['icon' => 'lni-lock',        'color' => '#1d4ed8', 'delay' => '.3s', 'title' => __('Coffre-fort sécurisé'),
                     'desc' => __("Vos cartes grises, attestations et visites techniques stockées en toute sécurité, accessibles partout.")],
                    ['icon' => 'lni-credit-cards','color' => '#1d4ed8', 'delay' => '.4s', 'title' => __('Paiements en ligne'),
                     'desc' => __('Payez directement via FedaPay avec MTN Mobile Money, Moov Money ou carte bancaire. Historique et reçus inclus.')],
                    ['icon' => 'lni-mobile',      'color' => '#1d4ed8', 'delay' => '.5s', 'title' => __('Accès mobile'),
                     'desc' => __("Interface responsive optimisée pour smartphone. Accédez à vos documents depuis n'importe où.")],
                    ['icon' => 'lni-support',     'color' => '#1d4ed8', 'delay' => '.6s', 'title' => __('Support réactif'),
                     'desc' => __("Un ticket, une réponse sous 24h. Notre équipe béninoise vous accompagne à chaque étape.")],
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

{{-- COMMENT ÇA MARCHE --}}
<section class="ud-about" id="how" style="background-color: #ffffff;">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="ud-about-content text-center mx-auto mb-5 wow fadeInUp" data-wow-delay=".1s">
                    <span class="ud-section-tag">{{ __('Simple & rapide') }}</span>
                    <h2 class="mb-3">{{ __('Prêt en 3 minutes') }}</h2>
                    <p>{{ __("Inscrivez-vous, ajoutez votre véhicule et téléchargez vos documents. Autosûr s'occupe du reste : calcul des échéances, envoi des rappels, statuts en temps réel.") }}</p>
                </div>
            </div>
        </div>
        
        <div class="row justify-content-center g-4">
            @php
                $steps = [
                    ['num' => '01', 'delay' => '.2s', 'title' => __('Créez votre compte'), 'desc' => __("Inscription gratuite en 2 minutes. Aucune carte bancaire requise.")],
                    ['num' => '02', 'delay' => '.3s', 'title' => __('Ajoutez votre véhicule'), 'desc' => __("Renseignez votre plaque d'immatriculation et les infos de base.")],
                    ['num' => '03', 'delay' => '.4s', 'title' => __('Chargez vos documents'), 'desc' => __("Téléversez vos PDF ou photos. Autosûr calcule vos échéances.")],
                    ['num' => '04', 'delay' => '.5s', 'title' => __('Recevez vos alertes'), 'desc' => __("Les rappels arrivent au bon moment, sans aucune action de votre part.")],
                ];
            @endphp
            @foreach($steps as $step)
            <div class="col-xl-3 col-lg-3 col-md-6">
                <div class="card border-0 h-100 text-center wow fadeInUp" data-wow-delay="{{ $step['delay'] }}" style="padding: 30px 20px; border-radius: 12px; background: #fff; box-shadow: 0 4px 15px rgba(0,0,0,0.05); transition: transform 0.3s ease;">
                    <div class="mx-auto mb-3 d-flex align-items-center justify-content-center fw-bold" style="width: 50px; height: 50px; border-radius: 50%; background: var(--primary-color); color: #fff; font-size: 16px;">
                        {{ $step['num'] }}
                    </div>
                    <h4 class="mb-2" style="font-size: 18px; color: var(--heading-color);">{{ $step['title'] }}</h4>
                    <p class="text-muted mb-0" style="font-size: 14px;">{{ $step['desc'] }}</p>
                </div>
            </div>
            @endforeach
        </div>
        
        <div class="row">
            <div class="col-12 text-center mt-5 wow fadeInUp" data-wow-delay=".6s">
                <a href="{{ $primaryCtaHref }}" class="ud-main-btn">{{ $primaryCtaLabel }}</a>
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
                    <h2 class="ud-cta-title">{{ __('Gérez vos véhicules sereinement') }}</h2>
                    <p class="ud-cta-desc">{{ __("Rejoignez des centaines de propriétaires béninois qui font confiance à Autosûr pour ne jamais être hors délai.") }}</p>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="ud-cta-btn wow fadeInUp" data-wow-delay=".2s">
                    <a class="ud-main-btn ud-white-btn w-100" href="{{ $primaryCtaHref }}" style="max-width: 300px;">{{ $primaryCtaLabel }}</a>
                    <a class="ud-main-btn ud-link-btn w-100" href="{{ route('public.tarifs') }}" style="max-width: 300px;">
                        {{ __('Voir les formules') }} <i class="lni lni-arrow-right ms-1"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
