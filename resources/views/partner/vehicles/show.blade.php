@extends('layouts.client')

@section('header', strtoupper($vehicle->immatriculation))

@section('breadcrumb')
    <x-breadcrumb :items="[
        ['label' => __('Véhicules suivis'), 'url' => route('partner.vehicles.index')],
        ['label' => strtoupper($vehicle->immatriculation)],
    ]" />
@endsection

@section('content')
    @php
        $documents = $vehicle->documents ?? collect();
        $serviceRequests = $vehicle->serviceRequests ?? collect();
        $openRequests = $serviceRequests->whereIn('status', [
            \App\Models\ServiceRequest::STATUS_PENDING,
            \App\Models\ServiceRequest::STATUS_QUOTED,
            \App\Models\ServiceRequest::STATUS_IN_PROGRESS,
        ]);
        $expiredCount = $documents->where('computed_status', 'expired')->count();
        $expiringCount = $documents->where('computed_status', 'expiring_soon')->count();
    @endphp

    <div class="card autosur-toolbar-card autosur-request-toolbar autosur-client-path-toolbar border-0 shadow-sm mb-4">
        <div class="card-body d-flex flex-column flex-xl-row gap-3 align-items-xl-center justify-content-between">
            <div class="flex-grow-1">
                <p class="text-uppercase small fw-bold text-primary mb-1">{{ __('Dossier véhicule partenaire') }}</p>
                <h2 class="h4 fw-bold text-dark mb-2">{{ $vehicle->make }} {{ $vehicle->model }} · {{ strtoupper($vehicle->immatriculation) }}</h2>
                <p class="text-muted mb-0">{{ __('Retrouvez ici le propriétaire, les pièces suivies et les prestations encore ouvertes sur ce véhicule.') }}</p>
            </div>
            <div class="autosur-request-toolbar__meta">
                <span class="badge text-bg-light border text-dark">{{ $vehicle->user->name ?? __('Client inconnu') }}</span>
                <a href="{{ route('partner.requests.index') }}" class="btn btn-outline-primary fw-semibold">{{ __('Voir les prestations') }}</a>
            </div>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-xl-4">
            <div class="card content-card h-100">
                <div class="card-body">
                    <p class="text-uppercase small fw-bold text-primary mb-3">{{ __('Identification') }}</p>
                    <dl class="autosur-overview-list mb-0">
                        <div>
                            <dt>{{ __('Client') }}</dt>
                            <dd>{{ $vehicle->user->name ?? '—' }}</dd>
                        </div>
                        <div>
                            <dt>{{ __('Email') }}</dt>
                            <dd>{{ $vehicle->user->email ?? '—' }}</dd>
                        </div>
                        <div>
                            <dt>{{ __('Type') }}</dt>
                            <dd>{{ ucfirst((string) $vehicle->type_vehicule) }}</dd>
                        </div>
                        <div>
                            <dt>{{ __('Châssis') }}</dt>
                            <dd>{{ $vehicle->numero_chassis ?? '—' }}</dd>
                        </div>
                    </dl>
                </div>
            </div>
        </div>

        <div class="col-xl-8">
            <div class="row g-3 h-100">
                <div class="col-md-4">
                    <div class="card content-card autosur-request-stat h-100">
                        <div class="card-body">
                            <span class="autosur-request-stat__label">{{ __('Documents') }}</span>
                            <strong class="autosur-request-stat__value">{{ $documents->count() }}</strong>
                            <span class="autosur-request-stat__copy">{{ __('Les pièces administratives suivies sur ce dossier.') }}</span>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card content-card autosur-request-stat h-100">
                        <div class="card-body">
                            <span class="autosur-request-stat__label">{{ __('Alertes') }}</span>
                            <strong class="autosur-request-stat__value">{{ $expiredCount + $expiringCount }}</strong>
                            <span class="autosur-request-stat__copy">{{ __('Les documents expirés ou bientôt expirés à surveiller ici.') }}</span>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card content-card autosur-request-stat h-100">
                        <div class="card-body">
                            <span class="autosur-request-stat__label">{{ __('Prestations ouvertes') }}</span>
                            <strong class="autosur-request-stat__value">{{ $openRequests->count() }}</strong>
                            <span class="autosur-request-stat__copy">{{ __('Les dossiers encore en attente de traitement ou de clôture.') }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card content-card table-card border-0 shadow-sm overflow-hidden mb-4">
        <div class="card-header autosur-section-head bg-white border-bottom-0">
            <div>
                <h5 class="card-title fw-bold">{{ __('Documents et échéances') }}</h5>
                <p class="small mb-0">{{ __('Lisez rapidement quelles pièces protègent encore le véhicule et lesquelles demandent déjà une réaction.') }}</p>
            </div>
            <span class="badge text-bg-light border text-dark autosur-client-path-count">{{ __(':count document(s)', ['count' => $documents->count()]) }}</span>
        </div>

        @if($documents->isEmpty())
            <div class="autosur-client-path-empty">
                <div class="autosur-client-path-empty__icon">
                    <i class="bi bi-file-earmark"></i>
                </div>
                <h3 class="h5 fw-bold text-dark mb-2">{{ __('Aucun document lié pour le moment') }}</h3>
                <p class="autosur-client-path-empty__copy mb-0">{{ __('Le dossier reste visible, mais les pièces suivies apparaîtront ici une fois ajoutées côté client ou administration.') }}</p>
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="small text-uppercase text-muted">{{ __('Document') }}</th>
                            <th class="small text-uppercase text-muted">{{ __('Statut') }}</th>
                            <th class="small text-uppercase text-muted">{{ __('Expiration') }}</th>
                            <th class="small text-uppercase text-muted text-end">{{ __('Action') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($documents as $document)
                            <tr>
                                <td>
                                    <div class="fw-semibold text-dark">{{ $document->title ?? ucfirst(str_replace('_', ' ', $document->type)) }}</div>
                                    <div class="small text-muted">{{ ucfirst(str_replace('_', ' ', $document->type)) }}</div>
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
        @endif
    </div>

    <div class="card content-card table-card border-0 shadow-sm overflow-hidden">
        <div class="card-header autosur-section-head bg-white border-bottom-0">
            <div>
                <h5 class="card-title fw-bold">{{ __('Prestations rattachées') }}</h5>
                <p class="small mb-0">{{ __('Les demandes créées sur ce véhicule, avec leur état opérationnel actuel.') }}</p>
            </div>
            <span class="badge text-bg-light border text-dark autosur-client-path-count">{{ __(':count ouverte(s)', ['count' => $openRequests->count()]) }}</span>
        </div>

        @if($serviceRequests->isEmpty())
            <div class="autosur-client-path-empty">
                <div class="autosur-client-path-empty__icon">
                    <i class="bi bi-kanban"></i>
                </div>
                <h3 class="h5 fw-bold text-dark mb-2">{{ __('Aucune prestation encore liée à ce véhicule') }}</h3>
                <p class="autosur-client-path-empty__copy mb-0">{{ __('Les demandes d’accompagnement apparaîtront ici dès qu’un dossier sera ouvert sur ce véhicule.') }}</p>
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="small text-uppercase text-muted">{{ __('Dossier') }}</th>
                            <th class="small text-uppercase text-muted">{{ __('Étape') }}</th>
                            <th class="small text-uppercase text-muted">{{ __('Montant') }}</th>
                            <th class="small text-uppercase text-muted text-end">{{ __('Action') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($serviceRequests as $serviceRequest)
                            <tr>
                                <td>
                                    <div class="fw-semibold text-dark">{{ $serviceRequest->referenceNumber() }}</div>
                                    <div class="small text-muted">{{ ucfirst(str_replace('_', ' ', $serviceRequest->type_prestation)) }}</div>
                                </td>
                                <td><x-request.status-badge :status="$serviceRequest->status" :no-charge="$serviceRequest->hasNoChargeQuote()" /></td>
                                <td>
                                    @if($serviceRequest->amount !== null)
                                        <span class="fw-bold text-dark">{{ number_format((float) $serviceRequest->amount, 0, ',', ' ') }} FCFA</span>
                                    @else
                                        <span class="small text-muted">{{ __('Montant à définir') }}</span>
                                    @endif
                                </td>
                                <td class="text-end">
                                    <a href="{{ route('partner.requests.show', $serviceRequest) }}" class="btn btn-sm btn-light border text-primary fw-semibold rounded-pill px-3">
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
@endsection
