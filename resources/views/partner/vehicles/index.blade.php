@extends('layouts.client')

@section('header', __('Véhicules suivis'))

@section('breadcrumb')
    <x-breadcrumb :items="[['label' => __('Véhicules suivis')]]" />
@endsection

@section('content')
    @php
        $vehicleCollection = $vehicles->getCollection()->values();
        $documentsCount = $vehicleCollection->sum(fn ($vehicle) => $vehicle->documents->count());
        $alertsCount = $vehicleCollection->sum(
            fn ($vehicle) => $vehicle->documents->filter(fn ($document) => in_array($document->computed_status, ['expired', 'expiring_soon'], true))->count()
        );
        $requestsCount = $vehicleCollection->sum(fn ($vehicle) => $vehicle->serviceRequests->whereIn('status', [
            \App\Models\ServiceRequest::STATUS_PENDING,
            \App\Models\ServiceRequest::STATUS_QUOTED,
            \App\Models\ServiceRequest::STATUS_IN_PROGRESS,
        ])->count());
    @endphp

    <div class="card autosur-toolbar-card autosur-request-toolbar autosur-client-path-toolbar border-0 shadow-sm mb-4">
        <div class="card-body d-flex flex-column flex-xl-row gap-3 align-items-xl-center justify-content-between">
            <div class="flex-grow-1">
                <p class="text-uppercase small fw-bold text-primary mb-1">{{ __('Suivi parc partenaire') }}</p>
                <h2 class="h4 fw-bold text-dark mb-2">{{ __('Retrouvez les véhicules confiés, leurs pièces sensibles et les dossiers encore ouverts') }}</h2>
                <p class="text-muted mb-0">{{ __('Cette vue donne d’abord la liste de votre parc assigné, puis les signaux utiles pour savoir où intervenir avant la prochaine échéance.') }}</p>
            </div>

            <div class="autosur-request-toolbar__meta">
                <span class="badge text-bg-light border text-dark">{{ trans_choice(':count véhicule suivi|:count véhicules suivis', $vehicles->total(), ['count' => $vehicles->total()]) }}</span>
                <a href="{{ route('partner.documents.index') }}" class="btn btn-outline-primary fw-semibold">{{ __('Voir les documents') }}</a>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card content-card autosur-request-stat h-100">
                <div class="card-body">
                    <span class="autosur-request-stat__label">{{ __('Pièces suivies') }}</span>
                    <strong class="autosur-request-stat__value">{{ $documentsCount }}</strong>
                    <span class="autosur-request-stat__copy">{{ __('Les documents rattachés aux véhicules qui vous sont confiés.') }}</span>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card content-card autosur-request-stat h-100">
                <div class="card-body">
                    <span class="autosur-request-stat__label">{{ __('À surveiller') }}</span>
                    <strong class="autosur-request-stat__value">{{ $alertsCount }}</strong>
                    <span class="autosur-request-stat__copy">{{ __('Les pièces expirées ou proches de l’expiration sur votre portefeuille.') }}</span>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card content-card autosur-request-stat h-100">
                <div class="card-body">
                    <span class="autosur-request-stat__label">{{ __('Prestations ouvertes') }}</span>
                    <strong class="autosur-request-stat__value">{{ $requestsCount }}</strong>
                    <span class="autosur-request-stat__copy">{{ __('Les dossiers encore en attente de devis, de paiement ou de clôture.') }}</span>
                </div>
            </div>
        </div>
    </div>

    <div class="card content-card table-card border-0 shadow-sm overflow-hidden">
        <div class="card-header autosur-section-head bg-white border-bottom-0">
            <div>
                <h5 class="card-title fw-bold">{{ __('Parc assigné') }}</h5>
                <p class="small mb-0">{{ __('Chaque ligne rattache un véhicule à son propriétaire, à ses pièces actives et à la pression opérationnelle actuelle.') }}</p>
            </div>
            <span class="badge text-bg-light border text-dark autosur-client-path-count">
                {{ trans_choice(':count ligne active|:count lignes actives', $vehicleCollection->count(), ['count' => $vehicleCollection->count()]) }}
            </span>
        </div>

        @if($vehicles->isEmpty())
            <div class="autosur-client-path-empty">
                <div class="autosur-client-path-empty__icon">
                    <i class="bi bi-truck"></i>
                </div>
                <h3 class="h5 fw-bold text-dark mb-2">{{ __('Aucun véhicule attribué pour le moment') }}</h3>
                <p class="autosur-client-path-empty__copy mb-0">{{ __('Les véhicules confiés à votre suivi apparaîtront ici dès qu’une affectation sera créée côté administration.') }}</p>
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="small text-uppercase text-muted">{{ __('Propriétaire') }}</th>
                            <th class="small text-uppercase text-muted">{{ __('Véhicule') }}</th>
                            <th class="small text-uppercase text-muted">{{ __('Immatriculation') }}</th>
                            <th class="small text-uppercase text-muted">{{ __('État documentaire') }}</th>
                            <th class="small text-uppercase text-muted text-end">{{ __('Action') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($vehicles as $vehicle)
                            @php
                                $expiredCount = $vehicle->documents->where('computed_status', 'expired')->count();
                                $expiringCount = $vehicle->documents->where('computed_status', 'expiring_soon')->count();
                                $openRequestsCount = $vehicle->serviceRequests->whereIn('status', [
                                    \App\Models\ServiceRequest::STATUS_PENDING,
                                    \App\Models\ServiceRequest::STATUS_QUOTED,
                                    \App\Models\ServiceRequest::STATUS_IN_PROGRESS,
                                ])->count();
                            @endphp
                            <tr>
                                <td>
                                    <div class="fw-semibold text-dark">{{ $vehicle->user->name ?? __('Client inconnu') }}</div>
                                    <div class="small text-muted">{{ $vehicle->user->email ?? '—' }}</div>
                                </td>
                                <td>
                                    <div class="fw-semibold text-dark">{{ $vehicle->make }} {{ $vehicle->model }}</div>
                                    <div class="small text-muted">{{ $vehicle->year ?? '—' }} · {{ ucfirst((string) $vehicle->type_vehicule) }}</div>
                                </td>
                                <td><code class="small fw-bold">{{ strtoupper($vehicle->immatriculation) }}</code></td>
                                <td>
                                    @if($expiredCount > 0)
                                        <x-ui.badge status="expired" :label="__(':count expiré(s)', ['count' => $expiredCount])" />
                                    @elseif($expiringCount > 0)
                                        <x-ui.badge status="warning" :label="__(':count bientôt', ['count' => $expiringCount])" />
                                    @else
                                        <x-ui.badge status="valid" :label="__('En règle')" />
                                    @endif
                                    <div class="small text-muted mt-1">
                                        {{ __(':count document(s) · :open prestation(s) ouverte(s)', ['count' => $vehicle->documents->count(), 'open' => $openRequestsCount]) }}
                                    </div>
                                </td>
                                <td class="text-end">
                                    <a href="{{ route('partner.vehicles.show', $vehicle) }}" class="btn btn-sm btn-light border text-primary fw-semibold rounded-pill px-3">
                                        {{ __('Ouvrir') }}
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if($vehicles->hasPages())
                <div class="p-3 border-top">{{ $vehicles->links() }}</div>
            @endif
        @endif
    </div>
@endsection
