@extends('layouts.public')

@section('title', __('seo.fleet.title'))
@section('meta_description', __('seo.fleet.description'))

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/fleet.css') }}">
@endpush

@push('scripts')
    <script src="{{ asset('assets/js/fleet.js') }}" defer></script>
@endpush

@section('content')
@php
    $sampleDeadlines = [
        ['vehicle' => 'Toyota Hilux', 'document' => __('Assurance'), 'status' => __('À renouveler'), 'tone' => 'urgent'],
        ['vehicle' => 'Renault Kangoo', 'document' => __('Visite technique'), 'status' => __('Échéance proche'), 'tone' => 'soon'],
        ['vehicle' => 'Suzuki Swift', 'document' => __('TVM'), 'status' => __('En règle'), 'tone' => 'current'],
        ['vehicle' => 'Nissan Navara', 'document' => __('TVM'), 'status' => __('À renouveler'), 'tone' => 'urgent'],
        ['vehicle' => 'Peugeot Partner', 'document' => __('Assurance'), 'status' => __('En règle'), 'tone' => 'current'],
    ];
    $totalDeadlines = count($sampleDeadlines);
    $currentDeadlines = count(array_filter($sampleDeadlines, fn ($row) => $row['tone'] === 'current'));
    $deadlineFilters = [
        'all' => ['label' => __('Toutes'), 'count' => $totalDeadlines],
        'action' => ['label' => __('À traiter'), 'count' => $totalDeadlines - $currentDeadlines],
        'current' => ['label' => __('En règle'), 'count' => $currentDeadlines],
    ];
    $features = [
        [
            'id' => 'documents',
            'icon' => 'bi-truck-front',
            'previewTitle' => 'Renault Kangoo',
            'previewDetail' => __('Assurance, TVM et visite technique'),
            'title' => __('Une fiche pour chaque véhicule'),
            'description' => __('Retrouvez les pièces d’assurance, de TVM et de visite technique avec leurs dates d’expiration.'),
        ],
        [
            'id' => 'rappels',
            'icon' => 'bi-bell',
            'previewTitle' => __('Visite technique'),
            'previewDetail' => __('Échéance proche'),
            'title' => __('Des rappels avant les échéances'),
            'description' => __('Identifiez les documents à renouveler et le véhicule concerné depuis votre espace.'),
        ],
        [
            'id' => 'renouvellement',
            'icon' => 'bi-file-earmark-text',
            'previewTitle' => __('Visite technique'),
            'previewDetail' => __('En attente de devis'),
            'title' => __('Une demande de renouvellement préremplie'),
            'description' => __('Ouvrez la demande depuis l’alerte d’une pièce expirée. Le montant est validé avant paiement.'),
        ],
    ];
@endphp

<div class="fleet-page">
    <section class="fleet-hero" aria-labelledby="fleet-title">
        <div class="container fleet-hero-grid">
            <div class="fleet-hero-copy">
                <p class="fleet-label">{{ __('Entreprises & flottes') }}</p>
                <h1 id="fleet-title">{{ __('Les échéances de votre flotte, en un coup d’œil.') }}</h1>
                <p class="fleet-hero-intro">{{ __('Regroupez les documents de vos véhicules et repérez ceux qui arrivent à échéance pour organiser les renouvellements.') }}</p>
                <div class="fleet-actions">
                    <a href="{{ route('public.contact', ['subject' => 'demo']) }}#formulaire-contact" class="fleet-action fleet-action--primary">
                        {{ __('Demander une démo') }} <i class="bi bi-arrow-right" aria-hidden="true"></i>
                    </a>
                    <a href="{{ route('public.tarifs') }}" class="fleet-action fleet-action--secondary">
                        {{ $subscriptionSalesEnabled ? __('Comparer les formules') : __('subscription_sales.catalog_link') }}
                    </a>
                </div>
            </div>
            <img
                class="fleet-hero-image"
                src="{{ asset('assets/images/autosur-flotte-cotonou.webp') }}"
                srcset="{{ asset('assets/images/autosur-flotte-cotonou-640.webp') }} 640w, {{ asset('assets/images/autosur-flotte-cotonou.webp') }} 1200w"
                sizes="(min-width: 992px) 45vw, 92vw"
                width="1200"
                height="800"
                alt=""
                fetchpriority="high"
                decoding="async"
            >
        </div>
    </section>

    <section class="fleet-overview" id="fleet" aria-labelledby="fleet-overview-title">
        <div class="container">
            <div class="fleet-overview-grid">
                <div class="fleet-section-copy">
                    <h2 id="fleet-overview-title">{{ __('Voyez quelles pièces traiter en priorité') }}</h2>
                    <p>{{ __('Repérez les documents expirés et les échéances proches pour planifier les démarches, véhicule par véhicule.') }}</p>
                </div>

                <div class="fleet-example">
                    <div class="fleet-example-heading">
                        <h3 id="fleet-example-title">{{ __('Échéances du parc') }}</h3>
                        <p id="fleet-example-description">{{ __('Exemple avec données fictives') }}</p>
                    </div>
                    <div class="fleet-filters" role="group" aria-label="{{ __('Filtrer les échéances') }}" data-fleet-filters hidden>
                        @foreach ($deadlineFilters as $key => $filter)
                            <button type="button" class="fleet-filter" data-fleet-filter="{{ $key }}"
                                    data-fleet-message="{{ trans_choice(':count document affiché|:count documents affichés', $filter['count']) }}"
                                    aria-controls="fleet-deadline-rows" aria-pressed="{{ $loop->first ? 'true' : 'false' }}">
                                {{ $filter['label'] }} <span>{{ $filter['count'] }}</span>
                            </button>
                        @endforeach
                        <span class="visually-hidden" role="status" data-fleet-results></span>
                    </div>
                    <table class="fleet-table" aria-labelledby="fleet-example-title" aria-describedby="fleet-example-description">
                        <thead>
                            <tr>
                                <th scope="col">{{ __('Véhicule') }}</th>
                                <th scope="col">{{ __('Document') }}</th>
                                <th scope="col">{{ __('Statut') }}</th>
                            </tr>
                        </thead>
                        <tbody id="fleet-deadline-rows">
                            @foreach ($sampleDeadlines as $row)
                                <tr data-fleet-group="{{ $row['tone'] === 'current' ? 'current' : 'action' }}">
                                    <th scope="row">{{ $row['vehicle'] }}</th>
                                    <td>{{ $row['document'] }}</td>
                                    <td><span class="fleet-status fleet-status--{{ $row['tone'] }}">{{ $row['status'] }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </section>

    <section class="fleet-features" aria-labelledby="fleet-features-title">
        <div class="container">
            <div class="fleet-section-copy fleet-features-heading">
                <h2 id="fleet-features-title">{{ __('Du suivi des pièces au renouvellement') }}</h2>
            </div>
            <ol class="fleet-feature-list" role="list">
                @foreach ($features as $feature)
                    <li class="fleet-feature" id="{{ $feature['id'] }}">
                        <div class="fleet-feature-preview" aria-hidden="true">
                            <div class="fleet-preview-record">
                                <i class="bi {{ $feature['icon'] }}"></i>
                                <div>
                                    <strong>{{ $feature['previewTitle'] }}</strong>
                                    <span>{{ $feature['previewDetail'] }}</span>
                                </div>
                            </div>
                        </div>
                        <span class="fleet-feature-step" aria-hidden="true">{{ $loop->iteration }}</span>
                        <h3>{{ $feature['title'] }}</h3>
                        <p>{{ $feature['description'] }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>
</div>
@endsection
