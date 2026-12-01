@extends('layouts.public')

@section('title', (($focus ?? null) === 'fleet') ? __('Solutions Flotte') : __('Nos Solutions'))
@section('meta_description', (($focus ?? null) === 'fleet')
    ? __('Autosûr — une solution claire pour suivre une flotte, répartir les responsabilités et agir avant les urgences.')
    : __('Autosûr — découvrez le parcours particuliers, le parcours entreprises et les capacités transversales qui simplifient la gestion automobile au Bénin.'))

@section('content')
@php
    $isFleetPage = ($focus ?? null) === 'fleet';
    $primaryCtaHref = auth()->check() ? route('dashboard') : route('client.register');
    $primaryCtaLabel = auth()->check() ? __('Accéder à mon espace') : __('Créer mon espace');
@endphp

<section class="ud-page-banner">
    <div class="container">
        <div class="row align-items-center g-4">
            <div class="col-lg-7">
                <div class="ud-banner-content wow fadeInUp" data-wow-delay=".1s">
                    <span class="public-kicker mb-4">
                        {{ $isFleetPage ? __('Entreprises & flottes') : __('Nos solutions') }}
                    </span>
                    <h1>
                        {{ $isFleetPage
                            ? __('Suivez toute votre flotte sans perdre le fil')
                            : __('Choisissez vite le parcours adapté à votre usage') }}
                    </h1>
                    <p>
                        {{ $isFleetPage
                            ? __('Une lecture plus structurée pour répartir les responsabilités, voir les urgences et agir plus vite sur plusieurs véhicules.')
                            : __('Un espace simple pour vos véhicules personnels, ou une lecture plus structurée pour suivre une flotte et plusieurs responsables.') }}
                    </p>
                </div>
            </div>
            <div class="col-lg-5 wow fadeInUp" data-wow-delay=".2s">
                <div class="public-plain-stack">
                    @if ($isFleetPage)
                        <a href="{{ route('public.contact') }}" class="public-anchor-link w-100 justify-content-between">
                            <span>{{ __('Demander une démo') }}</span>
                            <i class="lni lni-arrow-right"></i>
                        </a>
                        <a href="{{ route('public.tarifs') }}" class="public-anchor-link w-100 justify-content-between">
                            <span>{{ __('Comparer les formules') }}</span>
                            <i class="lni lni-arrow-right"></i>
                        </a>
                    @else
                        <a href="#particuliers" class="public-anchor-link w-100 justify-content-between">
                            <span>{{ __('Parcours particuliers') }}</span>
                            <i class="lni lni-arrow-right"></i>
                        </a>
                        <a href="{{ route('public.solutions.fleet') }}" class="public-anchor-link w-100 justify-content-between">
                            <span>{{ __('Parcours entreprises & flottes') }}</span>
                            <i class="lni lni-arrow-right"></i>
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </div>
</section>

@unless ($isFleetPage)
    <section class="py-4 bg-white border-bottom">
        <div class="container">
            <div class="public-anchor-rail d-flex flex-wrap justify-content-center gap-2">
                <a href="#particuliers" class="public-anchor-link">{{ __('Particuliers') }}</a>
                <a href="{{ route('public.solutions.fleet') }}" class="public-anchor-link">{{ __('Entreprises & flottes') }}</a>
                <a href="#documents" class="public-anchor-link">{{ __('Documents') }}</a>
                <a href="#rappels" class="public-anchor-link">{{ __('Rappels') }}</a>
            </div>
        </div>
    </section>
@endunless

@unless ($isFleetPage)
    <section id="particuliers" class="py-5 bg-white">
        <div class="container">
            <div class="row g-5 align-items-center">
                <div class="col-lg-5 wow fadeInUp" data-wow-delay=".1s">
                    <span class="public-kicker mb-3">{{ __('Parcours particuliers') }}</span>
                    <h2 class="mb-3">{{ __('Le moyen le plus simple de suivre vos pièces et vos échéances') }}</h2>
                    <p class="public-lead mb-4">{{ __('Ajoutez vos véhicules, retrouvez vos documents et voyez vite ce qui approche.') }}</p>
                    <div class="public-editorial-note mb-4">
                        <p class="text-muted mb-0">{{ __('Idéal si vous gérez surtout vos propres véhicules.') }}</p>
                    </div>
                    <div class="d-flex flex-wrap gap-3">
                        <a href="{{ $primaryCtaHref }}" class="ud-main-btn ud-base-btn">{{ $primaryCtaLabel }}</a>
                        <a href="{{ route('public.tarifs') }}" class="ud-main-btn ud-link-btn">{{ __('Voir les formules') }} <i class="lni lni-arrow-right ms-1"></i></a>
                    </div>
                </div>
                <div class="col-lg-7 wow fadeInUp" data-wow-delay=".2s">
                    <div class="row g-4">
                        <div class="col-md-7">
                            <ul class="public-line-list">
                                <li><strong>{{ __('Une seule vue') }}</strong><span>{{ __('Véhicules, documents et échéances au même endroit.') }}</span></li>
                                <li><strong>{{ __('Documents retrouvables') }}</strong><span>{{ __('Les pièces restent accessibles quand on vous les demande.') }}</span></li>
                                <li><strong>{{ __('Rappels utiles') }}</strong><span>{{ __('Les alertes arrivent avant que l’urgence ne s’installe.') }}</span></li>
                            </ul>
                        </div>
                        <div class="col-md-5">
                            <div class="public-editorial-note">
                                <h3 class="mb-3">{{ __('En pratique') }}</h3>
                                <p class="mb-0">{{ __('Vous démarrez vite, puis vous gardez une lecture claire de ce qui est valide, de ce qui approche et de ce qu’il faut renouveler.') }}</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endunless

<section id="fleet" class="py-5" style="background:#f8f9ff;">
    <div class="container">
        <div class="public-contrast-split">
            <div class="row g-0">
                <div class="col-lg-7">
                    <div class="public-contrast-main">
                        <span class="public-kicker public-pill--light mb-3">{{ __('Entreprises & flottes') }}</span>
                        <h2 class="mb-3">{{ __('Suivez toute votre flotte sans perdre le fil') }}</h2>
                        <p class="mb-4">{{ __('AutoSûr vous aide à voir les urgences, répartir les responsabilités et garder une lecture claire de la conformité de vos véhicules.') }}</p>
                        <ul class="public-line-list mb-4">
                            <li>
                                <strong>{{ __('Vue d’ensemble') }}</strong>
                                <span>{{ __('Les véhicules à risque et les échéances proches ressortent immédiatement.') }}</span>
                            </li>
                            <li>
                                <strong>{{ __('Rôles partagés') }}</strong>
                                <span>{{ __('Chaque responsable voit ce qu’il doit suivre ou mettre à jour.') }}</span>
                            </li>
                            <li>
                                <strong>{{ __('Décision rapide') }}</strong>
                                <span>{{ __('Vous savez quoi renouveler, pour quel véhicule et avec quel niveau d’urgence.') }}</span>
                            </li>
                        </ul>
                        <div class="d-flex flex-wrap gap-3">
                            <a href="{{ route('public.contact') }}" class="ud-main-btn ud-white-btn">{{ __('Demander une démo') }}</a>
                            <a href="{{ route('public.tarifs') }}" class="ud-main-btn ud-link-btn text-white">{{ __('Comparer les formules') }} <i class="lni lni-arrow-right ms-1"></i></a>
                        </div>
                    </div>
                </div>
                <div class="col-lg-5">
                    <div class="public-contrast-aside">
                        <span class="public-kicker mb-3">{{ __('C’est pour vous si') }}</span>
                        <ul class="public-line-list">
                            <li><strong>{{ __('Vous gérez plusieurs véhicules') }}</strong><span>{{ __('Et vous voulez éviter les oublis entre plusieurs dossiers ou équipes.') }}</span></li>
                            <li><strong>{{ __('Plusieurs personnes interviennent') }}</strong><span>{{ __('Lecture, saisie et supervision doivent rester claires.') }}</span></li>
                            <li><strong>{{ __('Vous voulez une lecture rapide') }}</strong><span>{{ __('Moins de recherche, plus de visibilité sur ce qui demande une action.') }}</span></li>
                        </ul>
                        <div class="public-editorial-note mt-4">
                            <p class="mb-0">{{ __('Si vous savez déjà que vous cherchez une solution flotte, commencez ici puis passez directement à la démo ou aux formules.') }}</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="py-5 bg-white">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="ud-section-title text-center mx-auto">
                    <span>{{ __('Capacités transversales') }}</span>
                    <h2>{{ __('Deux capacités qui rendent le suivi plus simple') }}</h2>
                    <p>{{ __('Peu importe votre parcours, vous devez surtout retrouver les pièces et anticiper les échéances.') }}</p>
                </div>
            </div>
        </div>
        <div class="row g-5 align-items-start">
            <div class="col-lg-6" id="documents">
                <span class="public-kicker mb-3">{{ __('Documents') }}</span>
                <h3 class="mb-3">{{ __('Retrouver vite la bonne pièce') }}</h3>
                <ul class="public-line-list mb-4">
                    <li><strong>{{ __('Même espace') }}</strong><span>{{ __('Assurance, carte grise, visite technique ou TVM restent regroupées.') }}</span></li>
                    <li><strong>{{ __('Statut lisible') }}</strong><span>{{ __('Vous voyez vite ce qui est valide et ce qui approche.') }}</span></li>
                </ul>
                <a href="{{ $primaryCtaHref }}" class="ud-main-btn ud-base-btn">{{ $primaryCtaLabel }}</a>
            </div>
            <div class="col-lg-6" id="rappels">
                <span class="public-kicker mb-3">{{ __('Rappels') }}</span>
                <h3 class="mb-3">{{ __('Agir avant que la date ne devienne un problème') }}</h3>
                <ul class="public-line-list mb-4">
                    <li><strong>{{ __('Alertes utiles') }}</strong><span>{{ __('Les rappels partent avant l’échéance, au bon moment.') }}</span></li>
                    <li><strong>{{ __('Lecture simple') }}</strong><span>{{ __('Vous savez quoi renouveler et quand agir.') }}</span></li>
                </ul>
                <a href="{{ route('public.contact') }}" class="ud-main-btn ud-base-btn">{{ __('Parler à l’équipe') }}</a>
            </div>
        </div>
    </div>
</section>

<section class="ud-cta">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-7">
                <div class="ud-cta-content wow fadeInUp" data-wow-delay=".1s">
                    <h2 class="ud-cta-title">{{ __('Passez directement à l’action utile') }}</h2>
                    <p class="ud-cta-desc">{{ __('Créez un espace si vous démarrez seul, ou demandez une démo si vous cherchez une solution flotte.') }}</p>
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
