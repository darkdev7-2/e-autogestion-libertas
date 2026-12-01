@extends('layouts.public')

@section('title', __('Tarifs & Forfaits — Autosûr'))
@section('meta_description', __('Formule Starter gratuite, Pro à 5 000 FCFA/mois ou Entreprise sur devis. Choisissez la formule AutoSûr adaptée à votre manière de suivre vos véhicules et vos échéances.'))

@section('content')

<section class="ud-hero" id="home">
    <div class="container">
        <div class="row align-items-center justify-content-center">
            <div class="col-lg-8 text-center">
                <div class="ud-hero-content wow fadeInUp" data-wow-delay=".1s">
                    <span class="public-kicker mb-4">{{ __('Tarifs') }}</span>
                    <h1 class="ud-hero-title text-center">{{ __('Des formules lisibles selon votre usage') }}</h1>
                    <p class="ud-hero-desc public-lead text-center mx-auto" style="max-width: 700px;">
                        {{ __("Le bon choix est simple : commencer gratuitement pour suivre vos propres véhicules, passer à une formule plus complète quand le besoin grandit, ou demander une offre dédiée pour une flotte.") }}
                    </p>
                    <div class="d-flex flex-wrap justify-content-center gap-3 mt-4">
                        <span class="public-pill public-pill--light">{{ __('Starter gratuit') }}</span>
                        <span class="public-pill public-pill--light">{{ __('Professionnel dès 5 000 FCFA / mois') }}</span>
                        <span class="public-pill public-pill--light">{{ __('Entreprise sur devis') }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="ud-hero-image" style="display:none;"></div>
</section>

<section class="ud-pricing" id="pricing" style="background-color: #f8f9ff; padding-top: 80px; padding-bottom: 80px;">
    <div class="container">
        <div class="row g-4 justify-content-center mb-5">
            <div class="col-lg-10">
                <div class="row g-4 align-items-start">
                    <div class="col-lg-4">
                        <span class="public-kicker mb-3">{{ __('Comment choisir') }}</span>
                        <h2 class="mb-3" style="font-size: 1.9rem;">{{ __('Une lecture simple selon votre niveau de suivi') }}</h2>
                    </div>
                    <div class="col-lg-8">
                        <ul class="public-line-list">
                            <li><strong>{{ __('Starter') }}</strong><span>{{ __('Pour commencer simplement et recevoir l’aide essentielle sur vos échéances.') }}</span></li>
                            <li><strong>{{ __('Professionnel') }}</strong><span>{{ __('Pour suivre davantage de véhicules, recevoir plus d’alertes et garder plus de visibilité.') }}</span></li>
                            <li><strong>{{ __('Entreprise') }}</strong><span>{{ __('Pour piloter une flotte ou plusieurs responsables avec un accompagnement plus structuré.') }}</span></li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        <div class="row justify-content-center">
            <div class="col-lg-4 col-md-6">
                <div class="ud-single-pricing first-item wow fadeInUp" data-wow-delay=".1s">
                    <div class="ud-pricing-header">
                        <h3>{{ __('Starter') }}</h3>
                        <h4>{{ __('Gratuit') }}<span></span></h4>
                        <p class="text-muted small">{{ __('Pour démarrer seul, sans carte bancaire') }}</p>
                    </div>
                    <div class="ud-pricing-body">
                        <ul>
                            <li>{{ __('1 véhicule pris en charge') }}</li>
                            <li>{{ __('Alertes d\'échéance par email') }}</li>
                            <li>{{ __('Suivi simple de vos pièces essentielles') }}</li>
                            <li>{{ __('Vue claire des documents à renouveler') }}</li>
                            <li>{{ __('Aide par email') }}</li>
                        </ul>
                    </div>
                    <div class="ud-pricing-footer">
                        <a href="{{ route('client.register', ['plan' => 'starter']) }}" class="ud-main-btn ud-border-btn">
                            {{ __('Commencer gratuitement') }}
                        </a>
                    </div>
                </div>
            </div>

            <div class="col-lg-4 col-md-6">
                <div class="ud-single-pricing active wow fadeInUp" data-wow-delay=".2s">
                    <span class="ud-popular-tag">{{ __('Populaire') }}</span>
                    <div class="ud-pricing-header">
                        <h3>{{ __('Professionnel') }}</h3>
                        <h4>5 000<span> {{ __('FCFA / mois') }}</span></h4>
                        <p class="text-white text-opacity-75 small">{{ __('Soit 50 000 FCFA / an (2 mois offerts)') }}</p>
                    </div>
                    <div class="ud-pricing-body">
                        <ul>
                            <li>{{ __("Jusqu'à 10 véhicules pris en charge") }}</li>
                            <li>{{ __('Alertes sur WhatsApp, SMS et email') }}</li>
                            <li>{{ __('Suivi plus complet de vos pièces et échéances') }}</li>
                            <li>{{ __('Paiement en ligne par Mobile Money ou carte') }}</li>
                            <li>{{ __('Bilans téléchargeables') }}</li>
                            <li>{{ __('Historique complet des alertes et rappels') }}</li>
                            <li>{{ __('Assistance prioritaire') }}</li>
                        </ul>
                    </div>
                    <div class="ud-pricing-footer">
                        <a href="{{ route('client.register', ['plan' => 'pro']) }}" class="ud-main-btn ud-white-btn">
                            {{ __('Essayer 30 jours gratuits') }}
                        </a>
                    </div>
                </div>
            </div>

            <div class="col-lg-4 col-md-6">
                <div class="ud-single-pricing last-item wow fadeInUp" data-wow-delay=".3s">
                    <div class="ud-pricing-header">
                        <h3>{{ __('Entreprise') }}</h3>
                        <h4>{{ __('Sur devis') }}<span></span></h4>
                        <p class="text-muted small">{{ __('Pour les structures qui pilotent une activité ou une flotte') }}</p>
                    </div>
                    <div class="ud-pricing-body">
                        <ul>
                            <li>{{ __('Flotte de véhicules illimitée') }}</li>
                            <li>{{ __('Canaux d\'alerte adaptés à votre organisation') }}</li>
                            <li>{{ __('Accès partagés selon les rôles') }}</li>
                            <li>{{ __('Suivi centralisé de toute la flotte') }}</li>
                            <li>{{ __('Connexion possible à vos outils internes') }}</li>
                            <li>{{ __('Accompagnement dédié') }}</li>
                            <li>{{ __('Ligne prioritaire') }}</li>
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

        <div class="row justify-content-center mt-4">
            <div class="col-lg-10">
                <div class="d-flex flex-wrap justify-content-center gap-4 text-muted small pt-3 border-top">
                    @foreach([__('Sans engagement — résiliez à tout moment'), __('Vos informations restent protégées'), __('Support disponible du lundi au vendredi')] as $g)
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

<section class="ud-features py-5" style="background:#fff;">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-10">
                <div class="ud-section-title text-center mx-auto">
                    <h2>{{ __('Comparaison détaillée') }}</h2>
                    <p>{{ __('Ce que chaque formule vous aide à faire, selon votre niveau de suivi.') }}</p>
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
                                    ['label' => __('Taille de la flotte automobile'), 'starter' => '1 véhicule', 'pro' => __("Jusqu'à 10 véhicules"), 'enterprise' => __('Illimitée')],
                                    ['label' => __('Suivi de vos pièces et échéances'), 'starter' => __('Essentiel'), 'pro' => __('Complet'), 'enterprise' => __('Centralisé')],
                                    ['label' => __('Alerte de renouvellement (Email)'), 'starter' => true, 'pro' => true, 'enterprise' => true],
                                    ['label' => __('Alerte de renouvellement (SMS)'), 'starter' => false, 'pro' => true, 'enterprise' => true],
                                    ['label' => __('Alerte directement sur WhatsApp'), 'starter' => false, 'pro' => true, 'enterprise' => true],
                                    ['label' => __('Paiement en ligne de votre formule'), 'starter' => false, 'pro' => true, 'enterprise' => true],
                                    ['label' => __('Bilans téléchargeables'), 'starter' => false, 'pro' => true, 'enterprise' => true],
                                    ['label' => __('Exports de suivi'), 'starter' => false, 'pro' => true, 'enterprise' => true],
                                    ['label' => __('Comptes pour vos collaborateurs'), 'starter' => false, 'pro' => false, 'enterprise' => true],
                                    ['label' => __('Connexion à vos outils internes'), 'starter' => false, 'pro' => false, 'enterprise' => true],
                                    ['label' => __('Accompagnement dédié'), 'starter' => false, 'pro' => false, 'enterprise' => true],
                                ];
                            @endphp
                            @foreach ($rows as $row)
                                <tr>
                                    <td class="text-start px-4 fw-medium">{{ $row['label'] }}</td>
                                    @foreach (['starter', 'pro', 'enterprise'] as $plan)
                                        <td class="{{ $plan === 'pro' ? 'table-primary' : '' }}">
                                            @if (is_bool($row[$plan]))
                                                @if ($row[$plan])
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

<section class="ud-pricing py-5" id="faq">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="ud-section-title text-center mx-auto">
                    <span>FAQ</span>
                    <h2>{{ __('Questions fréquentes') }}</h2>
                    <p>{{ __('Les réponses ci-dessous aident surtout à choisir la bonne formule avant de créer un compte ou de contacter l’équipe.') }}</p>
                </div>

                @php
                    $faqs = [
                        ['q' => __('Puis-je changer de formule à tout moment ?'), 'a' => __("Oui. Vous pouvez passer à une formule supérieure ou inférieure à n'importe quel moment depuis votre espace client. La facturation est ajustée selon la période en cours.")],
                        ['q' => __("Y a-t-il un engagement de durée ?"), 'a' => __('Non. Toutes nos formules sont sans engagement. Vous pouvez résilier à tout moment.')],
                        ['q' => __('La formule Starter est-elle vraiment gratuite ?'), 'a' => __("Oui, sans limite de temps. Elle permet de démarrer avec 1 véhicule et les rappels essentiels pour rester à jour.")],
                        ['q' => __("Que faire si j'ai plus de 10 véhicules ?"), 'a' => __('Au-delà de 10 véhicules ou si plusieurs responsables doivent intervenir, contactez notre équipe pour une formule Entreprise adaptée.')],
                    ];
                @endphp

                <div class="accordion" id="faqAccordion">
                    @foreach ($faqs as $i => $faq)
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
            </div>
        </div>
    </div>
</section>

<section class="ud-cta">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-7">
                <div class="ud-cta-content wow fadeInUp" data-wow-delay=".1s">
                    <h2 class="ud-cta-title">{{ __('Choisissez votre formule puis passez à l’action') }}</h2>
                    <p class="ud-cta-desc">{{ __('Créer un compte si vous démarrez côté particulier, essayer la formule Professionnel si votre usage se structure, ou demander un devis pour une flotte.') }}</p>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="ud-cta-btn wow fadeInUp" data-wow-delay=".2s">
                    <a class="ud-main-btn ud-white-btn" href="{{ route('client.register', ['plan' => 'starter']) }}">{{ __('Créer mon espace') }}</a>
                    <a class="ud-main-btn ud-link-btn" href="{{ route('public.contact') }}">
                        {{ __('Parler à l’équipe') }} <i class="lni lni-arrow-right ms-1"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

@endsection
