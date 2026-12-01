@extends('layouts.client')

@section('header', __('Documents & échéances'))

@section('breadcrumb')
    <x-breadcrumb :items="[['label' => __('Documents & échéances')]]" />
@endsection

@section('content')
    @php
        $documentCollection = $documents->getCollection()->values();
        $expiredCount = $documentCollection->where('computed_status', 'expired')->count();
        $expiringCount = $documentCollection->where('computed_status', 'expiring_soon')->count();
        $safeCount = $documentCollection->where('computed_status', 'valid')->count();
        $trackedVehicles = $documentCollection->pluck('vehicle_id')->filter()->unique()->count();
    @endphp

    <div class="card autosur-toolbar-card autosur-request-toolbar autosur-client-path-toolbar border-0 shadow-sm mb-4">
        <div class="card-body d-flex flex-column flex-xl-row gap-3 align-items-xl-center justify-content-between">
            <div class="flex-grow-1">
                <p class="text-uppercase small fw-bold text-primary mb-1">{{ __('Documents partenaire') }}</p>
                <h2 class="h4 fw-bold text-dark mb-2">{{ __('Voyez quelles pièces expirent, sur quels véhicules, et quel dossier doit être repris en priorité') }}</h2>
                <p class="text-muted mb-0">{{ __('Cette vue vous aide à lier l’état documentaire du parc assigné à l’action opérationnelle qui peut suivre derrière.') }}</p>
            </div>

            <div class="autosur-request-toolbar__meta">
                <span class="badge text-bg-light border text-dark">{{ trans_choice(':count véhicule couvert|:count véhicules couverts', $trackedVehicles, ['count' => $trackedVehicles]) }}</span>
                <a href="{{ route('partner.vehicles.index') }}" class="btn btn-outline-primary fw-semibold">{{ __('Voir les véhicules') }}</a>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card content-card autosur-request-stat h-100">
                <div class="card-body">
                    <span class="autosur-request-stat__label">{{ __('Expirés') }}</span>
                    <strong class="autosur-request-stat__value">{{ $expiredCount }}</strong>
                    <span class="autosur-request-stat__copy">{{ __('Les pièces déjà sorties de leur fenêtre de conformité.') }}</span>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card content-card autosur-request-stat h-100">
                <div class="card-body">
                    <span class="autosur-request-stat__label">{{ __('Bientôt expirés') }}</span>
                    <strong class="autosur-request-stat__value">{{ $expiringCount }}</strong>
                    <span class="autosur-request-stat__copy">{{ __('Les pièces à surveiller avant qu’un blocage réel n’apparaisse.') }}</span>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card content-card autosur-request-stat h-100">
                <div class="card-body">
                    <span class="autosur-request-stat__label">{{ __('En règle') }}</span>
                    <strong class="autosur-request-stat__value">{{ $safeCount }}</strong>
                    <span class="autosur-request-stat__copy">{{ __('Les pièces qui ne demandent pas encore d’action immédiate.') }}</span>
                </div>
            </div>
        </div>
    </div>

    <div class="card content-card table-card border-0 shadow-sm overflow-hidden">
        <div class="card-header autosur-section-head bg-white border-bottom-0">
            <div>
                <h5 class="card-title fw-bold">{{ __('Pièces suivies') }}</h5>
                <p class="small mb-0">{{ __('Chaque ligne relie un document à son client, son véhicule et son niveau d’urgence documentaire.') }}</p>
            </div>
            <span class="badge text-bg-light border text-dark autosur-client-path-count">{{ __(':count document(s)', ['count' => $documents->total()]) }}</span>
        </div>

        @if($documents->isEmpty())
            <div class="autosur-client-path-empty">
                <div class="autosur-client-path-empty__icon">
                    <i class="bi bi-file-earmark-check"></i>
                </div>
                <h3 class="h5 fw-bold text-dark mb-2">{{ __('Aucun document assigné pour le moment') }}</h3>
                <p class="autosur-client-path-empty__copy mb-0">{{ __('Les pièces des véhicules qui vous sont confiés apparaîtront ici avec leur prochaine échéance utile.') }}</p>
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="small text-uppercase text-muted">{{ __('Client') }}</th>
                            <th class="small text-uppercase text-muted">{{ __('Document') }}</th>
                            <th class="small text-uppercase text-muted">{{ __('Véhicule') }}</th>
                            <th class="small text-uppercase text-muted">{{ __('Statut') }}</th>
                            <th class="small text-uppercase text-muted">{{ __('Expiration') }}</th>
                            <th class="small text-uppercase text-muted text-end">{{ __('Action') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($documents as $document)
                            <tr>
                                <td>
                                    <div class="fw-semibold text-dark">{{ $document->vehicle?->user?->name ?? __('Client inconnu') }}</div>
                                    <div class="small text-muted">{{ $document->vehicle?->user?->email ?? '—' }}</div>
                                </td>
                                <td>
                                    <div class="fw-semibold text-dark">{{ $document->title ?? ucfirst(str_replace('_', ' ', $document->type)) }}</div>
                                    <div class="small text-muted">{{ ucfirst(str_replace('_', ' ', $document->type)) }}</div>
                                </td>
                                <td>
                                    @if($document->vehicle)
                                        <a href="{{ route('partner.vehicles.show', $document->vehicle) }}" class="badge text-bg-light text-dark font-monospace fw-bold text-decoration-none">
                                            {{ strtoupper($document->vehicle->immatriculation) }}
                                        </a>
                                    @else
                                        <span class="small text-muted">—</span>
                                    @endif
                                </td>
                                <td><x-ui.badge :status="$document->computed_status" /></td>
                                <td class="small text-muted">{{ $document->expiry_date?->timezone('Africa/Porto-Novo')->format('d/m/Y') ?? __('—') }}</td>
                                <td class="text-end">
                                    <a href="{{ route('documents.show', $document) }}" class="btn btn-sm btn-light border text-primary fw-semibold rounded-pill px-3" target="_blank">
                                        {{ __('Ouvrir') }}
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if($documents->hasPages())
                <div class="p-3 border-top">{{ $documents->links() }}</div>
            @endif
        @endif
    </div>
@endsection
