@extends('layouts.public')

@section('title', __('Confidentialité — Autosûr'))
@section('meta_description', __('Comprenez comment Autosûr traite, protège et conserve les données de ses utilisateurs et de leurs documents automobiles.'))

@section('content')

{{-- HERO --}}
<section class="ud-hero" id="home">
    <div class="container">
        <div class="row align-items-center justify-content-center">
            <div class="col-lg-8 text-center">
                <div class="ud-hero-content wow fadeInUp" data-wow-delay=".2s">
                    <nav aria-label="breadcrumb" class="mb-3">
                        <ol class="breadcrumb justify-content-center">
                            <li class="breadcrumb-item"><a href="{{ route('home') }}" class="text-white text-opacity-75">{{ __('Accueil') }}</a></li>
                            <li class="breadcrumb-item active text-white">{{ __('Confidentialité') }}</li>
                        </ol>
                    </nav>
                    <h1 class="ud-hero-title text-center">{{ __('Comment vos données sont protégées') }}</h1>
                    <p class="ud-hero-desc text-center mx-auto" style="max-width: 600px;">{{ __("Nous traitons vos informations et vos documents avec un niveau d'attention adapté à la sensibilité du service automobile et administratif.") }}</p>
                </div>
            </div>
        </div>
    </div>
    <div class="ud-hero-image" style="display:none;"></div>
</section>

{{-- CONTENU --}}
<section class="ud-pricing py-5" id="privacy" style="background-color: #f8f9ff;">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="d-flex flex-column gap-4">
                    @foreach([
                        ['title' => __('Données collectées'),   'content' => __("Nous traitons les informations nécessaires au fonctionnement du service : identité du compte, données véhicule, documents téléversés, préférences de notification et traces utiles au support et à la sécurité.")],
                        ['title' => __('Finalités du traitement'),'content' => __("Les données sont utilisées pour gérer vos véhicules, calculer vos échéances, envoyer vos rappels, faciliter vos paiements et permettre l'assistance du support.")],
                        ['title' => __('Stockage et sécurité'), 'content' => __("Les documents sont stockés sur une infrastructure dédiée avec des accès temporaires sécurisés. Les téléchargements ne reposent pas sur des liens publics permanents.")],
                        ['title' => __('Notifications'),        'content' => __("Les rappels sont envoyés selon vos préférences actives. Vous pouvez désactiver les canaux de notification non souhaités depuis votre espace.")],
                        ['title' => __('Partage limité'),       'content' => __("Les données ne sont partagées qu'avec les services strictement nécessaires à l'exploitation du produit, aux notifications, aux paiements et à l'hébergement sécurisé.")],
                        ['title' => __('Vos droits'),           'content' => __("Vous pouvez demander une mise à jour de vos informations, signaler un problème lié à vos données ou solliciter l'équipe support pour toute question relative à votre compte.")],
                    ] as $s)
                    <div class="card border-0 bg-white shadow-sm rounded-4 p-4 wow fadeInUp" data-wow-delay=".05s">
                        <h5 class="fw-bold mb-2 text-dark">{{ $s['title'] }}</h5>
                        <p class="text-muted small mb-0 lh-lg">{{ $s['content'] }}</p>
                    </div>
                    @endforeach
                </div>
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
                    <h2 class="ud-cta-title">{{ __("Besoin d'un éclairage sur vos données ?") }}</h2>
                    <p class="ud-cta-desc">{{ __("Vous pouvez consulter l'aide publique ou joindre directement notre équipe pour une réponse adaptée à votre situation.") }}</p>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="ud-cta-btn wow fadeInUp" data-wow-delay=".2s">
                    <a class="ud-main-btn ud-white-btn" href="{{ route('public.contact') }}#faq">{{ __('Consulter la FAQ') }}</a>
                    <a class="ud-main-btn ud-link-btn" href="{{ route('public.contact') }}">
                        {{ __("Parler à l'équipe") }} <i class="lni lni-arrow-right ms-1"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

@endsection
