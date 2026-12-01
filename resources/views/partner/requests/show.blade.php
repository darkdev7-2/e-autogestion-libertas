@extends('layouts.client')

@section('header', __('Détails de la prestation'))

@section('breadcrumb')
    <x-breadcrumb :items="[
        ['label' => __('Tableau de bord'), 'url' => route('partner.dashboard')],
        ['label' => __('Prestations'), 'url' => route('partner.requests.index')],
        ['label' => __('Demande') . ' ' . $serviceRequest->referenceNumber()],
    ]" />
@endsection

@section('content')
@php
    $nextStep = match ($serviceRequest->status) {
        \App\Models\ServiceRequest::STATUS_PENDING => __('Posez le chiffrage quand il est prêt. Le dossier vous reviendra ensuite après paiement du client.'),
        \App\Models\ServiceRequest::STATUS_QUOTED => __('Le client doit encore confirmer le paiement. Aucun traitement ne doit démarrer avant ce retour.'),
        \App\Models\ServiceRequest::STATUS_IN_PROGRESS => __('Le règlement est validé, vous pouvez exécuter la prestation puis clôturer le dossier.'),
        \App\Models\ServiceRequest::STATUS_COMPLETED => __('Le traitement est terminé, il reste seulement une trace de suivi.'),
        default => __('Le dossier est actuellement hors traitement.'),
    };
@endphp

<div class="card autosur-toolbar-card autosur-request-toolbar autosur-client-path-toolbar border-0 shadow-sm mb-4">
    <div class="card-body d-flex flex-column flex-xl-row gap-3 align-items-xl-center justify-content-between">
        <div class="flex-grow-1">
            <p class="text-uppercase small fw-bold text-primary mb-1">{{ __('Prestations partenaire') }}</p>
            <h2 class="h4 fw-bold text-dark mb-2">{{ __('Demande') . ' ' . $serviceRequest->referenceNumber() }}</h2>
            <p class="text-muted mb-0">{{ __('Retrouvez le contexte client, le montant du dossier et l’étape exacte à traiter depuis votre file de travail.') }}</p>
        </div>

        <div class="autosur-request-toolbar__meta">
            <x-request.status-badge :status="$serviceRequest->status" />
            @if($serviceRequest->partner_id === auth()->id())
                <span class="badge text-bg-light border text-dark">{{ __('Assigné à vous') }}</span>
            @else
                <span class="badge text-bg-light border text-dark">{{ __('Disponible sur un véhicule confié') }}</span>
            @endif
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-xl-8">
        <div class="card content-card autosur-request-side-card border-0 shadow-sm mb-4">
            <div class="card-body p-4">
                <p class="autosur-request-kicker mb-2">{{ __('Contexte client') }}</p>
                <h3 class="h5 fw-bold text-dark mb-4">{{ __('Informations utiles avant traitement') }}</h3>

                <div class="autosur-request-detail-grid">
                    <div class="autosur-request-detail-grid__item">
                        <span class="autosur-request-detail-grid__label">{{ __('Client') }}</span>
                        <div class="autosur-request-detail-grid__value">
                            {{ $serviceRequest->publicContactName() ?? __('Visiteur public') }}
                            <div class="small text-muted">{{ $serviceRequest->publicContactEmail() ?? $serviceRequest->publicContactPhone() ?? __('Sans contact numérique') }}</div>
                        </div>
                    </div>

                    <div class="autosur-request-detail-grid__item">
                        <span class="autosur-request-detail-grid__label">{{ __('Type de prestation') }}</span>
                        <div class="autosur-request-detail-grid__value"><x-request.type-label :type="$serviceRequest->type_prestation" /></div>
                    </div>

                    @if($serviceRequest->vehicle)
                        <div class="autosur-request-detail-grid__item">
                            <span class="autosur-request-detail-grid__label">{{ __('Véhicule concerné') }}</span>
                            <div class="autosur-request-detail-grid__value">{{ $serviceRequest->vehicle->immatriculation }} · {{ $serviceRequest->vehicle->make }} {{ $serviceRequest->vehicle->model }}</div>
                        </div>
                    @endif

                    <div class="autosur-request-detail-grid__item">
                        <span class="autosur-request-detail-grid__label">{{ __('Créée le') }}</span>
                        <div class="autosur-request-detail-grid__value">{{ $serviceRequest->created_at?->format('d/m/Y à H:i') ?? __('Date indisponible') }}</div>
                    </div>

                    <div class="autosur-request-detail-grid__item autosur-request-detail-grid__item--full">
                        <span class="autosur-request-detail-grid__label">{{ __('Demande formulée') }}</span>
                        <div class="autosur-request-detail-grid__value">{{ $serviceRequest->description }}</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-4">
        <div class="autosur-request-aside-stack">
            <div class="card content-card autosur-request-side-card autosur-request-action-card border-0 shadow-sm">
                <div class="card-body p-4">
                    <p class="autosur-request-kicker mb-2">{{ __('Action attendue') }}</p>
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
                        <h3 class="h5 fw-bold text-dark mb-0">{{ __('Pilotage du dossier') }}</h3>
                        <x-request.status-badge :status="$serviceRequest->status" />
                    </div>

                    @if($serviceRequest->amount)
                        <div class="autosur-request-amount mb-3">{{ number_format($serviceRequest->amount, 0, ',', ' ') }} FCFA</div>
                    @endif

                    <div class="autosur-request-note mb-3">{{ $nextStep }}</div>

                    @if($serviceRequest->status === \App\Models\ServiceRequest::STATUS_PENDING)
                        <form action="{{ route('partner.requests.quote', $serviceRequest) }}" method="POST" class="d-grid gap-3">
                            @csrf
                            <div>
                                <label class="form-label fw-semibold">{{ __('Montant du devis (FCFA)') }}</label>
                                <input type="number" name="amount" class="form-control form-control-lg text-center fw-bold" required min="100" step="1" placeholder="{{ __('Ex : 15 000') }}" value="{{ old('amount') }}">
                                @error('amount')
                                    <div class="text-danger small mt-2">{{ $message }}</div>
                                @enderror
                            </div>
                            <button type="submit" class="btn btn-warning w-100 fw-bold shadow-sm">
                                <i class="bi bi-send me-2"></i>{{ __('Émettre le devis') }}
                            </button>
                        </form>
                    @elseif($serviceRequest->status === \App\Models\ServiceRequest::STATUS_IN_PROGRESS)
                        <form action="{{ route('partner.requests.complete', $serviceRequest) }}" method="POST">
                            @csrf
                            <button class="btn btn-success w-100 fw-bold shadow-sm">
                                <i class="bi bi-check2-circle me-2"></i>{{ __('Marquer comme terminée') }}
                            </button>
                        </form>
                    @endif
                </div>
            </div>

            <div class="card content-card autosur-request-side-card border-0 shadow-sm">
                <div class="card-body p-4">
                    <p class="autosur-request-kicker mb-2">{{ __('Suivi du parcours') }}</p>
                    <h3 class="h5 fw-bold text-dark mb-3">{{ __('Étapes de la prestation') }}</h3>
                    <x-request.progress :status="$serviceRequest->status" />
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
