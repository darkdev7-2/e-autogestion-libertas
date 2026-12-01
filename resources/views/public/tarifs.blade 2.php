@extends('layouts.public')

@section('title', __('Tarifs & Forfaits — Autosûr'))
@section('meta_description', __('Formule Starter gratuite, Pro à 5 000 FCFA/mois ou Entreprise sur devis. Comparez les forfaits Autosûr et choisissez celui qui vous convient.'))

@section('content')

{{-- HERO --}}
<section class="ud-hero" id="home">
    <div class="container">
        <div class="row align-items-center justify-content-center">
            <div class="col-lg-8 text-center">
                <div class="ud-hero-content wow fadeInUp" data-wow-delay=".2s">
                    <span class="public-kicker mb-4">{{ __('Choix de formule') }}</span>
                    <h1 class="ud-hero-title text-center">
                        {{ __('Des formules adaptées à chaque besoin') }}
                    </h1>
                    <p class="ud-hero-desc public-lead text-center mx-auto" style="max-width: 680px;">
                        {{ __('Trois niveaux simples, une lecture claire : démarrer seul, structurer une activité, ou équiper une flotte complète sans multiplier les outils ni les échanges dispersés.') }}
                    </p>
                    <div class="d-flex flex-wrap justify-content-center gap-3 mt-4">
                        <span class="public-pill public-pill--light">{{ __('Particulier gratuit') }}</span>
                        <span class="public-pill public-pill--light">{{ __('Professionnel dès 5 000 FCFA / mois') }}</span>
                        <span class="public-pill public-pill--light">{{ __('Entreprise sur mesure') }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="ud-hero-image" style="display:none;"></div>
</section>

{{-- FORFAITS --}}
<section class="ud-pricing" id="pricing" style="background-color: #f8f9ff; padding-top: 80px; padding-bottom: 80px;">
    <div class="container">
        <div class="row g-4 justify-content-center mb-5">
            <div class="col-lg-4 col-md-6">
                <div class="public-story-card h-100">
                    <span class="public-kicker mb-3">{{ __('Starter') }}</span>
                    <h3 class="mb-3">{{ __('Pour commencer sans engagement') }}</h3>
                    <p>{{ __('La bonne formule si vous voulez d’abord centraliser vos documents et recevoir vos premiers rappels sans mettre en place un dispositif plus lourd.') }}</p>
                </div>
            </div>
            <div class="col-lg-4 col-md-6">
                <div class="public-story-card public-story-card--tinted h-100">
                    <span class="public-kicker mb-3">{{ __('Professionnel') }}</span>
                    <h3 class="mb-3">{{ __('Pour structurer un usage régulier') }}</h3>
                    <p>{{ __('Le bon palier quand plusieurs véhicules, plusieurs canaux de rappel et un historique exploitable commencent à devenir essentiels.') }}</p>
                </div>
            </div>
            <div class="col-lg-4 col-md-6">
                <div class="public-story-card h-100">
                    <span class="public-kicker mb-3">{{ __('Entreprise') }}</span>
                    <h3 class="mb-3">{{ __('Pour coordonner une flotte et des équipes') }}</h3>
                    <p>{{ __('Le bon choix si vous avez besoin de rôles, d’un accompagnement plus poussé et d’un cadre de suivi pensé pour plusieurs responsables.') }}</p>
                </div>
            </div>
        </div>

        <div class="row justify-content-center">
            {{-- Starter --}}
            <div class="col-lg-4 col-md-6">
                <div class="ud-single-pricing first-item wow fadeInUp" data-wow-delay=".15s">
                    <div class="ud-pricing-header">
                        <h3>{{ __('Starter') }}</h3>
                        <h4>{{ __('Gratuit') }}<span></span></h4>
                        <p class="text-muted small">{{ __('Pour toujours — aucune carte bancaire') }}</p>
                    </div>
                    <div class="ud-pricing-body">
                        <ul>
                            <li>{{ __('1 véhicule pris en charge') }}</li>
                            <li>{{ __('Alertes d\'échéance par Email') }}</li>
                            <li>{{ __('Stockage sécurisé (500 Mo)') }}</li>
                            <li>{{ __('Suivi visuel des documents (Couleurs)') }}</li>
                            <li>{{ __('Assistance par email') }}</li>
                        </ul>
                    </div>
                    <div class="ud-pricing-footer">
                        <a href="{{ route('client.register', ['plan' => 'starter']) }}" class="ud-main-btn ud-border-btn">
                            {{ __('Commencer gratuitement') }}
                        </a>
                    </div>
                </div>
            </div>

            {{-- Pro --}}
            <div class="col-lg-4 col-md-6">
                <div class="ud-single-pricing active wow fadeInUp" data-wow-delay=".1s">
                    <span class="ud-popular-tag">{{ __('Populaire') }}</span>
                    <div class="ud-pricing-header">
                        <h3>{{ __('Professionnel') }}</h3>
                        <h4>5 000<span> {{ __('FCFA / mois') }}</span></h4>
                        <p class="text-white text-opacity-75 small">{{ __('Soit 50 000 FCFA / an (2 mois offerts)') }}</p>
                    </div>
                    <div class="ud-pricing-body">
                        <ul>
                            <li>{{ __("Jusqu'à 10 véhicules pris en charge") }}</li>
                            <li>{{ __('Alertes sur WhatsApp, SMS et Email') }}</li>
                            <li>{{ __('Stockage étendu (5 Go)') }}</li>
                            <li>{{ __('Paiement Mobile Money / Carte') }}</li>
                            <li>{{ __('Génération de bilans PDF') }}</li>
                            <li>{{ __('Export de vos données (Format Excel)') }}</li>
                            <li>{{ __('Historique complet de vos alertes') }}</li>
                            <li>{{ __('Assistance client prioritaire') }}</li>
                        </ul>
                    </div>
                    <div class="ud-pricing-footer">
                        <a href="{{ route('client.register', ['plan' => 'pro']) }}" class="ud-main-btn ud-white-btn">
                            {{ __('Essayer 30 jours gratuits') }}
                        </a>
                    </div>
                </div>
            </div>

            {{-- Entreprise --}}
            <div class="col-lg-4 col-md-6">
                <div class="ud-single-pricing last-item wow fadeInUp" data-wow-delay=".15s">
                    <div class="ud-pricing-header">
                        <h3>{{ __('Entreprise') }}</h3>
                        <h4>{{ __('Sur devis') }}<span></span></h4>
                        <p class="text-muted small">{{ __('Offre personnalisée selon votre parc') }}</p>
                    </div>
                    <div class="ud-pricing-body">
                        <ul>
                            <li>{{ __('Flotte de véhicules illimitée') }}</li>
                            <li>{{ __('Canaux d\'alertes sur-mesure') }}</li>
                            <li>{{ __('Accès partagé pour vos employés (rôles)') }}</li>
                            <li>{{ __('Stockage sans limite') }}</li>
                            <li>{{ __("Connexion à vos logiciels internes") }}</li>
                            <li>{{ __('Bilans de flotte envoyés chaque semaine') }}</li>
                            <li>{{ __("Déploiement accompagné par un expert") }}</li>
                            <li>{{ __('Ligne téléphonique dédiée') }}</li>
                        </ul>
                    </div>
                    <div class="ud-pricing-footer">
                        <a href="{{ route('public.contact') }}" class="ud-main-btn ud-border-btn">
                            {{ __('Demander un devis') }}
                        </a>
                    </div>
                </div>
            </div>
        </div>

        {{-- Garanties --}}
        <div class="row justify-content-center mt-4">
            <div class="col-lg-10">
                <div class="d-flex flex-wrap justify-content-center gap-4 text-muted small">
                    @foreach([__('Sans engagement — résiliez à tout moment'), __('Données hébergées au niveau bancaire'), __('Support disponible du lundi au vendredi')] as $g)
                        <div class="d-flex align-items-center gap-2">
                            <i class="lni lni-checkmark-circle text-success"></i>
                            {{ $g }}
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</section>

{{-- TABLEAU COMPARATIF --}}
<section class="ud-features py-5" style="background:#f8f9fa;">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-10">
                <div class="ud-section-title text-center mx-auto">
                    <h2>{{ __('Comparaison détaillée') }}</h2>
                    <p>{{ __('Toutes les fonctionnalités, formule par formule.') }}</p>
                </div>

                <div class="table-responsive rounded-4 overflow-hidden border shadow-sm">
                    <table class="table table-bordered mb-0 text-center align-middle bg-white">
                        <thead class="table-dark">
                            <tr>
                                <th class="text-start py-3 px-4">{{ __('Ce que vous obtenez') }}</th>
                                <th class="py-3">{{ __('Starter') }}<br><small class="fw-normal text-secondary">{{ __('Gratuit') }}</small></th>
                                <th class="py-3 table-primary">{{ __('Professionnel') }}<br><small class="fw-normal">5 000 FCFA/mois</small></th>
                                <th class="py-3">{{ __('Entreprise') }}<br><small class="fw-normal text-secondary">{{ __('Sur devis') }}</small></th>
                            </tr>
                        </thead>
                        <tbody>
                            @php
                                $rows = [
                                    ['label' => __('Taille de la flotte automobile'),        'starter' => '1 véhicule',            'pro' => __("Jusqu'à 10 véhicules"), 'enterprise' => __('Illimitée')],
                                    ['label' => __('Stockage sécurisé de vos pièces'),      'starter' => __('500 Mo'),   'pro' => __('5 Go'),       'enterprise' => __('Illimité')],
                                    ['label' => __('Alerte de renouvellement (Email)'),    'starter' => true,  'pro' => true,  'enterprise' => true],
                                    ['label' => __('Alerte de renouvellement (SMS)'),      'starter' => false, 'pro' => true,  'enterprise' => true],
                                    ['label' => __('Alerte directement sur WhatsApp'), 'starter' => false, 'pro' => true,  'enterprise' => true],
                                    ['label' => __('Paiement en ligne (Mobile Money)'),'starter'=> false, 'pro' => true,  'enterprise' => true],
                                    ['label' => __('Bilan de flotte téléchargeable (PDF)'),     'starter' => false, 'pro' => true,  'enterprise' => true],
                                    ['label' => __('Exportation de vos données (Excel)'),       'starter' => false, 'pro' => true,  'enterprise' => true],
                                    ['label' => __('Comptes pour vos collaborateurs'),'starter'=> false, 'pro' => false, 'enterprise' => true],
                                    ['label' => __('Connexion à vos propres logiciels'),         'starter' => false, 'pro' => false, 'enterprise' => true],
                                    ['label' => __('Accompagnement VIP (téléphone)'),    'starter' => false, 'pro' => false, 'enterprise' => true],
                                ];
                            @endphp
                            @foreach($rows as $row)
                            <tr>
                                <td class="text-start px-4 fw-medium">{{ $row['label'] }}</td>
                                @foreach(['starter', 'pro', 'enterprise'] as $plan)
                                <td class="{{ $plan === 'pro' ? 'table-primary' : '' }}">
                                    @if(is_bool($row[$plan]))
                                        @if($row[$plan])
                                            <i class="lni lni-checkmark-circle text-success fs-5"></i>
                                        @else
                                            <i class="lni lni-close text-secondary opacity-50"></i>
                                        @endif
                                    @else
                                        <span class="fw-semibold {{ $plan === 'pro' ? 'text-primary' : '' }}">{{ $row[$plan] }}</span>
                                    @endif
                                </td>
                                @endforeach
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- FAQ --}}
<section class="ud-pricing py-5" id="faq">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="ud-section-title text-center mx-auto">
                    <span>FAQ</span>
                    <h2>{{ __('Questions fréquentes') }}</h2>
                </div>

                @php
                    $faqs = [
                        ['q' => __('Puis-je changer de formule à tout moment ?'),         'a' => __("Oui. Vous pouvez passer à une formule supérieure ou inférieure à n'importe quel moment depuis votre espace client. La facturation est au prorata du mois en cours.")],
                        ['q' => __("Y a-t-il un engagement de durée ?"),                  'a' => __('Non. Toutes nos formules sont sans engagement. Vous pouvez résilier à tout moment. Vos données restent accessibles 30 jours après la résiliation.')],
                        ['q' => __('La formule Starter est-elle vraiment gratuite ?'),     'a' => __("Oui, sans aucune limite de temps. La formule Starter est gratuite pour toujours, avec 1 véhicule, les rappels par email et 500 Mo de stockage.")],
                        ['q' => __('Comment fonctionnent les paiements en ligne ?'),       'a' => __('Les paiements sont traités par FedaPay, KKiaPay ou PayDunya — des passerelles locales sécurisées. Autosûr ne stocke jamais vos données bancaires.')],
                        ['q' => __("Que se passe-t-il si j'ai plus de 10 véhicules ?"),  'a' => __('Au-delà de 10 véhicules, contactez notre équipe pour une offre Entreprise sur mesure.')],
                        ['q' => __('Puis-je obtenir une facture pour ma comptabilité ?'),  'a' => __('Oui. Chaque paiement génère une facture PDF disponible dans votre espace client et envoyée automatiquement par email.')],
                    ];
                @endphp

                <div class="accordion" id="faqAccordion">
                    @foreach($faqs as $i => $faq)
                    <div class="ud-single-faq wow fadeInUp" data-wow-delay=".1s">
                        <div class="accordion-item border-0">
                            <h2 class="accordion-header">
                                <button class="ud-faq-btn accordion-button {{ $i !== 0 ? 'collapsed' : '' }} fw-semibold"
                                        type="button"
                                        data-bs-toggle="collapse"
                                        data-bs-target="#faq{{ $i }}"
                                        aria-expanded="{{ $i === 0 ? 'true' : 'false' }}">
                                    {{ $faq['q'] }}
                                </button>
                            </h2>
                            <div id="faq{{ $i }}" class="accordion-collapse collapse {{ $i === 0 ? 'show' : '' }}" data-bs-parent="#faqAccordion">
                                <div class="accordion-body text-muted">{{ $faq['a'] }}</div>
                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>

                <div class="text-center mt-4">
                    <p class="text-muted small">{{ __('Une autre question ?') }}
                        <a href="{{ route('public.contact') }}" class="fw-semibold">{{ __('Contactez notre équipe') }}</a>
                    </p>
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
                    <h2 class="ud-cta-title">{{ __('Prêt à simplifier votre gestion automobile ?') }}</h2>
                    <p class="ud-cta-desc">{{ __("Rejoignez des centaines de propriétaires et d'entreprises qui font confiance à Autosûr.") }}</p>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="ud-cta-btn wow fadeInUp" data-wow-delay=".2s">
                    @auth
                        <a class="ud-main-btn ud-white-btn" href="{{ url('/dashboard') }}">{{ __('Accéder à mon espace') }}</a>
                    @else
                        <a class="ud-main-btn ud-white-btn" href="{{ route('client.register', ['plan' => 'starter']) }}">{{ __('Créer mon espace') }}</a>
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
