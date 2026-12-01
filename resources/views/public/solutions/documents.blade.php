@extends('layouts.public')

@section('title', __('Assurances & Documents — Solutions Autosûr'))
@section('meta_description', __("Stockez et accédez à vos documents automobiles depuis votre téléphone. Coffre-fort numérique sécurisé sur AWS S3 avec statuts d'expiration en temps réel."))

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
              <li class="breadcrumb-item active text-white fw-bold">{{ __('Assurances & Documents') }}</li>
            </ol>
          </nav>
          <h1 class="ud-hero-title" style="font-size: 42px;">
            {{ __('Votre coffre-fort') }}<br>
            <span>{{ __('numérique automobile.') }}</span>
          </h1>
          <p class="ud-hero-desc">
            {{ __("Stockez, consultez et partagez vos documents automobiles en toute sécurité. Accès instantané depuis votre téléphone, où que vous soyez au Bénin.") }}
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

      {{-- DROITE : Dashboard mockup (Documents) --}}
      <div class="col-lg-6 wow fadeInUp" data-wow-delay=".3s">
        <div class="ud-hero-image">
          <div class="card border-0 shadow-lg rounded-4 overflow-hidden">
            {{-- Barre navigateur --}}
            <div class="bg-dark px-3 py-2 d-flex align-items-center gap-2" style="border-bottom:1px solid rgba(255,255,255,.05);">
              <span class="rounded-circle bg-danger" style="width:10px;height:10px;display:inline-block;"></span>
              <span class="rounded-circle bg-warning" style="width:10px;height:10px;display:inline-block;"></span>
              <span class="rounded-circle bg-success" style="width:10px;height:10px;display:inline-block;"></span>
              <span class="text-secondary small ms-2">myautosur.bj/documents</span>
            </div>
            {{-- Contenu dashboard --}}
            <div class="bg-light p-4">
              <div class="d-flex justify-content-between align-items-center mb-3">
                <span class="text-uppercase text-muted small fw-bold" style="letter-spacing:.06em;">{{ __('Mes Documents') }}</span>
                <span class="badge bg-primary rounded-pill"><i class="lni lni-plus"></i> Ajouter</span>
              </div>
              
              <div class="d-flex flex-column gap-3">
                {{-- Doc 1 --}}
                <div class="bg-white rounded-3 p-3 shadow-sm border border-light d-flex align-items-center gap-3">
                    <div class="rounded-circle d-flex align-items-center justify-content-center bg-primary bg-opacity-10 text-primary flex-shrink-0" style="width: 40px; height: 40px;">
                        <i class="lni lni-files fs-5"></i>
                    </div>
                    <div class="flex-grow-1">
                        <div class="fw-bold small">Carte grise</div>
                        <div class="text-muted" style="font-size: 0.75rem;">Toyota Corolla - AA-123-BB</div>
                    </div>
                    <span class="badge bg-success bg-opacity-10 text-success rounded-pill px-2">Valide</span>
                </div>
                {{-- Doc 2 --}}
                <div class="bg-white rounded-3 p-3 shadow-sm border border-light d-flex align-items-center gap-3">
                    <div class="rounded-circle d-flex align-items-center justify-content-center bg-primary bg-opacity-10 text-primary flex-shrink-0" style="width: 40px; height: 40px;">
                        <i class="lni lni-shield fs-5"></i>
                    </div>
                    <div class="flex-grow-1">
                        <div class="fw-bold small">Assurance</div>
                        <div class="text-muted" style="font-size: 0.75rem;">Expire le 15 Nov 2026</div>
                    </div>
                    <span class="badge bg-success bg-opacity-10 text-success rounded-pill px-2">Valide</span>
                </div>
                {{-- Doc 3 --}}
                <div class="bg-white rounded-3 p-3 shadow-sm border border-warning border-opacity-25 d-flex align-items-center gap-3">
                    <div class="rounded-circle d-flex align-items-center justify-content-center bg-primary bg-opacity-10 text-primary flex-shrink-0" style="width: 40px; height: 40px;">
                        <i class="lni lni-checkmark fs-5"></i>
                    </div>
                    <div class="flex-grow-1">
                        <div class="fw-bold small">Visite technique</div>
                        <div class="text-muted" style="font-size: 0.75rem;">Expire dans 12 jours</div>
                    </div>
                    <span class="badge bg-warning bg-opacity-10 text-warning rounded-pill px-2">Bientôt expiré</span>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

{{-- DOCUMENTS SUPPORTÉS --}}
<section class="ud-features" style="background-color: #f8f9ff;" id="docs">
    <div class="container">
        <div class="row">
            <div class="col-lg-12">
                <div class="ud-section-title text-center mx-auto mb-5">
                    <span class="ud-section-tag">{{ __('Documents supportés') }}</span>
                    <h2>{{ __('Tous vos documents automobiles en un seul endroit') }}</h2>
                    <p>{{ __("Autosûr gère tous les documents obligatoires au Bénin. Nous calculons automatiquement leur statut.") }}</p>
                </div>
            </div>
        </div>
        <div class="row g-4">
            @php
                $docs = [
                    ['icon' => 'lni-shield',    'color' => '#1d4ed8', 'delay' => '.1s', 'title' => __('Assurance automobile'),
                     'desc' => __("L'assurance responsabilité civile est obligatoire. Autosûr vous alerte avant son expiration.")],
                    ['icon' => 'lni-checkmark', 'color' => '#1d4ed8', 'delay' => '.2s', 'title' => __('Visite technique'),
                     'desc' => __("Obligatoire pour tout véhicule utilitaire. Suivi des dates de validité et alertes avant expiration.")],
                    ['icon' => 'lni-files',     'color' => '#1d4ed8', 'delay' => '.3s', 'title' => __('Carte grise'),
                     'desc' => __("Document d'immatriculation stocké en toute sécurité. Accessible en un clic depuis votre téléphone.")],
                    ['icon' => 'lni-dollar',    'color' => '#1d4ed8', 'delay' => '.4s', 'title' => __('TVM (Taxe Véhicule)'),
                     'desc' => __("La TVM est due annuellement. Autosûr vous rappelle le calendrier de paiement.")],
                    ['icon' => 'lni-files-alt', 'color' => '#1d4ed8', 'delay' => '.5s', 'title' => __('Autres documents'),
                     'desc' => __("Permis de conduire, carte de transport, licence professionnelle — tout peut être stocké.")],
                    ['icon' => 'lni-lock',      'color' => '#1d4ed8', 'delay' => '.6s', 'title' => __('Stockage sécurisé S3'),
                     'desc' => __("Tous vos fichiers sont chiffrés (AES-256) et hébergés sur AWS S3 avec accès par URL signée.")],
                ];
            @endphp
            @foreach($docs as $d)
            <div class="col-xl-4 col-lg-4 col-md-6">
                <div class="ud-single-feature h-100 wow fadeInUp" data-wow-delay="{{ $d['delay'] }}">
                    <div class="ud-feature-icon">
                        <i class="lni {{ $d['icon'] }}" style="color:{{ $d['color'] }};"></i>
                    </div>
                    <div class="ud-feature-content">
                        <h3 class="ud-feature-title">{{ $d['title'] }}</h3>
                        <p class="ud-feature-desc">{{ $d['desc'] }}</p>
                    </div>
                </div>
            </div>
            @endforeach
        </div>
    </div>
</section>

{{-- STATUTS --}}
<section class="ud-about" id="statuts" style="background-color: #ffffff;">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="ud-about-content text-center mx-auto mb-5 wow fadeInUp" data-wow-delay=".1s">
                    <span class="ud-section-tag">{{ __('Statuts automatiques') }}</span>
                    <h2 class="mb-3">{{ __('Toujours informé du statut de vos documents') }}</h2>
                    <p>{{ __("Autosûr calcule en temps réel l'état de chaque document. Vous savez immédiatement ce qui est valide, ce qui expire bientôt et ce qui est déjà périmé.") }}</p>
                </div>
            </div>
        </div>
        
        <div class="row justify-content-center g-4">
            @php
                $statuses = [
                    ['color' => '#16a34a', 'delay' => '.2s', 'badge' => 'success', 'icon' => 'lni-checkmark-circle', 'label' => __('Valide'),
                     'desc' => __("L'échéance est encore lointaine. Aucune action requise. Conduisez l'esprit tranquille.")],
                    ['color' => '#d97706', 'delay' => '.3s', 'badge' => 'warning', 'icon' => 'lni-warning', 'label' => __('Bientôt expiré'),
                     'desc' => __("Dans la fenêtre d'alerte configurée (ex: 30 jours). Des rappels sont envoyés.")],
                    ['color' => '#dc2626', 'delay' => '.4s', 'badge' => 'danger',  'icon' => 'lni-ban', 'label' => __('Expiré'),
                     'desc' => __("Le document est périmé. Une action est requise immédiatement pour se mettre en règle.")],
                ];
            @endphp
            @foreach($statuses as $s)
            <div class="col-xl-4 col-lg-4 col-md-6">
                <div class="ud-single-feature h-100 wow fadeInUp text-center" data-wow-delay="{{ $s['delay'] }}" style="padding: 40px 24px;">
                    <div class="d-flex justify-content-center mb-4">
                        <div class="rounded-circle d-flex align-items-center justify-content-center bg-{{ $s['badge'] }} bg-opacity-10 text-{{ $s['badge'] }}" style="width: 70px; height: 70px;">
                            <i class="lni {{ $s['icon'] }} fs-2"></i>
                        </div>
                    </div>
                    <div class="ud-feature-content">
                        <span class="badge bg-{{ $s['badge'] }} text-{{ $s['badge'] }} bg-opacity-10 fw-bold mb-3 px-3 py-2" style="font-size: 14px;">{{ $s['label'] }}</span>
                        <p class="ud-feature-desc mt-2">{{ $s['desc'] }}</p>
                    </div>
                </div>
            </div>
            @endforeach
        </div>
        
        <div class="row">
            <div class="col-12 text-center mt-5 wow fadeInUp" data-wow-delay=".5s">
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
                    <h2 class="ud-cta-title">{{ __('Centralisez vos documents dès maintenant') }}</h2>
                    <p class="ud-cta-desc">{{ __("En moins de 5 minutes, votre premier document est en sécurité et vous êtes alerté avant sa prochaine expiration.") }}</p>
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
