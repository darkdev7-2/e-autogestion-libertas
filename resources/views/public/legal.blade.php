@extends('layouts.public')

@section('title', __('Mentions légales — Autosûr'))
@section('meta_description', __('Consultez les mentions légales de Autosûr, éditrice de la plateforme myautosur.bj.'))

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
                            <li class="breadcrumb-item active text-white">{{ __('Mentions légales') }}</li>
                        </ol>
                    </nav>
                    <h1 class="ud-hero-title text-center">{{ __('Les informations légales de la plateforme') }}</h1>
                    <p class="ud-hero-desc text-center mx-auto" style="max-width: 600px;">{{ __("Cette page rassemble les informations essentielles sur l'éditeur, l'hébergement et l'usage général du site myautosur.bj.") }}</p>
                </div>
            </div>
        </div>
    </div>
    <div class="ud-hero-image" style="display:none;"></div>
</section>

{{-- CONTENU --}}
<section class="ud-pricing py-5" id="legal" style="background-color: #f8f9ff;">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="d-flex flex-column gap-4">
                    @foreach([
                        ['title' => __('Éditeur du site'),           'content' => __('Autosûr édite la plateforme myautosur.bj, dédiée au suivi administratif automobile et à la gestion documentaire des véhicules au Bénin.')],
                        ['title' => __('Contact'),                    'content' => __("Pour toute question relative au site ou à son exploitation, vous pouvez nous écrire via la page de contact ou à l'adresse contact@libertas.bj.")],
                        ['title' => __('Hébergement'),                'content' => __("La plateforme s'appuie sur une infrastructure cloud sécurisée permettant le traitement, le stockage et la diffusion contrôlée des contenus nécessaires au service.")],
                        ['title' => __('Propriété intellectuelle'),   'content' => __("Les contenus, la structure du site, les textes, les éléments graphiques et la marque Autosûr ne peuvent être reproduits ou exploités sans autorisation préalable.")],
                        ['title' => __('Usage du service'),           'content' => __("L'utilisateur reste responsable de l'exactitude des informations et documents transmis sur la plateforme, ainsi que de la conformité des opérations qu'il initie.")],
                        ['title' => __('Évolution des informations'), 'content' => __("Les contenus de cette page peuvent évoluer pour refléter les mises à jour du service, de l'organisation ou des obligations légales applicables.")],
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
                    <h2 class="ud-cta-title">{{ __("Une question sur l'usage de la plateforme ?") }}</h2>
                    <p class="ud-cta-desc">{{ __("Notre équipe peut vous orienter sur le fonctionnement du service, les parcours disponibles et les prochaines étapes.") }}</p>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="ud-cta-btn wow fadeInUp" data-wow-delay=".2s">
                    <a class="ud-main-btn ud-white-btn" href="{{ route('public.privacy') }}">{{ __('Voir la confidentialité') }}</a>
                    <a class="ud-main-btn ud-link-btn" href="{{ route('public.contact') }}">
                        {{ __("Parler à l'équipe") }} <i class="lni lni-arrow-right ms-1"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

@endsection
