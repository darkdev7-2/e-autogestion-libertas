@extends('layouts.client')

@section('header', __('Mes Documents'))

@section('breadcrumb')
    <x-breadcrumb :items="[['label' => __('Mes Documents')]]" />
@endsection

@section('content')
    @php
        $typeLabel = [
            'carte_grise' => __('Carte grise'),
            'assurance' => __('Assurance'),
            'visite_technique' => __('Visite technique'),
            'vignette' => __('Vignette'),
            'permis' => __('Permis de conduire'),
            'autre' => __('Autre'),
        ];

        $visibleDocuments = $documents->getCollection()->values();
        $trackedVehicles = $visibleDocuments->pluck('vehicle_id')->filter()->unique()->count();
        $documentsNeedingAction = $visibleDocuments
            ->filter(fn ($document) => in_array($document->computed_status, ['expired', 'expiring_soon'], true))
            ->values();
        $expiredCount = $visibleDocuments->where('computed_status', 'expired')->count();
        $expiringCount = $visibleDocuments->where('computed_status', 'expiring_soon')->count();
        $validCount = $visibleDocuments->where('computed_status', 'valid')->count();
    @endphp

    <div class="row g-4 mb-4">
        <div class="col-xl-8">
            <div class="card autosur-priority-card border-0 h-100">
                <div class="card-body p-4 p-lg-5 d-flex flex-column flex-lg-row justify-content-between gap-4">
                    <div class="autosur-priority-copy">
                        <span class="badge rounded-pill text-bg-light text-dark fw-bold mb-3">{{ __('Mes Documents') }}</span>
                        @if($documents->isEmpty())
                            <h2 class="display-6 fw-bold text-white mb-3">{{ __('Ajoutez vos premières pièces à suivre') }}</h2>
                            <p class="text-white text-opacity-75 mb-0">
                                {{ __('Commencez par les documents qui conditionnent votre conformité. AutoSûr vous aidera ensuite à suivre les renouvellements utiles.') }}
                            </p>
                        @elseif($documentsNeedingAction->isNotEmpty())
                            <h2 class="display-6 fw-bold text-white mb-3">
                                {{ trans_choice('{1} 1 document demande une action|[2,*] :count documents demandent une action', $documentsNeedingAction->count(), ['count' => $documentsNeedingAction->count()]) }}
                            </h2>
                            <p class="text-white text-opacity-75 mb-0">
                                {{ __('Traitez d’abord les pièces expirées ou proches de l’expiration. Le reste de votre bibliothèque suit ensuite naturellement.') }}
                            </p>
                        @else
                            <h2 class="display-6 fw-bold text-white mb-3">{{ __('Tous vos documents utiles sont à jour') }}</h2>
                            <p class="text-white text-opacity-75 mb-0">
                                {{ __('Gardez ce tableau comme repère rapide pour retrouver vos pièces, vérifier leur statut et ajouter les prochains documents à suivre.') }}
                            </p>
                        @endif

                        <div class="d-flex flex-wrap gap-2 mt-4">
                            <a href="{{ route('documents.create') }}" class="btn btn-light fw-bold">
                                <i class="bi bi-plus-lg me-1"></i>{{ __('Ajouter un document') }}
                            </a>
                            <a href="{{ route('vehicles.index') }}" class="btn btn-outline-light fw-semibold">
                                {{ __('Voir mes véhicules') }}
                            </a>
                        </div>
                    </div>

                    <div class="autosur-priority-rail flex-shrink-0">
                        <div class="autosur-priority-rail-item">
                            <span>{{ __('À renouveler') }}</span>
                            <strong>{{ $documentsNeedingAction->count() }}</strong>
                        </div>
                        <div class="autosur-priority-rail-item">
                            <span>{{ __('Expirés') }}</span>
                            <strong>{{ $expiredCount }}</strong>
                        </div>
                        <div class="autosur-priority-rail-item">
                            <span>{{ __('Bientôt expirés') }}</span>
                            <strong>{{ $expiringCount }}</strong>
                        </div>
                        <div class="autosur-priority-rail-item">
                            <span>{{ __('Véhicules couverts') }}</span>
                            <strong>{{ $trackedVehicles }}</strong>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-4">
            <div class="card content-card h-100">
                <div class="card-body">
                    <p class="text-uppercase small fw-bold text-primary mb-3">{{ __('Vue rapide') }}</p>
                    <dl class="autosur-overview-list mb-0">
                        <div>
                            <dt>{{ __('Pièces suivies') }}</dt>
                            <dd>{{ $documents->total() }}</dd>
                        </div>
                        <div>
                            <dt>{{ __('En règle') }}</dt>
                            <dd>{{ $validCount }}</dd>
                        </div>
                        <div>
                            <dt>{{ __('À traiter') }}</dt>
                            <dd>{{ $documentsNeedingAction->count() }}</dd>
                        </div>
                        <div>
                            <dt>{{ __('Véhicules couverts') }}</dt>
                            <dd>{{ $trackedVehicles }}</dd>
                        </div>
                    </dl>
                </div>
            </div>
        </div>
    </div>

    @if($documents->isEmpty())
        <div class="card content-card table-card">
            <div class="card-body py-5">
                <x-ui.empty-state
                    :title="__('Aucun document')"
                    :description="__('Ajoutez vos documents administratifs pour recevoir des rappels d\'expiration.')"
                    icon="bi-file-earmark-text"
                >
                    <a href="{{ route('documents.create') }}" class="btn btn-primary fw-bold">{{ __('Ajouter un document') }}</a>
                </x-ui.empty-state>
            </div>
        </div>
    @else
        @if($documentsNeedingAction->isNotEmpty())
            <div class="card content-card table-card mb-4">
                <div class="card-header d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2">
                    <div>
                        <h5 class="card-title float-none fw-bold mb-0">{{ __('À renouveler en priorité') }}</h5>
                        <p class="small text-muted mb-0">{{ __('Les documents qui demandent votre prochaine action immédiate.') }}</p>
                    </div>
                    <a href="{{ route('client.reminders.index') }}" class="btn btn-outline-secondary btn-sm fw-semibold">{{ __('Voir les rappels') }}</a>
                </div>
                <div class="list-group list-group-flush autosur-action-list">
                    @foreach($documentsNeedingAction->take(4) as $document)
                        @php $expiryDate = $document->expiry_date?->timezone('Africa/Porto-Novo'); @endphp
                        <div class="list-group-item">
                            <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3">
                                <div class="min-w-0">
                                    <div class="d-flex align-items-center flex-wrap gap-2 mb-1">
                                        <p class="fw-semibold mb-0">{{ $typeLabel[$document->type] ?? ucfirst(str_replace('_', ' ', $document->type)) }}</p>
                                        <x-ui.badge :status="$document->computed_status" />
                                    </div>
                                    <p class="small text-muted mb-1">
                                        @if($document->vehicle?->immatriculation)
                                            <span class="font-monospace">{{ strtoupper($document->vehicle->immatriculation) }}</span> ·
                                        @endif
                                        {{ $document->title ?: __('Document sans libellé') }}
                                    </p>
                                    <p class="small mb-0 {{ $document->computed_status === 'expired' ? 'text-danger' : 'text-muted' }}">
                                        @if($expiryDate)
                                            {{ $document->computed_status === 'expired'
                                                ? __('Expiré depuis le :date', ['date' => $expiryDate->format('d/m/Y')])
                                                : __('Expire le :date', ['date' => $expiryDate->format('d/m/Y')]) }}
                                        @else
                                            {{ __('Date d’expiration non renseignée') }}
                                        @endif
                                    </p>
                                </div>
                                <div class="d-flex flex-wrap gap-2">
                                    <a href="{{ route('documents.renew', $document) }}" class="btn btn-primary btn-sm fw-bold">{{ __('Renouveler') }}</a>
                                    <a href="{{ route('documents.show', $document) }}" class="btn btn-outline-secondary btn-sm fw-semibold">{{ __('Ouvrir la pièce') }}</a>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <div class="card content-card table-card">
            <div class="card-header d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2">
                <div>
                    <h5 class="card-title float-none fw-bold mb-0">{{ __('Bibliothèque documentaire') }}</h5>
                    <p class="small text-muted mb-0">{{ __('Retrouvez vos pièces, leur statut et les actions possibles depuis un seul tableau.') }}</p>
                </div>
                <span class="badge text-bg-light text-dark fw-semibold">{{ __(':count document(s)', ['count' => $documents->total()]) }}</span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="small text-uppercase text-muted">{{ __('Document') }}</th>
                            <th class="small text-uppercase text-muted">{{ __('Véhicule') }}</th>
                            <th class="small text-uppercase text-muted">{{ __('Statut') }}</th>
                            <th class="small text-uppercase text-muted">{{ __('Expiration') }}</th>
                            <th class="small text-uppercase text-muted text-end">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($documents as $document)
                            @php $documentStatus = $document->computed_status; @endphp
                            <tr>
                                <td>
                                    <p class="fw-semibold mb-0">{{ $typeLabel[$document->type] ?? ucfirst(str_replace('_', ' ', $document->type)) }}</p>
                                    @if($document->title)
                                        <p class="small text-muted mb-0">{{ $document->title }}</p>
                                    @endif
                                </td>
                                <td>
                                    @if($document->vehicle)
                                        <a href="{{ route('vehicles.show', $document->vehicle) }}" class="badge text-bg-light text-dark font-monospace fw-bold text-decoration-none">
                                            {{ strtoupper($document->vehicle->immatriculation) }}
                                        </a>
                                    @else
                                        <span class="text-muted small">{{ __('—') }}</span>
                                    @endif
                                </td>
                                <td><x-ui.badge :status="$documentStatus" /></td>
                                <td class="small text-muted">{{ $document->expiry_date?->timezone('Africa/Porto-Novo')->format('d/m/Y') ?? __('—') }}</td>
                                <td class="text-end">
                                    <div class="d-flex justify-content-end flex-wrap gap-3">
                                        @if(in_array($documentStatus, ['expired', 'expiring_soon'], true))
                                            <a href="{{ route('documents.renew', $document) }}" class="small fw-semibold text-primary">{{ __('Renouveler') }}</a>
                                        @endif
                                        <a href="{{ route('documents.show', $document) }}" class="small fw-semibold text-primary">{{ __('Ouvrir') }}</a>
                                        <a href="{{ route('documents.download', $document) }}" class="small fw-semibold text-success">{{ __('Télécharger') }}</a>
                                        <a href="{{ route('documents.edit', $document) }}" class="small fw-semibold text-warning">{{ __('Modifier') }}</a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if($documents->hasPages())
                <div class="p-3 border-top">{{ $documents->links() }}</div>
            @endif
        </div>
    @endif
@endsection
