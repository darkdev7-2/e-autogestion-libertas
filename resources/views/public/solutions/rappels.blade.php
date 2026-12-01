@extends('layouts.public')

@section('title', __('Rappels automatiques — Solutions Autosûr'))
@section('meta_description', __('Ne manquez plus jamais une échéance automobile. Autosûr envoie des alertes J-30, J-7 et J-1 par SMS, email et WhatsApp selon vos préférences.'))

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
              <li class="breadcrumb-item active text-white fw-bold">{{ __('Rappels automatiques') }}</li>
            </ol>
          </nav>
          <h1 class="ud-hero-title" style="font-size: 42px;">
            {{ __('Ne manquez plus') }}<br>
            <span>{{ __('jamais une échéance.') }}</span>
          </h1>
          <p class="ud-hero-desc">
            {{ __("Le moteur de rappels Autosûr calcule, planifie et envoie vos alertes sur les bons canaux, au bon moment. Automatiquement, sans aucune action de votre part.") }}
          </p>
          <ul class="ud-hero-buttons">
            <li><a href="{{ $primaryCtaHref }}" class="ud-main-btn ud-white-btn">{{ $primaryCtaLabel }}</a></li>
            <li>
              <a href="{{ route('public.solutions') }}" class="ud-main-btn ud-link-btn">
                {{ __('Toutes les solutions') }} <i class="lni lni-arrow-right ms-1"></i>
              </a>
            </li>
          </ul>
        </div>
      </div>

      {{-- DROITE : Dashboard mockup (Phone notifications) --}}
      <div class="col-lg-6 wow fadeInUp" data-wow-delay=".3s">
        <div class="ud-hero-image d-flex justify-content-center">
            <div class="card border-0 shadow-lg rounded-4 overflow-hidden" style="width: 320px; border: 8px solid #1e293b !important; border-radius: 30px !important;">
                <div class="bg-dark p-3 text-white text-center" style="border-bottom:1px solid rgba(255,255,255,.1);">
                    <div class="d-flex justify-content-between align-items-center mb-2" style="font-size: 12px; opacity: 0.8;">
                        <span>09:41</span>
                        <div class="d-flex gap-1">
                            <i class="lni lni-signal"></i>
                            <i class="lni lni-wifi"></i>
                            <i class="lni lni-battery"></i>
                        </div>
                    </div>
                    <h6 class="mb-0 text-white" style="font-size: 14px;">{{ __('Notifications') }}</h6>
                </div>
                <div class="bg-light p-3" style="min-height: 380px;">
                    <!-- Notification WhatsApp -->
                    <div class="bg-white rounded-3 p-3 shadow-sm mb-3 position-relative">
                        <div class="d-flex justify-content-between mb-2">
                            <div class="d-flex align-items-center gap-2">
                                <div class="rounded-circle bg-success d-flex align-items-center justify-content-center text-white" style="width:24px;height:24px;">
                                    <i class="lni lni-whatsapp" style="font-size:12px;"></i>
                                </div>
                                <span class="fw-bold text-dark" style="font-size:13px;">WhatsApp</span>
                            </div>
                            <span class="text-muted" style="font-size:11px;">{{ __("À l'instant") }}</span>
                        </div>
                        <p class="mb-0 text-dark" style="font-size:13px; line-height:1.5;">
                            Bonjour 👋 Votre visite technique pour le véhicule <strong>AA-123-BB</strong> expire dans <strong>7 jours</strong>. Pensez à la renouveler !
                        </p>
                    </div>
                    
                    <!-- Notification SMS -->
                    <div class="bg-white rounded-3 p-3 shadow-sm mb-3">
                        <div class="d-flex justify-content-between mb-2">
                            <div class="d-flex align-items-center gap-2">
                                <div class="rounded-circle bg-primary d-flex align-items-center justify-content-center text-white" style="width:24px;height:24px;">
                                    <i class="lni lni-mobile" style="font-size:12px;"></i>
                                </div>
                                <span class="fw-bold text-dark" style="font-size:13px;">SMS</span>
                            </div>
                            <span class="text-muted" style="font-size:11px;">Hier, 10:30</span>
                        </div>
                        <p class="mb-0 text-dark" style="font-size:13px; line-height:1.5;">
                            [Autosûr] Alerte J-30 : Renouvellement d'assurance requis pour le mois prochain. Connectez-vous sur votre espace.
                        </p>
                    </div>
                </div>
            </div>
        </div>
      </div>
    </div>
  </div>
</section>

{{-- CANAUX --}}
<section class="ud-features" style="background-color: #f8f9ff;" id="channels">
    <div class="container">
        <div class="row">
            <div class="col-lg-12">
                <div class="ud-section-title text-center mx-auto mb-5">
                    <span class="ud-section-tag">{{ __('Canaux de notification') }}</span>
                    <h2>{{ __('Le bon canal, au bon moment') }}</h2>
                    <p>{{ __("Autosûr route chaque notification vers le canal préféré du client. En cas d'échec, un fallback automatique prend le relais.") }}</p>
                </div>
            </div>
        </div>
        <div class="row justify-content-center g-4">
            @php
                $channels = [
                    ['icon' => 'lni-mobile',   'color' => '#1d4ed8', 'delay' => '.1s', 'title' => 'SMS',
                     'desc' => __('Via Twilio. Fiable et universel — fonctionne sur tout téléphone, même sans internet.')],
                    ['icon' => 'lni-envelope', 'color' => '#1d4ed8', 'delay' => '.2s', 'title' => __('Email'),
                     'desc' => __('Via SendGrid. Template HTML personnalisé avec récapitulatif des documents concernés.')],
                    ['icon' => 'lni-whatsapp', 'color' => '#1d4ed8', 'delay' => '.3s', 'title' => 'WhatsApp',
                     'desc' => __("Via Meta Business API. Le canal préféré des béninois — messages riches et accusés de lecture.")],
                ];
            @endphp
            @foreach($channels as $c)
            <div class="col-lg-4 col-md-6">
                <div class="ud-single-feature h-100 wow fadeInUp" data-wow-delay="{{ $c['delay'] }}">
                    <div class="ud-feature-icon">
                        <i class="lni {{ $c['icon'] }}" style="color:{{ $c['color'] }};"></i>
                    </div>
                    <div class="ud-feature-content">
                        <h3 class="ud-feature-title">{{ $c['title'] }}</h3>
                        <p class="ud-feature-desc">{{ $c['desc'] }}</p>
                    </div>
                </div>
            </div>
            @endforeach
        </div>
    </div>
</section>

{{-- CALENDRIER (STEP CARDS) --}}
<section class="ud-about" id="calendar" style="background-color: #ffffff;">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="ud-about-content text-center mx-auto mb-5 wow fadeInUp" data-wow-delay=".1s">
                    <span class="ud-section-tag">{{ __('Calendrier de rappels') }}</span>
                    <h2 class="mb-3">{{ __('Des alertes planifiées et pertinentes') }}</h2>
                    <p>{{ __("Le moteur de rappels suit un calendrier précis, configurable, pour que vous soyez informé bien avant l'expiration de chaque document.") }}</p>
                </div>
            </div>
        </div>
        
        <div class="row g-4">
            @php
                $timeline = [
                    ['day' => 'J-30', 'delay' => '.1s', 'icon' => 'lni-calendar', 'label' => __('Première alerte'),
                     'desc' => __("Premier rappel pour vous donner le temps d'organiser le renouvellement.")],
                    ['day' => 'J-7',  'delay' => '.2s', 'icon' => 'lni-warning', 'label' => __('Rappel urgent'),
                     'desc' => __("Rappel de confirmation si aucune action n'a encore été effectuée.")],
                    ['day' => 'J-1',  'delay' => '.3s', 'icon' => 'lni-alarm', 'label' => __('Alerte critique'),
                     'desc' => __("Dernier rappel avant l'expiration. Tous les canaux actifs sont sollicités.")],
                    ['day' => 'Jour J','delay' => '.4s', 'icon' => 'lni-ban', 'label' => __('Expiration'),
                     'desc' => __("Notification du statut expiré. Relance optionnelle configurable.")],
                ];
            @endphp
            @foreach($timeline as $index => $t)
            <div class="col-xl-3 col-lg-3 col-md-6">
                <div class="card border-0 h-100 text-center wow fadeInUp" data-wow-delay="{{ $t['delay'] }}" style="padding: 30px 20px; border-radius: 12px; background: #fff; box-shadow: 0 4px 15px rgba(0,0,0,0.05); transition: transform 0.3s ease;">
                    <div class="mx-auto mb-3 d-flex align-items-center justify-content-center fw-bold" style="width: 50px; height: 50px; border-radius: 50%; background: var(--primary-color); color: #fff; font-size: 14px;">
                        {{ $t['day'] }}
                    </div>
                    <h4 class="mb-2" style="font-size: 18px; color: var(--heading-color);">{{ $t['label'] }}</h4>
                    <p class="text-muted mb-0" style="font-size: 14px;">{{ $t['desc'] }}</p>
                </div>
            </div>
            @endforeach
        </div>
    </div>
</section>

{{-- GARANTIES CLIENT --}}
<section class="ud-features" style="background-color: #f8f9ff;" id="garanties">
    <div class="container">
        <div class="row">
            <div class="col-lg-12">
                <div class="ud-section-title text-center mx-auto mb-5">
                    <span class="ud-section-tag">{{ __('Vos garanties') }}</span>
                    <h2>{{ __('Un service pensé pour votre tranquillité') }}</h2>
                </div>
            </div>
        </div>
        <div class="row g-4">
            @php
                $guarantees = [
                    ['icon' => 'lni-shield',     'delay' => '.1s', 'title' => __('Zéro spam garanti'),
                     'desc' => __("Vous gardez le contrôle total. Vous pouvez configurer ou désactiver vos alertes à tout moment depuis votre espace.")],
                    ['icon' => 'lni-reload',     'delay' => '.2s', 'title' => __('Mise à jour intelligente'),
                     'desc' => __("Dès que vous mettez à jour un document, le système le détecte et annule instantanément les rappels obsolètes.")],
                    ['icon' => 'lni-protection', 'delay' => '.3s', 'title' => __('Fiabilité absolue'),
                     'desc' => __("Notre infrastructure garantit la bonne livraison de vos alertes. Si un SMS échoue, un email prend le relais.")],
                    ['icon' => 'lni-dashboard',  'delay' => '.4s', 'title' => __('Historique transparent'),
                     'desc' => __("Retrouvez la trace complète de toutes les alertes envoyées pour chaque véhicule, directement dans votre tableau de bord.")],
                ];
            @endphp
            @foreach($guarantees as $g)
            <div class="col-lg-3 col-md-6">
                <div class="ud-single-feature h-100 wow fadeInUp" data-wow-delay="{{ $g['delay'] }}" style="padding: 30px;">
                    <div class="ud-feature-icon" style="width: 50px; height: 50px; line-height: 50px;">
                        <i class="lni {{ $g['icon'] }}" style="color:#1d4ed8; font-size: 24px;"></i>
                    </div>
                    <div class="ud-feature-content">
                        <h3 class="ud-feature-title" style="font-size: 18px;">{{ $g['title'] }}</h3>
                        <p class="ud-feature-desc" style="font-size: 14px;">{{ $g['desc'] }}</p>
                    </div>
                </div>
            </div>
            @endforeach
        </div>
    </div>
</section>

{{-- CTA --}}
<section class="ud-cta">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-7">
                <div class="ud-cta-content wow fadeInUp" data-wow-delay=".2s">
                    <h2 class="ud-cta-title">{{ __('Activez les rappels automatiques') }}</h2>
                    <p class="ud-cta-desc">{{ __("Créez votre espace, ajoutez vos véhicules et laissez Autosûr s'occuper de vos alertes.") }}</p>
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
