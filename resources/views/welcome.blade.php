@extends('layouts.public')

@section('title', __('Gestion simplifiée des véhicules au Bénin'))
@section('meta_description', __('Autosûr — la plateforme de référence pour gérer vos documents automobiles, assurances et échéances au Bénin. Rappels automatiques, coffre-fort numérique et paiements en ligne.'))

@section('content')
@php
    $primaryCtaHref = auth()->check() ? route('dashboard') : route('client.register');
    $primaryCtaLabel = auth()->check() ? __('Accéder à mon espace') : __('Créer mon espace');
    $publicVisitRequestHref = route('public.technical-visit');
@endphp

<section class="ud-hero" id="home">
    <div class="container">
        <div class="row align-items-center g-5">
            <div class="col-lg-6 wow fadeInUp" data-wow-delay=".1s">
                <div class="ud-hero-content">
                    <span class="public-kicker mb-4">{{ __('Particulier-first') }}</span>
                    <h1 class="ud-hero-title">
                        {{ __('Vos véhicules,') }}<br>
                        <span>{{ __('toujours en règle.') }}</span>
                    </h1>
                    <p class="ud-hero-desc public-lead">
                        {{ __("Assurance, visite technique, TVM : Autosûr vous aide d'abord à rester conforme sans charge mentale, avec un seul espace pour vos véhicules, vos documents et vos rappels.") }}
                    </p>
                    <div class="public-pill-row my-4">
                        <span class="public-pill"><i class="lni lni-checkmark-circle"></i>{{ __('Démarrage gratuit') }}</span>
                        <span class="public-pill"><i class="lni lni-lock"></i>{{ __('Documents sécurisés') }}</span>
                        <span class="public-pill"><i class="lni lni-alarm"></i>{{ __('Rappels automatiques') }}</span>
                    </div>
                    <ul class="ud-hero-buttons">
                        <li><a href="{{ $primaryCtaHref }}" class="ud-main-btn ud-white-btn">{{ $primaryCtaLabel }}</a></li>
                        <li><a href="#how-it-works" class="ud-main-btn ud-link-btn">{{ __('Comment ça marche ?') }} <i class="lni lni-arrow-right"></i></a></li>
                    </ul>
                    <p class="text-white text-opacity-75 mt-4 mb-0">
                        {{ __('Vous gérez une flotte ou une équipe ?') }}
                        <a href="{{ route('public.solutions.fleet') }}" class="text-white fw-semibold text-decoration-underline">{{ __('Découvrez le parcours entreprises') }}</a>
                    </p>
                </div>
            </div>
            <div class="col-lg-6 wow fadeInUp" data-wow-delay=".2s">
                @php
                    $heroStats = [
                        ['label' => __('Véhicules'), 'value' => '3'],
                        ['label' => __('Documents'), 'value' => '12'],
                        ['label' => __('Alertes'), 'value' => '2'],
                    ];
                    $heroDeadlines = [
                        ['type' => __('Assurance'), 'vehicle' => 'Toyota Corolla', 'date' => __('Expire dans 7 jours'), 'tone' => 'danger', 'status' => __('Urgent')],
                        ['type' => __('Visite technique'), 'vehicle' => 'Honda CR-V', 'date' => __('Expire dans 28 jours'), 'tone' => 'warning', 'status' => __('Bientôt')],
                    ];
                @endphp
                <div class="ud-hero-image public-hero-stage">
                    <div class="public-hero-shot public-hero-shot--main">
                        <div class="public-hero-shot-bar">
                            <span class="public-hero-shot-title">{{ __('Tableau de bord') }}</span>
                            <span class="public-hero-shot-status">{{ __('2 urgences') }}</span>
                        </div>
                        <div class="public-hero-shot-body">
                            <div class="public-hero-statline">
                                @foreach ($heroStats as $stat)
                                    <div class="public-hero-stat">
                                        <span>{{ $stat['label'] }}</span>
                                        <strong>{{ $stat['value'] }}</strong>
                                    </div>
                                @endforeach
                            </div>
                            <div class="public-hero-shot-section">
                                <div class="public-hero-shot-head">
                                    <span class="public-hero-section-label">{{ __('Prochaines échéances') }}</span>
                                    <em>{{ __('Voir tout') }}</em>
                                </div>
                                <div class="public-hero-deadline-list">
                                    @foreach ($heroDeadlines as $deadline)
                                        <div class="public-hero-deadline public-hero-deadline--{{ $deadline['tone'] }}">
                                            <div>
                                                <strong>{{ $deadline['type'] }} · {{ $deadline['vehicle'] }}</strong>
                                                <span>{{ $deadline['date'] }}</span>
                                            </div>
                                            <em>{{ $deadline['status'] }}</em>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="public-hero-shot public-hero-shot--detail">
                        <div class="public-hero-shot-bar">
                            <span class="public-hero-shot-title">{{ __('Document retrouvé') }}</span>
                        </div>
                        <div class="public-hero-shot-body">
                            <div class="public-hero-document-card">
                                <div class="public-hero-document-icon">
                                    <i class="lni lni-files"></i>
                                </div>
                                <div>
                                    <strong>{{ __('Assurance · Toyota Corolla') }}</strong>
                                    <span>{{ __('Valide jusqu’au 18 juin 2026') }}</span>
                                </div>
                            </div>
                            <div class="public-hero-document-meta">
                                <span>{{ __('Rappel J-7 programmé') }}</span>
                                <span>{{ __('Téléchargement sécurisé') }}</span>
                            </div>
                        </div>
                    </div>
                    <div class="public-hero-callout">
                        <strong>{{ __('Retrouvez vos pièces, voyez les urgences.') }}</strong>
                        <span>{{ __('Une seule vue pour savoir quoi faire ensuite.') }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="ud-about" id="how-it-works">
    <div class="container">
        <div class="ud-about-wrapper wow fadeInUp" data-wow-delay=".1s">
            <div class="row g-5 align-items-start">
                <div class="col-lg-4">
                    <div class="ud-about-content wow fadeInUp" data-wow-delay=".1s">
                        <span class="public-kicker mb-3">{{ __('Comment ça marche') }}</span>
                        <h2 class="mb-3">{{ __('Trois étapes pour démarrer, puis suivre l’essentiel sans effort') }}</h2>
                        <p class="public-lead mb-0">{{ __("Créez votre espace, ajoutez vos véhicules, puis laissez AutoSûr vous montrer quoi renouveler et quand agir.") }}</p>
                    </div>
                </div>
                <div class="col-lg-8">
                    @php
                        $steps = [
                            ['number' => '01', 'title' => __('Créez votre compte'), 'description' => __('Votre espace est prêt en quelques minutes.')],
                            ['number' => '02', 'title' => __('Ajoutez vos véhicules et vos pièces'), 'description' => __('Toutes les dates utiles restent dans une seule vue.')],
                            ['number' => '03', 'title' => __('Recevez vos rappels'), 'description' => __('Vous voyez quoi renouveler avant l’urgence.')],
                        ];
                    @endphp
                    <div class="public-step-flow wow fadeInUp" data-wow-delay=".2s">
                        @foreach ($steps as $step)
                            <article class="public-step-item">
                                <span class="public-step-index">{{ $step['number'] }}</span>
                                <h3>{{ $step['title'] }}</h3>
                                <p>{{ $step['description'] }}</p>
                            </article>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="ud-features" id="why-autosur">
    <div class="container">
        <div class="row g-4 align-items-center">
            <div class="col-lg-5 wow fadeInUp" data-wow-delay=".1s">
                <span class="public-kicker mb-3">{{ __('Pourquoi AutoSûr') }}</span>
                <h2 class="mb-3">{{ __('Un outil conçu pour le terrain, pas une vitrine de plus') }}</h2>
                <p class="text-muted mb-3">{{ __("Entre l'assurance, la visite technique, la TVM et les pièces à retrouver au bon moment, la conformité automobile se casse vite dès qu'elle est suivie sur plusieurs canaux.") }}</p>
                <div class="public-editorial-note">
                    <p class="text-muted">{{ __('Autosûr réunit tout dans un seul espace : ce qui est valide, ce qui approche, ce qui manque et ce qui a déjà été envoyé.') }}</p>
                </div>
            </div>
            <div class="col-lg-7">
                <div class="row g-4">
                    @php
                        $pillars = [
                            ['title' => __('Lisibilité immédiate'), 'description' => __('Les échéances à risque remontent sans noyer le reste de vos véhicules.'), 'icon' => 'lni-eye'],
                            ['title' => __('Documents retrouvables'), 'description' => __('Vos pièces restent accessibles sans repartir entre WhatsApp, emails et classeurs.'), 'icon' => 'lni-lock'],
                            ['title' => __('Rappels utiles'), 'description' => __('Les alertes arrivent au bon moment et disparaissent quand le document a été renouvelé.'), 'icon' => 'lni-alarm'],
                            ['title' => __('Évolutif'), 'description' => __('Le même socle sert au particulier, puis peut s’étendre à une flotte ou une équipe.'), 'icon' => 'lni-users'],
                        ];
                    @endphp
                    @foreach ($pillars as $pillar)
                        <div class="col-md-6 wow fadeInUp" data-wow-delay=".{{ $loop->iteration + 1 }}s">
                            <div class="public-story-card">
                                <div class="ud-feature-icon mb-3">
                                    <i class="lni {{ $pillar['icon'] }}"></i>
                                </div>
                                <h3 class="mb-2" style="font-size: 1.15rem;">{{ $pillar['title'] }}</h3>
                                <p>{{ $pillar['description'] }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</section>

<section class="ud-pricing" id="pathways">
    <div class="container">
        <div class="public-pathways-shell">
            <div class="row g-5 align-items-start">
                <div class="col-lg-4">
                    <span class="public-kicker mb-3">{{ __('Choisissez votre parcours') }}</span>
                    <h2 class="mb-3">{{ __('Un parcours pour démarrer seul, une voie dédiée quand la flotte arrive') }}</h2>
                    <p class="public-lead mb-0">{{ __("AutoSûr accompagne d'abord le particulier. Quand plusieurs véhicules ou plusieurs responsables entrent en jeu, un parcours dédié prend le relais.") }}</p>
                </div>
                <div class="col-lg-8">
                    <div class="public-pathways-stage">
                        <article class="public-pathway public-pathway--primary">
                            <div class="public-pathway-rank">01</div>
                            <div class="public-pathway-copy">
                                <span class="public-pathway-label">{{ __('Particuliers') }}</span>
                                <h3>{{ __('Créez votre espace, retrouvez vos pièces, recevez vos rappels.') }}</h3>
                                <p>{{ __("Tout reste au même endroit pour savoir quoi renouveler et quand agir.") }}</p>
                            </div>
                            <div class="public-pathway-side">
                                <div class="public-pathway-actions">
                                    <a href="{{ $primaryCtaHref }}" class="ud-main-btn ud-base-btn">{{ $primaryCtaLabel }}</a>
                                    <a href="{{ route('public.solutions.particuliers') }}" class="ud-main-btn ud-link-btn">{{ __('Voir le parcours particulier') }} <i class="lni lni-arrow-right ms-1"></i></a>
                                </div>
                                <div class="public-pathway-benefits">{{ __('Démarrage gratuit') }} <span>&middot;</span> {{ __('Vue unique') }} <span>&middot;</span> {{ __('Rappels utiles') }}</div>
                            </div>
                        </article>
                        <a href="{{ route('public.solutions.fleet') }}" class="public-pathway public-pathway--secondary">
                            <div class="public-pathway-rank">02</div>
                            <div class="public-pathway-copy">
                                <span class="public-pathway-label">{{ __('Entreprises & flottes') }}</span>
                                <h3>{{ __('Suivez plusieurs véhicules, plusieurs échéances, plusieurs responsables.') }}</h3>
                                <p>{{ __('Quand la coordination devient le sujet principal, le parcours flotte prend le relais.') }}</p>
                                <span class="public-pathway-arrow" aria-hidden="true">&rarr;</span>
                            </div>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="ud-about" id="technical-help">
    <div class="container">
        <div class="public-section-shell">
            <div class="row g-4 align-items-center">
                <div class="col-lg-6">
                    <span class="public-kicker mb-3">{{ __('Besoin ponctuel') }}</span>
                    <h2 class="mb-3">{{ __('Vous ne voulez pas forcément un compte, mais vous voulez de l’aide pour votre visite technique') }}</h2>
                    <p class="public-lead mb-3">{{ __('AutoSûr peut aussi vous aider de manière plus directe : vous indiquez le jour souhaité, l’heure, puis la manière dont vous voulez être accompagné.') }}</p>
                    <p class="text-muted mb-0">{{ __('Le créneau envoyé reste une préférence. Notre équipe vous rappelle ensuite pour confirmer l’organisation, le lieu et le mode de prise en charge du véhicule.') }}</p>
                </div>
                <div class="col-lg-6">
                    <div class="row g-3">
                        <div class="col-12">
                            <div class="public-story-card public-story-card--tinted">
                                <h3 class="mb-2">{{ __('Choisissez votre créneau souhaité') }}</h3>
                                <p>{{ __('Vous proposez un jour et une heure. AutoSûr confirme ensuite le rendez-vous avec vous avant déplacement.') }}</p>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="public-story-card">
                                <h3 class="mb-2">{{ __('Je dépose le véhicule') }}</h3>
                                <p>{{ __('Vous venez directement au rendez-vous avec votre voiture.') }}</p>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="public-story-card">
                                <h3 class="mb-2">{{ __('AutoSûr récupère') }}</h3>
                                <p>{{ __('Si la logistique le permet, nous organisons une récupération du véhicule.') }}</p>
                            </div>
                        </div>
                        <div class="col-12 d-flex flex-wrap gap-3 pt-2">
                            <a href="{{ $publicVisitRequestHref }}" class="ud-main-btn ud-base-btn">{{ __('Demander une aide visite technique') }}</a>
                            <a href="{{ route('public.contact') }}" class="ud-main-btn ud-link-btn">{{ __('Parler à l’équipe') }} <i class="lni lni-arrow-right ms-1"></i></a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="ud-cta">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-7">
                <div class="ud-cta-content wow fadeInUp" data-wow-delay=".1s">
                    <h2 class="ud-cta-title">{{ __('Prêt à arrêter les oublis et les recherches de dernière minute ?') }}</h2>
                    <p class="ud-cta-desc">{{ __("Commencez avec vos véhicules personnels, puis gardez la possibilité d'évoluer vers un usage plus structuré si vos besoins grandissent.") }}</p>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="ud-cta-btn wow fadeInUp" data-wow-delay=".2s">
                    <a class="ud-main-btn ud-white-btn" href="{{ $primaryCtaHref }}">{{ $primaryCtaLabel }}</a>
                    <a class="ud-main-btn ud-link-btn" href="{{ route('public.tarifs') }}">
                        {{ __('Voir les tarifs') }} <i class="lni lni-arrow-right ms-1"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

@endsection
