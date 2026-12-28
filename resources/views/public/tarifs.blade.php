@extends('layouts.public')

@section('title', __('seo.pricing.title'))
@section('meta_description', __('seo.pricing.description'))

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/pricing.css') }}">
@endpush

@section('content')
@php
    $starterVehicles = trans_choice('{1} :count véhicule inclus|[2,*] :count véhicules inclus', $starterVehicleCount);
    $proVehicles = __("Jusqu'à :count véhicules", ['count' => $proVehicleCount]);
    $plans = [
        'starter' => [
            'title' => __('Starter'),
            'summary' => __('Pour commencer simplement et recevoir l’aide essentielle sur vos échéances.'),
            'headline' => $starterVehicles,
            'features' => [
                __('Alertes d\'échéance par email'),
                __('Suivi simple de vos pièces essentielles'),
                __('Vue claire des documents à renouveler'),
                __('Aide par email'),
            ],
            'action' => __('Créer mon espace'),
            'url' => route('client.register', ['plan' => 'starter']),
        ],
        'pro' => [
            'title' => __('Professionnel'),
            'summary' => __('Pour suivre davantage de véhicules, recevoir plus d’alertes et garder plus de visibilité.'),
            'headline' => '5 000',
            'unit' => __('FCFA / mois'),
            'note' => __('Soit 50 000 FCFA / an (2 mois offerts)'),
            'features' => [
                $proVehicles,
                __('Alertes sur WhatsApp, SMS et email'),
                __('Paiement en ligne par Mobile Money ou carte'),
                __('Bilans téléchargeables'),
                __('Historique complet des alertes et rappels'),
                __('Assistance prioritaire'),
            ],
            'action' => __('Essayer 30 jours gratuits'),
            'url' => route('client.register', ['plan' => 'pro']),
        ],
        'enterprise' => [
            'title' => __('Entreprise'),
            'summary' => __('Pour piloter une flotte ou plusieurs responsables avec un accompagnement plus structuré.'),
            'headline' => __('Sur devis'),
            'features' => [
                __('Flotte de véhicules illimitée'),
                __('Canaux d\'alerte adaptés à votre organisation'),
                __('Accès partagés selon les rôles'),
                __('Suivi centralisé de toute la flotte'),
                __('Connexion possible à vos outils internes'),
                __('Accompagnement dédié'),
                __('Ligne prioritaire'),
            ],
            'action' => __('Demander un devis'),
            'url' => route('public.contact', ['subject' => 'flotte']).'#formulaire-contact',
        ],
    ];
    $comparison = [
        [__('Taille de la flotte automobile'), $starterVehicles, $proVehicles, __('Illimitée')],
        [__('Suivi de vos pièces et échéances'), __('Essentiel'), __('Complet'), __('Centralisé')],
        [__('Alerte de renouvellement (Email)'), true, true, true],
        [__('Alerte de renouvellement (SMS)'), false, true, true],
        [__('Alerte directement sur WhatsApp'), false, true, true],
        [__('Paiement en ligne de votre formule'), false, true, true],
        [__('Bilans téléchargeables'), false, true, true],
        [__('Exports de suivi'), false, true, true],
        [__('Comptes pour vos collaborateurs'), false, false, true],
        [__('Connexion à vos outils internes'), false, false, true],
        [__('Accompagnement dédié'), false, false, true],
    ];
    $faqs = [
        [__('Comment changer de formule ?'), __('Consultez les options dans la rubrique Abonnement de votre espace client. Pour une formule Entreprise, contactez notre équipe.')],
        [__('Les frais de démarche sont-ils compris dans ma formule ?'), __('Le catalogue indique les frais de chaque démarche. Les tarifs réduits et les frais inclus figurent dans les avantages de chaque formule lorsqu’ils sont proposés.')],
        [__("Que faire si j’ai plus de :count véhicules ?", ['count' => $proVehicleCount]), __('Contactez notre équipe pour une formule Entreprise adaptée à votre flotte ou à plusieurs responsables.')],
    ];
@endphp

<div class="pricing-page">
    <section class="pricing-hero" id="home" aria-labelledby="pricing-title">
        <div class="container">
            <div class="pricing-intro">
                <h1 id="pricing-title">{{ __('Tarifs des démarches et forfaits') }}</h1>
                <p>{{ __('Consultez les frais de chaque démarche et choisissez un forfait pour suivre vos véhicules et vos échéances.') }}</p>
                <div class="pricing-jumps">
                    <a href="#comparatif-formules">{{ __('Comparer les formules') }} <i class="bi bi-arrow-down" aria-hidden="true"></i></a>
                    <a href="#frais-de-service">{{ __('Voir les frais par démarche') }} <i class="bi bi-arrow-down" aria-hidden="true"></i></a>
                </div>
            </div>

            <section id="pricing" aria-labelledby="pricing-plans-title">
                <h2 class="visually-hidden" id="pricing-plans-title">{{ __('Forfaits de suivi') }}</h2>
                <div class="pricing-plan-grid">
                    @foreach ($plans as $code => $plan)
                        <article class="pricing-plan{{ $code === 'pro' ? ' pricing-plan--featured' : '' }}" aria-labelledby="pricing-plan-{{ $code }}">
                            <header class="pricing-plan-head">
                                <h3 id="pricing-plan-{{ $code }}">{{ $plan['title'] }}</h3>
                                <p class="pricing-plan-summary">{{ $plan['summary'] }}</p>
                                <p class="pricing-plan-price">
                                    <strong>{{ $plan['headline'] }}</strong>
                                    @isset($plan['unit'])
                                        <span>{{ $plan['unit'] }}</span>
                                    @endisset
                                </p>
                                @isset($plan['note'])
                                    <p class="pricing-plan-note">{{ $plan['note'] }}</p>
                                @endisset
                            </header>
                            <ul class="pricing-plan-features" role="list">
                                @foreach ($plan['features'] as $feature)
                                    <li><i class="bi bi-check2" aria-hidden="true"></i><span>{{ $feature }}</span></li>
                                @endforeach
                            </ul>
                            <a class="pricing-action" href="{{ $plan['url'] }}">
                                {{ $plan['action'] }} <i class="bi bi-arrow-right" aria-hidden="true"></i>
                            </a>
                        </article>
                    @endforeach
                </div>
            </section>
        </div>
    </section>

    <x-service-fees :fees="$serviceFees" :plan-offers="$planServiceOffers" />

    <section class="pricing-comparison" id="comparatif-formules" aria-labelledby="pricing-compare-title">
        <div class="container">
            <h2 id="pricing-compare-title">{{ __('Comparaison détaillée') }}</h2>
            <div class="pricing-table-frame">
                <table class="pricing-table" role="table" aria-labelledby="pricing-compare-title">
                    <thead role="rowgroup">
                        <tr role="row">
                            <th class="pricing-row-heading" scope="col" role="columnheader">{{ __('Fonctionnalité') }}</th>
                            @foreach ($plans as $code => $plan)
                                <th scope="col" role="columnheader" @class(['pricing-cell-pro' => $code === 'pro'])>{{ $plan['title'] }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody role="rowgroup">
                        @foreach ($comparison as [$feature, $starter, $pro, $enterprise])
                            <tr role="row">
                                <th class="pricing-row-heading" scope="row" role="rowheader">{{ $feature }}</th>
                                @foreach ([$starter, $pro, $enterprise] as $value)
                                    <td role="cell" @class(['pricing-cell-pro' => $loop->index === 1])>
                                        @if (is_bool($value))
                                            <i @class(['bi', 'bi-check2 pricing-included' => $value, 'bi-dash pricing-excluded' => ! $value]) aria-hidden="true"></i>
                                            <span class="visually-hidden">{{ $value ? __('Compris dans la formule') : __('Non compris dans la formule') }}</span>
                                        @else
                                            {{ $value }}
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    <section class="pricing-faq" id="faq" aria-labelledby="pricing-faq-title">
        <div class="container pricing-faq-grid">
            <div>
                <h2 id="pricing-faq-title">{{ __('Questions fréquentes') }}</h2>
                <a class="pricing-faq-contact" href="{{ route('public.contact', ['subject' => 'tarifs']) }}#formulaire-contact">
                    {{ __('Parler à l’équipe') }} <i class="bi bi-arrow-right" aria-hidden="true"></i>
                </a>
            </div>
            <div class="pricing-faq-list">
                @foreach ($faqs as [$question, $answer])
                    <details>
                        <summary>
                            <span>{{ $question }}</span>
                            <i class="bi bi-plus-lg" aria-hidden="true"></i>
                        </summary>
                        <p>{{ $answer }}</p>
                    </details>
                @endforeach
            </div>
        </div>
    </section>
</div>
@endsection
