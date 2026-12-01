@extends('layouts.public')

@section('title', __('Nos Solutions'))
@section('meta_description', __('Autosûr — une page claire pour comprendre les parcours particuliers, flotte, documents et rappels, puis choisir la bonne formule pour vos véhicules au Bénin.'))

@section('content')
@php
    $primaryCtaHref = auth()->check() ? route('dashboard') : route('client.register');
    $primaryCtaLabel = auth()->check() ? __('Accéder à mon espace') : __('Créer mon espace');

    $sections = [
        [
            'id' => 'particuliers',
            'eyebrow' => __('Parcours particuliers'),
            'title' => __('Un espace simple pour rester en règle sans penser à chaque échéance'),
            'intro' => __("Ajoutez vos véhicules, chargez vos documents, puis laissez Autosûr vous rappeler quoi faire et quand le faire."),
            'signal' => __('Vous avez besoin de retrouver une pièce vite, comprendre un statut immédiatement et savoir quoi renouveler ensuite.'),
            'audience' => __('Particuliers, foyers multi-véhicules, indépendants qui veulent rester conformes sans process compliqué.'),
            'highlights' => [
                __('Tableau de bord personnel avec statuts lisibles'),
                __('Rappels automatiques sur les canaux actifs'),
                __('Paiements et reçus accessibles dans le même espace'),
            ],
            'proofs' => [
                __('Inscription gratuite en quelques minutes'),
                __('Accès mobile pour retrouver un document à tout moment'),
                __('Support local si une étape reste bloquante'),
            ],
            'cta_href' => route('client.register'),
            'cta_label' => __('Créer mon espace'),
            'secondary_href' => route('public.tarifs'),
            'secondary_label' => __('Voir les formules'),
            'surface' => 'light',
        ],
        [
            'id' => 'fleet',
            'eyebrow' => __('Gestion de flotte'),
            'title' => __('Centralisez vos véhicules, vos responsables et vos échéances sur un seul tableau de bord'),
            'intro' => __("Autosûr aide les structures qui suivent plusieurs véhicules à voir les urgences, répartir les accès et garder une vue fiable de la conformité."),
            'signal' => __('Le point critique n’est plus seulement le rappel, mais la coordination entre véhicules, responsables et échéances à risque.'),
            'audience' => __('Transporteurs, entreprises terrain, structures multi-sites, équipes qui partagent la responsabilité de plusieurs véhicules.'),
            'highlights' => [
                __('Vue consolidée des véhicules à risque, des documents valides et des urgences'),
                __('Gestion des rôles pour responsables, opérateurs et lecteurs'),
                __('Rapports réguliers et accompagnement pour les flottes plus complexes'),
            ],
            'proofs' => [
                __('Convient aux petites équipes comme aux flottes étendues'),
                __('Parcours adapté aux transporteurs, entreprises et services terrain'),
                __('Escalade claire vers une formule sur mesure'),
            ],
            'cta_href' => route('public.contact'),
            'cta_label' => __('Demander une démo'),
            'secondary_href' => route('public.tarifs'),
            'secondary_label' => __('Comparer les formules'),
            'surface' => 'tinted',
        ],
        [
            'id' => 'documents',
            'eyebrow' => __('Assurances & documents'),
            'title' => __('Gardez chaque pièce administrative à portée de main, avec un statut lisible'),
            'intro' => __("Assurance, carte grise, visite technique ou TVM, chaque document est stocké, retrouvé et requalifié dans le même coffre-fort numérique."),
            'signal' => __('Le vrai sujet est moins le stockage que la capacité à comprendre immédiatement si le document est exploitable, expirant ou déjà obsolète.'),
            'audience' => __('Clients qui jonglent entre photos, PDF, emails et conversations WhatsApp pour retrouver leurs justificatifs.'),
            'highlights' => [
                __('Statuts calculés pour voir ce qui est valide, bientôt expiré ou expiré'),
                __('Téléchargement sécurisé via des liens à durée limitée'),
                __('Un seul historique pour retrouver les pièces partagées et mises à jour'),
            ],
            'proofs' => [
                __('Document retrouvé plus vite au poste, au bureau ou chez un partenaire'),
                __('Moins de doublons et moins de pièces perdues dans WhatsApp ou les emails'),
                __('Même logique pour un seul véhicule ou tout un parc'),
            ],
            'cta_href' => $primaryCtaHref,
            'cta_label' => $primaryCtaLabel,
            'secondary_href' => route('public.contact'),
            'secondary_label' => __('Poser une question'),
            'surface' => 'light',
        ],
        [
            'id' => 'rappels',
            'eyebrow' => __('Rappels automatiques'),
            'title' => __('Le bon rappel, sur le bon canal, avant que la date ne devienne un problème'),
            'intro' => __("Le moteur de rappels travaille en arrière-plan pour réduire les oublis, éviter les relances manuelles et garder un historique explicable."),
            'signal' => __('Un bon rappel ne sert pas seulement à prévenir : il doit arriver assez tôt, sur le bon canal, puis disparaître si le document est renouvelé.'),
            'audience' => __('Particuliers, équipes support, partenaires et gestionnaires qui veulent un historique clair des relances utiles.'),
            'highlights' => [
                __('Fenêtres d’alerte progressives avant l’expiration'),
                __('Canaux combinés selon vos préférences et la disponibilité du contact'),
                __('Historique des notifications pour comprendre ce qui a été envoyé'),
            ],
            'proofs' => [
                __('Moins d’oubli, moins de pénalité, moins de stress opérationnel'),
                __('Les rappels obsolètes sont retirés dès qu’un document est renouvelé'),
                __('Le système reste utile pour les particuliers comme pour les flottes'),
            ],
            'cta_href' => route('public.contact'),
            'cta_label' => __('Parler à l’équipe'),
            'secondary_href' => route('public.tarifs'),
            'secondary_label' => __('Choisir une formule'),
            'surface' => 'tinted',
        ],
    ];
@endphp

<section class="ud-page-banner">
    <div class="container">
        <div class="row align-items-center g-4">
            <div class="col-lg-7">
                <div class="ud-banner-content wow fadeInUp" data-wow-delay=".2s">
                    <span class="public-kicker mb-4">{{ __('Vue d’ensemble AutoSûr') }}</span>
                    <h1>{{ __('Une page claire pour comprendre vos vrais parcours') }}</h1>
                    <p>{{ __('Particulier, flotte, documents ou rappels : cette page vous aide à voir rapidement ce que vous pilotez, ce que vous gagnez et quelle prochaine action choisir.') }}</p>
                </div>
            </div>
            <div class="col-lg-5 wow fadeInUp" data-wow-delay=".3s">
                <div class="public-story-card public-story-card--tinted">
                    <h3 class="mb-3">{{ __('Ce que vous pouvez décider ici') }}</h3>
                    <ul class="public-proof-list">
                        <li>
                            <span class="public-proof-dot"><i class="lni lni-checkmark"></i></span>
                            <span>{{ __('Comprendre si vous cherchez surtout un espace personnel, un suivi d’équipe ou une logique flotte.') }}</span>
                        </li>
                        <li>
                            <span class="public-proof-dot"><i class="lni lni-checkmark"></i></span>
                            <span>{{ __('Comparer le parcours “je démarre maintenant” avec le parcours “je veux structurer une activité”.') }}</span>
                        </li>
                        <li>
                            <span class="public-proof-dot"><i class="lni lni-checkmark"></i></span>
                            <span>{{ __('Choisir ensuite entre créer un compte, comparer les formules ou parler à l’équipe.') }}</span>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="py-4 bg-white border-bottom">
    <div class="container">
        <div class="public-anchor-rail d-flex flex-wrap justify-content-center gap-2">
            <a href="#particuliers" class="public-anchor-link">{{ __('Particuliers') }}</a>
            <a href="#fleet" class="public-anchor-link">{{ __('Gestion de flotte') }}</a>
            <a href="#documents" class="public-anchor-link">{{ __('Assurances & documents') }}</a>
            <a href="#rappels" class="public-anchor-link">{{ __('Rappels automatiques') }}</a>
        </div>
    </div>
</section>

<section class="py-5 bg-white">
    <div class="container">
        <div class="row g-4 justify-content-center">
            <div class="col-lg-4">
                <div class="public-story-card h-100">
                    <span class="public-kicker mb-3">{{ __('Signal immédiat') }}</span>
                    <h3 class="mb-3">{{ __('Voir rapidement ce qui est à risque et ce qui reste conforme') }}</h3>
                    <p class="text-muted mb-0">{{ __('La page ne liste pas tout. Elle aide d’abord à comprendre si votre enjeu principal est le suivi, la preuve documentaire ou la coordination d’équipe.') }}</p>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="public-story-card h-100">
                    <span class="public-kicker mb-3">{{ __('Décision rapide') }}</span>
                    <h3 class="mb-3">{{ __('Passer d’un besoin à la bonne formule sans navigation inutile') }}</h3>
                    <p class="text-muted mb-0">{{ __('Chaque bloc vous dit pour qui il est fait, ce qu’il améliore concrètement et quelle action suivre ensuite : démarrer, comparer ou demander une démo.') }}</p>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="public-story-card h-100">
                    <span class="public-kicker mb-3">{{ __('Moins de friction') }}</span>
                    <h3 class="mb-3">{{ __('Une page pilier au lieu de plusieurs promesses dispersées') }}</h3>
                    <p class="text-muted mb-0">{{ __('Vous pouvez parcourir les quatre grands usages, puis rejoindre la bonne entrée sans repasser par d’autres pages publiques presque redondantes.') }}</p>
                </div>
            </div>
        </div>
    </div>
</section>

@foreach ($sections as $section)
    <section id="{{ $section['id'] }}" class="py-5" style="background-color: {{ $section['surface'] === 'tinted' ? '#f8f9ff' : '#ffffff' }};">
        <div class="container">
            <div class="row g-5 align-items-center {{ $loop->even ? 'flex-lg-row-reverse' : '' }}">
                <div class="col-lg-5 wow fadeInUp" data-wow-delay=".1s">
                    <span class="public-kicker mb-3">{{ $section['eyebrow'] }}</span>
                    <h2 class="mb-3">{{ $section['title'] }}</h2>
                    <p class="public-lead mb-4">{{ $section['intro'] }}</p>
                    <div class="public-callout mb-4">
                        <strong>{{ __('Le signal produit à comprendre') }}</strong>
                        <p class="text-muted mb-0 mt-2">{{ $section['signal'] }}</p>
                    </div>
                    <div class="d-flex flex-wrap gap-3">
                        <a href="{{ $section['cta_href'] }}" class="ud-main-btn ud-base-btn">{{ $section['cta_label'] }}</a>
                        <a href="{{ $section['secondary_href'] }}" class="ud-main-btn ud-link-btn">
                            {{ $section['secondary_label'] }} <i class="lni lni-arrow-right ms-1"></i>
                        </a>
                    </div>
                </div>
                <div class="col-lg-7 wow fadeInUp" data-wow-delay=".2s">
                    <div class="public-section-shell overflow-hidden">
                        <div class="row g-0">
                            <div class="col-md-7 p-4 p-lg-5">
                                <h3 class="mb-3" style="font-size: 1.25rem;">{{ __('Ce que ce parcours améliore') }}</h3>
                                <ul class="public-proof-list">
                                    @foreach ($section['highlights'] as $highlight)
                                        <li>
                                            <span class="public-proof-dot"><i class="lni lni-checkmark"></i></span>
                                            <span>{{ $highlight }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                            <div class="col-md-5 p-4 p-lg-5" style="background: linear-gradient(180deg, rgba(47, 85, 212, 0.06) 0%, rgba(242, 109, 74, 0.06) 100%);">
                                <div class="public-story-card bg-white border-0 shadow-sm mb-3">
                                    <span class="public-kicker mb-3">{{ __('Pour qui') }}</span>
                                    <p>{{ $section['audience'] }}</p>
                                </div>
                                <h3 class="mb-3" style="font-size: 1.1rem;">{{ __('Ce que cela change au quotidien') }}</h3>
                                <div class="d-flex flex-column gap-3">
                                    @foreach ($section['proofs'] as $proof)
                                        <div class="rounded-4 bg-white border p-3 text-muted small shadow-sm">
                                            {{ $proof }}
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
@endforeach

<section class="ud-cta">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-7">
                <div class="ud-cta-content wow fadeInUp" data-wow-delay=".2s">
                    <h2 class="ud-cta-title">{{ __('Vous savez maintenant quel parcours vous correspond') }}</h2>
                    <p class="ud-cta-desc">{{ __('Le prochain choix est simple : créer un espace pour démarrer, comparer les formules si vous structurez un usage plus large, ou parler à l’équipe si votre besoin dépasse le cadre standard.') }}</p>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="ud-cta-btn wow fadeInUp" data-wow-delay=".2s">
                    <a class="ud-main-btn ud-white-btn" href="{{ $primaryCtaHref }}">{{ $primaryCtaLabel }}</a>
                    <a class="ud-main-btn ud-link-btn" href="{{ route('public.tarifs') }}">
                        {{ __('Comparer les formules') }} <i class="lni lni-arrow-right ms-1"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

@endsection
