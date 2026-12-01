@extends('layouts.public')

@section('title', __("Centre d'aide — Autosûr"))
@section('meta_description', __('Retrouvez les réponses essentielles sur la plateforme Autosûr, la gestion de vos documents automobiles et les prochaines étapes pour démarrer.'))

@section('content')

{{-- HERO --}}
<section class="ud-hero" id="home">
    <div class="container">
        <div class="row align-items-center justify-content-center">
            <div class="col-lg-8 text-center">
                <div class="ud-hero-content wow fadeInUp" data-wow-delay=".2s">
                    <h1 class="ud-hero-title text-center">
                        {{ __('Les réponses utiles pour démarrer sereinement') }}
                    </h1>
                    <p class="ud-hero-desc text-center mx-auto" style="max-width: 600px;">
                        {{ __('Retrouvez les questions les plus fréquentes sur vos véhicules, vos documents, vos rappels et votre espace Autosûr.') }}
                    </p>
                </div>
            </div>
        </div>
    </div>
    <div class="ud-hero-image" style="display:none;"></div>
</section>

{{-- QUICK CARDS --}}
<section class="ud-features" id="quicklinks" style="background-color: #f8f9ff; padding-top: 80px; padding-bottom: 80px;">
    <div class="container">
        <div class="row g-4 justify-content-center">
            @php
                $cards = [
                    ['icon' => 'lni-user',    'color' => 'var(--primary-color)', 'bg' => 'rgba(48, 86, 211, 0.08)', 'title' => __('Créer son espace'),
                     'desc' => __("Inscrivez-vous, ajoutez votre premier véhicule et téléversez vos documents obligatoires en quelques minutes."),
                     'link' => route('client.register'), 'label' => __('Créer mon espace')],
                    ['icon' => 'lni-alarm',   'color' => '#d97706', 'bg' => 'rgba(217, 119, 6, 0.08)', 'title' => __('Comprendre les rappels'),
                     'desc' => __("Les alertes sont calculées automatiquement avant l'échéance de vos documents pour éviter tout oubli critique."),
                     'link' => route('public.solutions.rappels'), 'label' => __('Voir le fonctionnement')],
                    ['icon' => 'lni-headphone-alt', 'color' => '#0B7A4B', 'bg' => 'rgba(11, 122, 75, 0.08)', 'title' => __("Contacter l'équipe"),
                     'desc' => __("Pour une question métier, un besoin flotte ou un support technique, notre équipe vous répond rapidement."),
                     'link' => route('public.contact'), 'label' => __("Parler à l'équipe")],
                ];
            @endphp
            @foreach($cards as $card)
            <div class="col-lg-4 col-md-6">
                <div class="card border-0 rounded-4 h-100 p-4 p-lg-5 wow fadeInUp" data-wow-delay=".1s" style="background: #fff; box-shadow: 0 10px 30px rgba(0,0,0,0.04); transition: transform 0.3s ease;">
                    <div class="rounded-circle d-flex align-items-center justify-content-center mb-4 flex-shrink-0"
                         style="width:56px;height:56px; background: {{ $card['bg'] }};">
                        <i class="lni {{ $card['icon'] }}" style="color:{{ $card['color'] }}; font-size: 24px;"></i>
                    </div>
                    <div class="d-flex flex-column flex-grow-1">
                        <h3 class="fw-bold mb-3" style="font-size: 20px; color: var(--heading-color);">{{ $card['title'] }}</h3>
                        <p class="text-muted small mb-4 flex-grow-1" style="line-height: 1.6;">{{ $card['desc'] }}</p>
                        <a href="{{ $card['link'] }}" class="text-decoration-none fw-semibold mt-auto" style="color: {{ $card['color'] }}; font-size: 15px;">
                            {{ $card['label'] }} <i class="lni lni-arrow-right ms-1"></i>
                        </a>
                    </div>
                </div>
            </div>
            @endforeach
        </div>
    </div>
</section>

{{-- FAQ --}}
<section class="ud-pricing py-5" id="faq" style="background:#fff;">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="ud-section-title text-center mx-auto">
                    <span>{{ __('Questions fréquentes') }}</span>
                    <h2>{{ __('Les points les plus demandés') }}</h2>
                    <p>{{ __("Une première réponse claire avant d'entrer dans votre espace ou de contacter l'équipe.") }}</p>
                </div>

                @php
                    $faqs = [
                        ['q' => __('Quels documents puis-je suivre dans Autosûr ?'),
                         'a' => __("Vous pouvez suivre l'assurance, la visite technique, la carte grise, la TVM et les autres pièces administratives liées à vos véhicules.")],
                        ['q' => __('Quand les rappels sont-ils envoyés ?'),
                         'a' => __('Le moteur de rappels prépare vos alertes avant l\'échéance, puis les envoie sur vos canaux actifs selon vos préférences de notification.')],
                        ['q' => __('Puis-je gérer plusieurs véhicules ?'),
                         'a' => __('Oui. La plateforme est conçue pour les particuliers comme pour les structures qui suivent plusieurs véhicules dans un même espace.')],
                        ['q' => __('Comment accéder à mes documents ?'),
                         'a' => __('Vos documents sont accessibles depuis votre espace personnel et téléchargés via des liens sécurisés à durée limitée.')],
                        ['q' => __('Que faire si je ne reçois plus mes notifications ?'),
                         'a' => __("Vérifiez d'abord vos préférences de notification dans votre espace. Si le problème persiste, contactez l'équipe via la page de contact.")],
                        ['q' => __('Comment obtenir une aide sur un besoin flotte ou entreprise ?'),
                         'a' => __("Le plus simple est de nous écrire via le formulaire de contact. Nous vous orienterons ensuite vers la formule et le parcours adaptés.")],
                    ];
                @endphp

                <div class="accordion" id="helpAccordion">
                    @foreach($faqs as $i => $faq)
                    <div class="ud-single-faq wow fadeInUp" data-wow-delay=".1s">
                        <div class="accordion-item border-0">
                            <h2 class="accordion-header">
                                <button class="ud-faq-btn accordion-button {{ $i !== 0 ? 'collapsed' : '' }} fw-semibold"
                                        type="button"
                                        data-bs-toggle="collapse"
                                        data-bs-target="#help{{ $i }}"
                                        aria-expanded="{{ $i === 0 ? 'true' : 'false' }}">
                                    {{ $faq['q'] }}
                                </button>
                            </h2>
                            <div id="help{{ $i }}" class="accordion-collapse collapse {{ $i === 0 ? 'show' : '' }}" data-bs-parent="#helpAccordion">
                                <div class="accordion-body text-muted">{{ $faq['a'] }}</div>
                            </div>
                        </div>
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
                    <h2 class="ud-cta-title">{{ __("Besoin d'aller plus loin ?") }}</h2>
                    <p class="ud-cta-desc">{{ __('Créez votre espace pour centraliser vos véhicules, ou contactez-nous pour un accompagnement plus précis.') }}</p>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="ud-cta-btn wow fadeInUp" data-wow-delay=".2s">
                    @auth
                        <a class="ud-main-btn ud-white-btn" href="{{ url('/dashboard') }}">{{ __('Accéder à mon espace') }}</a>
                    @else
                        <a class="ud-main-btn ud-white-btn" href="{{ route('client.register') }}">{{ __('Créer mon espace') }}</a>
                    @endauth
                    <a class="ud-main-btn ud-link-btn" href="{{ route('public.contact') }}">
                        {{ __("Parler à l'équipe") }} <i class="lni lni-arrow-right ms-1"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

@endsection
