@extends('layouts.admin')

@section('title', 'Gestion des prestations')
@section('header', 'Prestations')

@section('content')
@php
    $pendingRequests = $requests->where('status', \App\Models\ServiceRequest::STATUS_PENDING)->count();
    $quotedRequests = $requests->where('status', \App\Models\ServiceRequest::STATUS_QUOTED)->count();
    $activeRequests = $requests->where('status', \App\Models\ServiceRequest::STATUS_IN_PROGRESS)->count();
    $unassignedRequests = $requests->whereNull('partner_id')->count();
@endphp

@if(session('success'))
    <x-ui.flash class="mb-4" type="success" :message="session('success')" />
@endif

@if(session('error'))
    <x-ui.flash class="mb-4" type="error" :message="session('error')" />
@endif

<div class="card autosur-toolbar-card autosur-request-toolbar border-0 shadow-sm mb-4">
    <div class="card-body d-flex flex-column flex-xl-row gap-3 align-items-xl-center justify-content-between">
        <div class="flex-grow-1">
            <p class="text-uppercase small fw-bold text-primary mb-1">{{ __('Prestations') }}</p>
            <h2 class="h4 fw-bold text-dark mb-2">{{ __('Pilotez les demandes, affectez les bons partenaires et gardez la file de traitement sous contrôle') }}</h2>
            <p class="text-muted mb-0">{{ __('Cette vue doit permettre de savoir en quelques secondes ce qui attend encore un devis, ce qui bloque au paiement et ce qui peut être clôturé.') }}</p>
        </div>

        <div class="autosur-request-toolbar__meta">
            <span class="badge text-bg-light border text-dark">{{ trans_choice(':count dossier|:count dossiers', $requests->count(), ['count' => $requests->count()]) }}</span>
            @if($unassignedRequests > 0)
                <span class="badge text-bg-warning">{{ trans_choice(':count sans partenaire|:count sans partenaire', $unassignedRequests, ['count' => $unassignedRequests]) }}</span>
            @endif
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="card content-card autosur-request-stat h-100">
            <div class="card-body">
                <span class="autosur-request-stat__label">{{ __('À chiffrer') }}</span>
                <strong class="autosur-request-stat__value">{{ $pendingRequests }}</strong>
                <span class="autosur-request-stat__copy">{{ __('Les dossiers qui attendent encore une prise en charge ou un devis.') }}</span>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card content-card autosur-request-stat h-100">
            <div class="card-body">
                <span class="autosur-request-stat__label">{{ __('Paiement attendu') }}</span>
                <strong class="autosur-request-stat__value">{{ $quotedRequests }}</strong>
                <span class="autosur-request-stat__copy">{{ __('Les devis envoyés qui ne sont pas encore confirmés côté client.') }}</span>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card content-card autosur-request-stat h-100">
            <div class="card-body">
                <span class="autosur-request-stat__label">{{ __('En traitement') }}</span>
                <strong class="autosur-request-stat__value">{{ $activeRequests }}</strong>
                <span class="autosur-request-stat__copy">{{ __('Les prestations payées qui demandent encore une clôture opérationnelle.') }}</span>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card content-card autosur-request-stat h-100">
            <div class="card-body">
                <span class="autosur-request-stat__label">{{ __('Sans partenaire') }}</span>
                <strong class="autosur-request-stat__value">{{ $unassignedRequests }}</strong>
                <span class="autosur-request-stat__copy">{{ __('Les dossiers qui demandent encore une affectation explicite ou un suivi direct.') }}</span>
            </div>
        </div>
    </div>
</div>

<div class="card content-card table-card border-0 shadow-sm overflow-hidden">
    <div class="card-header autosur-section-head bg-white border-bottom-0 pt-4 px-4">
        <div>
            <h5 class="card-title mb-1 fw-bold">{{ __('Vue opérationnelle') }}</h5>
            <p class="text-muted mb-0 small">{{ __('Chaque ligne affiche l’étape réelle du dossier, le partenaire en charge et la prochaine zone de friction potentielle.') }}</p>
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
            <h3 class="h5 fw-bold text-dark mb-2">{{ __('Aucune prestation pour le moment') }}</h3>
            <p class="autosur-client-path-empty__copy mb-0">{{ __('Les nouvelles demandes client apparaîtront ici dès qu’un devis ou une affectation devra être piloté.') }}</p>
        </div>
    @else
        <div class="table-responsive">
            <table class="table table-hover align-middle autosur-request-table mb-0">
                <thead class="bg-light">
                    <tr>
                        <th class="ps-4 text-secondary fw-semibold">{{ __('Demande') }}</th>
                        <th class="text-secondary fw-semibold">{{ __('Partenaire') }}</th>
                        <th class="text-secondary fw-semibold">{{ __('Étape') }}</th>
                        <th class="text-secondary fw-semibold">{{ __('Montant') }}</th>
                        <th class="text-secondary fw-semibold">{{ __('Ouverte le') }}</th>
                        <th class="text-secondary fw-semibold pe-4 text-end">{{ __('Action') }}</th>
                    </tr>
                </thead>
                <tbody class="border-top-0">
                    @forelse($requests as $req)
                        @php
                            $nextStep = match ($req->status) {
                                \App\Models\ServiceRequest::STATUS_PENDING => __('Un devis et une affectation partenaire peuvent encore être posés.'),
                                \App\Models\ServiceRequest::STATUS_QUOTED => __('Le dossier reste bloqué jusqu’à validation du paiement côté client.'),
                                \App\Models\ServiceRequest::STATUS_IN_PROGRESS => __('Le traitement peut être clôturé dès confirmation de l’exécution.'),
                                \App\Models\ServiceRequest::STATUS_COMPLETED => __('Le dossier est terminé et ne demande plus d’action.'),
                                default => __('Le dossier reste fermé tant qu’aucune réouverture n’est décidée.'),
                            };
                        @endphp
                        <tr>
                            <td class="ps-4">
                                <div class="autosur-request-table__title">{{ $req->referenceNumber() }} · <x-request.type-label :type="$req->type_prestation" /></div>
                                <span class="autosur-request-table__meta">
                                    {{ $req->publicContactName() ?? __('Visiteur public') }}
                                    @if($req->vehicle)
                                        · {{ $req->vehicle->immatriculation }}
                                    @endif
                                </span>
                            </td>
                            <td>
                                @if($req->partner)
                                    <div class="fw-semibold text-dark">{{ $req->partner->name }}</div>
                                    <div class="small text-muted">{{ $req->partner->email }}</div>
                                @else
                                    <x-ui.badge status="secondary" :label="__('Non assigné')" />
                                @endif
                            </td>
                            <td>
                                <x-request.status-badge :status="$req->status" />
                                <span class="autosur-request-next">{{ $nextStep }}</span>
                            </td>
                            <td>
                                @if($req->amount)
                                    <span class="fw-bold text-dark">{{ number_format($req->amount, 0, ',', ' ') }} FCFA</span>
                                @else
                                    <span class="text-muted small">{{ __('Montant à définir') }}</span>
                                @endif
                            </td>
                            <td>
                                <div class="fw-semibold text-dark">{{ $req->created_at?->format('d/m/Y') ?? __('Date indisponible') }}</div>
                                <div class="small text-muted">{{ $req->created_at?->format('H:i') ?? '—' }}</div>
                            </td>
                            <td class="pe-4 text-end">
                                <a href="{{ route('admin.requests.show', $req) }}" class="btn btn-sm btn-light border text-primary fw-semibold rounded-pill px-3">
                                    {{ __('Piloter') }}
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-5 text-muted">{{ __('Aucune prestation trouvée.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection
