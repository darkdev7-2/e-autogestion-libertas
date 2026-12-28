@extends('layouts.client')

@section('header', __('Détails de la prestation'))

@section('breadcrumb')
    <x-breadcrumb :items="[
        ['label' => __('Tableau de bord'), 'url' => route('client.dashboard')],
        ['label' => __('Prestations'), 'url' => route('client.requests.index')],
        ['label' => __('Demande') . ' ' . $serviceRequest->referenceNumber()],
    ]" />
@endsection

@section('content')
    @php
        $noCharge = $serviceRequest->hasNoChargeQuote();
        $nextStep = match ($serviceRequest->status) {
            \App\Models\ServiceRequest::STATUS_PENDING => __('Nous préparons le devis. Aucun paiement n’est attendu tant que le chiffrage n’est pas revenu.'),
            \App\Models\ServiceRequest::STATUS_QUOTED => $noCharge ? __('Confirmez cette prestation incluse pour lancer le traitement.') : __('Le dossier est prêt côté équipe. Il s’ouvrira au traitement dès confirmation de votre paiement.'),
            \App\Models\ServiceRequest::STATUS_IN_PROGRESS => $noCharge ? __('Vous avez confirmé la prestation. L’équipe peut maintenant la traiter.') : __('Le paiement est confirmé. L’équipe peut maintenant exécuter la prestation jusqu’à sa clôture.'),
            \App\Models\ServiceRequest::STATUS_COMPLETED => __('Le dossier est terminé et conservé ici comme trace de suivi.'),
            default => __('Le dossier est fermé pour le moment.'),
        };
    @endphp

    @if (session('success'))
        <x-ui.flash class="mb-4" type="success" :message="session('success')" />
    @endif

    <div class="card autosur-toolbar-card autosur-request-toolbar autosur-client-path-toolbar border-0 shadow-sm mb-4">
        <div class="card-body d-flex flex-column flex-xl-row gap-3 align-items-xl-center justify-content-between">
            <div class="flex-grow-1">
                <p class="text-uppercase small fw-bold text-primary mb-1">{{ __('Prestations') }}</p>
                <h2 class="h4 fw-bold text-dark mb-2">{{ __('Demande') . ' ' . $serviceRequest->referenceNumber() }}</h2>
                <p class="text-muted mb-0">{{ __('Retrouvez le détail du dossier, son montant et la prochaine action attendue sans quitter votre espace.') }}</p>
            </div>

            <div class="autosur-request-toolbar__meta">
                <x-request.status-badge :status="$serviceRequest->status" :no-charge="$noCharge" />
                <a href="{{ route('client.requests.index') }}" class="btn btn-outline-primary fw-semibold">
                    {{ __('Revenir à la liste') }}
                </a>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-xl-8">
            <div class="card content-card autosur-request-side-card border-0 shadow-sm mb-4">
                <div class="card-body p-4">
                    <p class="autosur-request-kicker mb-2">{{ __('Demande enregistrée') }}</p>
                    <h3 class="h5 fw-bold text-dark mb-4">{{ __('Ce que vous nous avez confié') }}</h3>

                    <div class="autosur-request-detail-grid">
                        <div class="autosur-request-detail-grid__item">
                            <span class="autosur-request-detail-grid__label">{{ __('Type de prestation') }}</span>
                            <div class="autosur-request-detail-grid__value"><x-request.type-label :type="$serviceRequest->type_prestation" /></div>
                        </div>

                        <div class="autosur-request-detail-grid__item">
                            <span class="autosur-request-detail-grid__label">{{ __('Créée le') }}</span>
                            <div class="autosur-request-detail-grid__value">{{ $serviceRequest->created_at?->format('d/m/Y à H:i') ?? __('Date indisponible') }}</div>
                        </div>

                        @if($serviceRequest->vehicle || $serviceRequest->publicServiceRequest)
                            <div class="autosur-request-detail-grid__item">
                                <span class="autosur-request-detail-grid__label">{{ __('Véhicule concerné') }}</span>
                                <div class="autosur-request-detail-grid__value">
                                    {{ implode(' · ', array_filter([
                                        $serviceRequest->vehicleTypeLabel(),
                                        $serviceRequest->vehicle?->immatriculation ?? $serviceRequest->publicServiceRequest?->immatriculation,
                                        trim(($serviceRequest->vehicle?->make ?? $serviceRequest->publicServiceRequest?->vehicle_make).' '.($serviceRequest->vehicle?->model ?? $serviceRequest->publicServiceRequest?->vehicle_model)),
                                    ])) }}
                                </div>
                            </div>
                        @endif

                        @if ($serviceRequest->isRenewal())
                            <div class="autosur-request-detail-grid__item">
                                <span class="autosur-request-detail-grid__label">{{ __('Pièce à renouveler') }}</span>
                                <div class="autosur-request-detail-grid__value">
                                    {{ $serviceRequest->renewalDocument?->vehicleDocumentLabel() ?? __('Document') }} ·
                                    <time datetime="{{ $serviceRequest->renewal_expires_on->toDateString() }}">{{ $serviceRequest->renewal_expires_on->format('d/m/Y') }}</time>
                                </div>
                            </div>
                        @endif

                        <div class="autosur-request-detail-grid__item autosur-request-detail-grid__item--full">
                            <span class="autosur-request-detail-grid__label">{{ __('Votre besoin') }}</span>
                            <div class="autosur-request-detail-grid__value">{{ $serviceRequest->description }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-4 order-first order-xl-0">
            <div class="autosur-request-aside-stack">
                <div class="card content-card autosur-request-side-card autosur-request-action-card border-0 shadow-sm">
                    <div class="card-body p-4">
                        <p class="autosur-request-kicker mb-2">{{ __('Prochaine étape') }}</p>
                        <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
                            <h3 class="h5 fw-bold text-dark mb-0">{{ __('Statut du dossier') }}</h3>
                            <x-request.status-badge :status="$serviceRequest->status" :no-charge="$noCharge" />
                        </div>

                        @if ($serviceRequest->amount !== null)
                            <div class="mb-3">
                                <x-request.quote-breakdown :service-request="$serviceRequest" />
                            </div>
                        @endif

                        <div class="autosur-request-note mb-3">{{ $nextStep }}</div>

                        @can('pay', $serviceRequest)
                            <a href="{{ route('client.requests.pay', $serviceRequest) }}" class="btn btn-primary rounded-pill px-4 shadow-sm w-100">
                                <i class="bi bi-credit-card me-2"></i>{{ __('Payer maintenant') }}
                            </a>
                        @endcan
                        @can('acceptIncluded', $serviceRequest)
                            <form method="POST" action="{{ route('client.requests.accept-included', $serviceRequest) }}">
                                @csrf
                                <button class="btn btn-primary rounded-pill px-4 shadow-sm w-100" type="submit">
                                    {{ __('Confirmer la prestation') }}
                                </button>
                            </form>
                        @endcan
                    </div>
                </div>

                <div class="card content-card autosur-request-side-card border-0 shadow-sm">
                    <div class="card-body p-4">
                        <p class="autosur-request-kicker mb-2">{{ __('Suivi du parcours') }}</p>
                        <h3 class="h5 fw-bold text-dark mb-3">{{ __('Où en est la prestation') }}</h3>
                        <x-request.progress :status="$serviceRequest->status" :no-charge="$noCharge" />
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
