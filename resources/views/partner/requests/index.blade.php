@extends('layouts.client')

@section('header', __('Prestations partenaire'))

@section('breadcrumb')
    <x-breadcrumb :items="[
        ['label' => __('Tableau de bord'), 'url' => route('partner.dashboard')],
        ['label' => __('Prestations')],
    ]" />
@endsection

@section('content')
@php
    $pendingRequests = $requests->where('status', \App\Models\ServiceRequest::STATUS_PENDING)->count();
    $activeRequests = $requests->where('status', \App\Models\ServiceRequest::STATUS_IN_PROGRESS)->count();
    $completedRequests = $requests->where('status', \App\Models\ServiceRequest::STATUS_COMPLETED)->count();
@endphp

<div class="card autosur-toolbar-card autosur-request-toolbar autosur-client-path-toolbar border-0 shadow-sm mb-4">
    <div class="card-body d-flex flex-column flex-xl-row gap-3 align-items-xl-center justify-content-between">
        <div class="flex-grow-1">
            <p class="text-uppercase small fw-bold text-primary mb-1">{{ __('Prestations partenaire') }}</p>
            <h2 class="h4 fw-bold text-dark mb-2">{{ __('Retrouvez les dossiers confiés, proposez le devis, puis clôturez les prestations déjà réglées') }}</h2>
            <p class="text-muted mb-0">{{ __('Cette file de travail vous montre ce qui attend encore un chiffrage, ce qui a déjà été payé et ce qui peut être fermé proprement.') }}</p>
        </div>

        <div class="autosur-request-toolbar__meta">
            <span class="badge text-bg-light border text-dark">{{ trans_choice(':count dossier visible|:count dossiers visibles', $requests->count(), ['count' => $requests->count()]) }}</span>
            @if($pendingRequests > 0)
                <span class="badge text-bg-warning">{{ trans_choice(':count devis à poser|:count devis à poser', $pendingRequests, ['count' => $pendingRequests]) }}</span>
            @endif
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card content-card autosur-request-stat h-100">
            <div class="card-body">
                <span class="autosur-request-stat__label">{{ __('À deviser') }}</span>
                <strong class="autosur-request-stat__value">{{ $pendingRequests }}</strong>
                <span class="autosur-request-stat__copy">{{ __('Les demandes encore en attente de votre chiffrage ou de votre prise en main.') }}</span>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card content-card autosur-request-stat h-100">
            <div class="card-body">
                <span class="autosur-request-stat__label">{{ __('À traiter') }}</span>
                <strong class="autosur-request-stat__value">{{ $activeRequests }}</strong>
                <span class="autosur-request-stat__copy">{{ __('Les prestations payées que vous pouvez exécuter dès maintenant.') }}</span>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card content-card autosur-request-stat h-100">
            <div class="card-body">
                <span class="autosur-request-stat__label">{{ __('Clôturées') }}</span>
                <strong class="autosur-request-stat__value">{{ $completedRequests }}</strong>
                <span class="autosur-request-stat__copy">{{ __('Les dossiers déjà terminés et conservés comme historique de traitement.') }}</span>
            </div>
        </div>
    </div>
</div>

<div class="card content-card table-card border-0 shadow-sm overflow-hidden">
    <div class="card-header autosur-section-head bg-white border-bottom-0 pt-4 px-4">
        <div>
            <h5 class="card-title mb-1 fw-bold">{{ __('File de traitement') }}</h5>
            <p class="text-muted mb-0 small">{{ __('Chaque ligne vous indique si vous devez chiffrer, attendre le paiement ou clôturer le dossier.') }}</p>
        </div>
        <span class="badge text-bg-light border text-dark autosur-client-path-count">
            {{ trans_choice(':count dossier|:count dossiers', $requests->count(), ['count' => $requests->count()]) }}
        </span>
    </div>

    @if($requests->isEmpty())
        <div class="autosur-client-path-empty">
            <div class="autosur-client-path-empty__icon">
                <i class="bi bi-briefcase"></i>
            </div>
            <h3 class="h5 fw-bold text-dark mb-2">{{ __('Aucune prestation à traiter') }}</h3>
            <p class="autosur-client-path-empty__copy mb-0">{{ __('Les nouveaux dossiers confiés à votre périmètre apparaîtront ici dès qu’ils demanderont votre intervention.') }}</p>
        </div>
    @else
        <div class="table-responsive">
            <table class="table table-hover align-middle autosur-request-table mb-0">
                <thead class="bg-light">
                    <tr>
                        <th class="ps-4 text-secondary fw-semibold">{{ __('Dossier') }}</th>
                        <th class="text-secondary fw-semibold">{{ __('Étape') }}</th>
                        <th class="text-secondary fw-semibold">{{ __('Montant') }}</th>
                        <th class="text-secondary fw-semibold">{{ __('Client') }}</th>
                        <th class="text-secondary fw-semibold pe-4 text-end">{{ __('Action') }}</th>
                    </tr>
                </thead>
                <tbody class="border-top-0">
                    @forelse($requests as $req)
                        @php
                            $nextStep = match ($req->status) {
                                \App\Models\ServiceRequest::STATUS_PENDING => __('Préparez votre montant et transmettez le devis.'),
                                \App\Models\ServiceRequest::STATUS_QUOTED => __('Le client doit encore confirmer le paiement depuis son espace.'),
                                \App\Models\ServiceRequest::STATUS_IN_PROGRESS => __('La prestation peut maintenant être exécutée puis clôturée.'),
                                \App\Models\ServiceRequest::STATUS_COMPLETED => __('Le dossier est fermé, vous pouvez seulement le relire si besoin.'),
                                default => __('Le dossier est actuellement hors traitement.'),
                            };
                        @endphp
                        <tr>
                            <td class="ps-4">
                                <div class="autosur-request-table__title">{{ $req->referenceNumber() }} · <x-request.type-label :type="$req->type_prestation" /></div>
                                @if($req->vehicle)
                                    <span class="autosur-request-table__meta">{{ $req->vehicle->immatriculation }}</span>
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
                                    <span class="text-muted small">{{ __('Montant non défini') }}</span>
                                @endif
                            </td>
                            <td>
                                <div class="fw-semibold text-dark">{{ $req->publicContactName() ?? __('Visiteur public') }}</div>
                                <div class="small text-muted">{{ $req->publicContactEmail() ?? $req->publicContactPhone() ?? __('Sans contact numérique') }}</div>
                            </td>
                            <td class="pe-4 text-end">
                                <a href="{{ route('partner.requests.show', $req) }}" class="btn btn-sm btn-light border text-primary fw-semibold rounded-pill px-3">
                                    {{ __('Ouvrir') }}
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-5 text-muted">{{ __('Aucune prestation trouvée.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection
