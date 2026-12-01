@extends('layouts.client')

@section('header', __('Tableau de bord partenaire'))

@section('breadcrumb')
    <x-breadcrumb :items="[['label' => __('Tableau de bord')]]" />
@endsection

@section('content')
    <div class="card autosur-toolbar-card autosur-request-toolbar autosur-client-path-toolbar border-0 shadow-sm mb-4">
        <div class="card-body d-flex flex-column flex-xl-row gap-3 align-items-xl-center justify-content-between">
            <div class="flex-grow-1">
                <p class="text-uppercase small fw-bold text-primary mb-1">{{ __('Prestations partenaire') }}</p>
                <h2 class="h4 fw-bold text-dark mb-2">{{ __('Voyez ce qui attend un devis, ce qui a déjà été payé et ce qui peut être clôturé') }}</h2>
                <p class="text-muted mb-0">{{ __('Votre tableau de bord doit d’abord vous montrer les dossiers à traiter, puis seulement le portefeuille de véhicules qui alimente ces demandes.') }}</p>
            </div>

            <div class="autosur-request-toolbar__meta">
                <span class="badge text-bg-light border text-dark">{{ trans_choice(':count dossier ouvert|:count dossiers ouverts', $requestSummary['open'], ['count' => $requestSummary['open']]) }}</span>
                <span class="badge text-bg-light border text-dark">{{ trans_choice(':count véhicule suivi|:count véhicules suivis', $vehicles->count(), ['count' => $vehicles->count()]) }}</span>
                <a href="{{ route('partner.requests.index') }}" class="btn btn-outline-primary fw-semibold">
                    {{ __('Voir toutes les prestations') }}
                </a>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card content-card autosur-request-stat h-100">
                <div class="card-body">
                    <span class="autosur-request-stat__label">{{ __('À chiffrer') }}</span>
                    <strong class="autosur-request-stat__value">{{ $requestSummary['pending'] }}</strong>
                    <span class="autosur-request-stat__copy">{{ __('Les demandes qui attendent encore votre devis ou une première prise en charge.') }}</span>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card content-card autosur-request-stat h-100">
                <div class="card-body">
                    <span class="autosur-request-stat__label">{{ __('Paiement attendu') }}</span>
                    <strong class="autosur-request-stat__value">{{ $requestSummary['quoted'] }}</strong>
                    <span class="autosur-request-stat__copy">{{ __('Les dossiers chiffrés qui restent bloqués jusqu’au feu vert client.') }}</span>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card content-card autosur-request-stat h-100">
                <div class="card-body">
                    <span class="autosur-request-stat__label">{{ __('En cours') }}</span>
                    <strong class="autosur-request-stat__value">{{ $requestSummary['in_progress'] }}</strong>
                    <span class="autosur-request-stat__copy">{{ __('Les prestations déjà payées qui demandent encore une clôture opérationnelle.') }}</span>
                </div>
            </div>
        </div>
    </div>

    <div class="card content-card table-card border-0 shadow-sm overflow-hidden mb-4">
        <div class="card-header autosur-section-head bg-white border-bottom-0">
            <div>
                <h5 class="card-title fw-bold">{{ __('Demandes à piloter') }}</h5>
                <p class="small mb-0">{{ __('Les dossiers les plus récents que vous pouvez chiffrer, suivre ou clôturer depuis votre espace partenaire.') }}</p>
            </div>
            <span class="badge text-bg-light border text-dark autosur-client-path-count">
                {{ trans_choice(':count ligne active|:count lignes actives', $requests->count(), ['count' => $requests->count()]) }}
            </span>
        </div>

        @if($requests->isEmpty())
            <div class="autosur-client-path-empty">
                <div class="autosur-client-path-empty__icon">
                    <i class="bi bi-kanban"></i>
                </div>
                <h3 class="h5 fw-bold text-dark mb-2">{{ __('Aucune prestation à piloter pour le moment') }}</h3>
                <p class="autosur-client-path-empty__copy mb-0">{{ __('Les demandes qui vous sont affectées ou qui concernent vos véhicules suivis apparaîtront ici dès qu’une action sera attendue.') }}</p>
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle autosur-request-table mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4 text-secondary fw-semibold">{{ __('Dossier') }}</th>
                            <th class="text-secondary fw-semibold">{{ __('Étape') }}</th>
                            <th class="text-secondary fw-semibold">{{ __('Montant') }}</th>
                            <th class="text-secondary fw-semibold pe-4 text-end">{{ __('Action') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($requests as $request)
                            @php
                                $nextStep = match ($request->status) {
                                    \App\Models\ServiceRequest::STATUS_PENDING => __('Un devis ou une première prise en charge est encore attendu.'),
                                    \App\Models\ServiceRequest::STATUS_QUOTED => __('Le dossier attend le paiement du client avant exécution.'),
                                    \App\Models\ServiceRequest::STATUS_IN_PROGRESS => __('Le traitement est ouvert, la clôture peut être préparée.'),
                                    default => __('Le dossier ne demande plus d’action immédiate.'),
                                };
                            @endphp
                            <tr>
                                <td class="ps-4">
                                    <div class="autosur-request-table__title">{{ $request->referenceNumber() }} · <x-request.type-label :type="$request->type_prestation" /></div>
                                    <span class="autosur-request-table__meta">
                                        {{ $request->client->name ?? __('Client inconnu') }}
                                        @if($request->vehicle)
                                            · {{ $request->vehicle->immatriculation }}
                                        @endif
                                    </span>
                                </td>
                                <td>
                                    <x-request.status-badge :status="$request->status" />
                                    <span class="autosur-request-next">{{ $nextStep }}</span>
                                </td>
                                <td>
                                    @if($request->amount)
                                        <span class="fw-bold text-dark">{{ number_format($request->amount, 0, ',', ' ') }} FCFA</span>
                                    @else
                                        <span class="text-muted small">{{ __('Montant à définir') }}</span>
                                    @endif
                                </td>
                                <td class="pe-4 text-end">
                                    <a href="{{ route('partner.requests.show', $request) }}" class="btn btn-sm btn-light border text-primary fw-semibold rounded-pill px-3">
                                        {{ __('Ouvrir') }}
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <div class="card content-card table-card border-0 shadow-sm overflow-hidden">
        <div class="card-header autosur-section-head bg-white border-bottom-0">
            <div>
                <h5 class="card-title fw-bold">{{ __('Véhicules suivis') }}</h5>
                <p class="small mb-0">{{ __('Le portefeuille client qui alimente vos demandes et vos futures alertes documentaires.') }}</p>
            </div>
            <span class="badge text-bg-light border text-dark autosur-client-path-count">
                {{ trans_choice(':count véhicule|:count véhicules', $vehicles->count(), ['count' => $vehicles->count()]) }}
            </span>
        </div>

        @if($vehicles->isEmpty())
            <div class="autosur-client-path-empty">
                <div class="autosur-client-path-empty__icon">
                    <i class="bi bi-folder2-open"></i>
                </div>
                <h3 class="h5 fw-bold text-dark mb-2">{{ __('Aucun dossier assigné') }}</h3>
                <p class="autosur-client-path-empty__copy mb-0">{{ __('Aucun véhicule ne vous est encore confié. L’administrateur peut vous affecter un portefeuille dès qu’un suivi opérationnel est attendu.') }}</p>
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="small text-uppercase text-muted">{{ __('Client') }}</th>
                            <th class="small text-uppercase text-muted">{{ __('Véhicule') }}</th>
                            <th class="small text-uppercase text-muted">{{ __('Immatriculation') }}</th>
                            <th class="small text-uppercase text-muted">{{ __('Docs') }}</th>
                            <th class="small text-uppercase text-muted text-end">{{ __('Action') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($vehicles as $vehicle)
                            @php
                                $expiredCount = $vehicle->documents
                                    ->filter(fn ($document) => in_array($document->computed_status, ['expired', 'expiring_soon'], true))
                                    ->count();
                            @endphp
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="admin-avatar avatar-partner flex-shrink-0" style="width:2rem;height:2rem;font-size:0.65rem;">
                                            {{ strtoupper(substr($vehicle->user->name ?? '?', 0, 2)) }}
                                        </div>
                                        <div>
                                            <p class="fw-semibold mb-0 small">{{ $vehicle->user->name ?? '—' }}</p>
                                            <p class="text-muted mb-0" style="font-size:0.75rem;">{{ $vehicle->user->email ?? '' }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <p class="fw-semibold mb-0 small">{{ $vehicle->make }} {{ $vehicle->model }}</p>
                                    @if($vehicle->year)
                                        <p class="text-muted mb-0 small">{{ $vehicle->year }}</p>
                                    @endif
                                </td>
                                <td><code class="small fw-bold">{{ strtoupper($vehicle->immatriculation) }}</code></td>
                                <td>
                                    @if($expiredCount > 0)
                                        <span class="badge text-bg-danger">{{ $expiredCount }} alerte(s)</span>
                                    @else
                                        <span class="small text-muted">{{ $vehicle->documents->count() }} doc(s)</span>
                                    @endif
                                </td>
                                <td class="text-end">
                                    <a href="{{ route('partner.vehicles.show', $vehicle) }}" class="btn btn-primary btn-sm fw-bold">
                                        {{ __('Voir dossier') }} <i class="bi bi-chevron-right ms-1 small"></i>
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection
