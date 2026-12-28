@extends('layouts.client')

@section('header', __('Mes Véhicules'))

@section('breadcrumb')
    <x-breadcrumb :items="[['label' => __('Mes Véhicules')]]" />
@endsection

@section('content')
    @php
        $typeLabel = [
            'auto' => __('Automobile'),
            'moto' => __('Moto'),
            'tricycle' => __('Tricycle'),
            'camion' => __('Camion'),
        ];

        $visibleVehicles = $vehicles->getCollection()->values();
        $linkedDocuments = $visibleVehicles->sum(fn ($vehicle) => $vehicle->documents->count());
        $renewalsToMonitor = $visibleVehicles->sum(
            fn ($vehicle) => $vehicle->documents
                ->filter(fn ($document) => in_array($document->computed_status, ['expired', 'expiring_soon'], true))
                ->count()
        );
        $vehiclesNeedingAttention = $visibleVehicles
            ->filter(function ($vehicle): bool {
                return $vehicle->documents
                    ->contains(fn ($document) => in_array($document->computed_status, ['expired', 'expiring_soon'], true));
            })
            ->values();
    @endphp

    <div class="row g-4 mb-4">
        <div class="col-xl-8">
            <div class="card autosur-priority-card border-0 h-100">
                <div class="card-body p-4 p-lg-5 d-flex flex-column flex-lg-row justify-content-between gap-4">
                    <div class="autosur-priority-copy">
                        <span class="badge rounded-pill text-bg-light text-dark fw-bold mb-3">{{ __('Mes Véhicules') }}</span>
                        @if($vehicles->isEmpty())
                            <h2 class="display-6 fw-bold text-white mb-3">{{ __('Commencez par enregistrer votre premier véhicule') }}</h2>
                            <p class="text-white text-opacity-75 mb-0">
                                {{ __('Votre espace devient utile dès que vous reliez un véhicule à ses documents. C’est la base de tout le suivi AutoSûr.') }}
                            </p>
                        @elseif($vehiclesNeedingAttention->isNotEmpty())
                            <h2 class="display-6 fw-bold text-white mb-3">
                                {{ trans_choice('{1} 1 véhicule demande une attention|[2,*] :count véhicules demandent une attention', $vehiclesNeedingAttention->count(), ['count' => $vehiclesNeedingAttention->count()]) }}
                            </h2>
                            <p class="text-white text-opacity-75 mb-0">
                                {{ __('Repérez d’abord les véhicules liés à des pièces expirées ou proches de l’expiration, puis ouvrez le bon dossier pour agir.') }}
                            </p>
                        @else
                            <h2 class="display-6 fw-bold text-white mb-3">{{ __('Votre parc est sous contrôle') }}</h2>
                            <p class="text-white text-opacity-75 mb-0">
                                {{ __('Utilisez cette page pour retrouver chaque véhicule, vérifier les pièces liées et ouvrir rapidement le bon dossier.') }}
                            </p>
                        @endif

                        <div class="d-flex flex-wrap gap-2 mt-4">
                            <a href="{{ route('vehicles.create') }}" class="btn btn-light fw-bold">
                                <i class="bi bi-plus-lg me-1"></i>{{ __('Nouveau véhicule') }}
                            </a>
                            <a href="{{ route('documents.index') }}" class="btn btn-outline-light fw-semibold">{{ __('Voir mes documents') }}</a>
                        </div>
                    </div>

                    <div class="autosur-priority-rail flex-shrink-0">
                        <div class="autosur-priority-rail-item">
                            <span>{{ __('Véhicules suivis') }}</span>
                            <strong>{{ $vehicles->total() }}</strong>
                        </div>
                        <div class="autosur-priority-rail-item">
                            <span>{{ __('Pièces liées') }}</span>
                            <strong>{{ $linkedDocuments }}</strong>
                        </div>
                        <div class="autosur-priority-rail-item">
                            <span>{{ __('À renouveler') }}</span>
                            <strong>{{ $renewalsToMonitor }}</strong>
                        </div>
                        <div class="autosur-priority-rail-item">
                            <span>{{ __('Avec alerte') }}</span>
                            <strong>{{ $vehiclesNeedingAttention->count() }}</strong>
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
                        @if ($planUsage !== null)
                            <div>
                                <dt>{{ $planUsage['label'] }}</dt>
                                <dd>{{ __(':used sur :limit véhicules actifs', $planUsage) }}</dd>
                            </div>
                        @endif
                        <div>
                            <dt>{{ __('Véhicules suivis') }}</dt>
                            <dd>{{ $vehicles->total() }}</dd>
                        </div>
                        <div>
                            <dt>{{ __('Documents liés') }}</dt>
                            <dd>{{ $linkedDocuments }}</dd>
                        </div>
                        <div>
                            <dt>{{ __('À renouveler') }}</dt>
                            <dd>{{ $renewalsToMonitor }}</dd>
                        </div>
                        <div>
                            <dt>{{ __('Avec alerte') }}</dt>
                            <dd>{{ $vehiclesNeedingAttention->count() }}</dd>
                        </div>
                    </dl>
                </div>
            </div>
        </div>
    </div>

    @if($vehicles->isEmpty())
        <div class="card content-card">
            <div class="card-body py-5">
                <x-ui.empty-state
                    :title="__('Aucun véhicule enregistré')"
                    :description="__('Ajoutez votre premier véhicule pour gérer vos documents.')"
                    icon="bi-truck"
                >
                    <a href="{{ route('vehicles.create') }}" class="btn btn-primary fw-bold">{{ __('Ajouter un véhicule') }}</a>
                </x-ui.empty-state>
            </div>
        </div>
    @else
        @if($vehiclesNeedingAttention->isNotEmpty())
            <div class="card content-card table-card mb-4">
                <div class="card-header d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2">
                    <div>
                        <h5 class="card-title float-none fw-bold mb-0">{{ __('À surveiller d’abord') }}</h5>
                        <p class="small text-muted mb-0">{{ __('Les dossiers véhicule qui demandent le plus vite une vérification ou un renouvellement.') }}</p>
                    </div>
                    <a href="{{ route('documents.index') }}" class="btn btn-outline-secondary btn-sm fw-semibold">{{ __('Voir les documents') }}</a>
                </div>
                <div class="list-group list-group-flush autosur-action-list">
                    @foreach($vehiclesNeedingAttention->take(4) as $vehicle)
                        @php
                            $expiredDocs = $vehicle->documents->filter(fn ($document) => $document->computed_status === 'expired')->count();
                            $expiringDocs = $vehicle->documents->filter(fn ($document) => $document->computed_status === 'expiring_soon')->count();
                        @endphp
                        <div class="list-group-item">
                            <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3">
                                <div class="min-w-0">
                                    <div class="d-flex align-items-center flex-wrap gap-2 mb-1">
                                        <p class="fw-semibold mb-0">{{ $vehicle->make }} {{ $vehicle->model }}</p>
                                        @if($expiredDocs > 0)
                                            <x-ui.badge status="expired" :label="__(':count expiré(s)', ['count' => $expiredDocs])" />
                                        @else
                                            <x-ui.badge status="warning" :label="__(':count bientôt', ['count' => $expiringDocs])" />
                                        @endif
                                    </div>
                                    <p class="small text-muted mb-1">
                                        <span class="font-monospace">{{ strtoupper($vehicle->immatriculation) }}</span>
                                        · {{ $typeLabel[$vehicle->type_vehicule ?? 'auto'] ?? ucfirst((string) $vehicle->type_vehicule) }}
                                    </p>
                                    <p class="small text-muted mb-0">
                                        {{ __(':count document(s) lié(s)', ['count' => $vehicle->documents->count()]) }}
                                        · {{ __(':count rappel(s)', ['count' => $vehicle->reminders->count()]) }}
                                    </p>
                                </div>
                                <div class="d-flex flex-wrap gap-2">
                                    <a href="{{ route('vehicles.show', $vehicle) }}" class="btn btn-primary btn-sm fw-bold">{{ __('Ouvrir le dossier') }}</a>
                                    <a href="{{ route('documents.create', ['vehicle_id' => $vehicle->id]) }}" class="btn btn-outline-secondary btn-sm fw-semibold">{{ __('Ajouter une pièce') }}</a>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <div class="row g-3">
            @foreach($vehicles as $vehicle)
                @php
                    $isArchived = ($vehicle->statut ?? 'actif') === 'archive';
                    $expiredDocs = $vehicle->documents->filter(fn ($document) => $document->computed_status === 'expired')->count();
                    $expiringSoon = $vehicle->documents->filter(fn ($document) => $document->computed_status === 'expiring_soon')->count();
                    $remindersCount = $vehicle->reminders->count();
                    $vehicleType = $typeLabel[$vehicle->type_vehicule ?? 'auto'] ?? ucfirst((string) $vehicle->type_vehicule);
                @endphp
                <div class="col-sm-6 col-xl-4">
                    <div class="card content-card h-100 autosur-vehicle-card">
                        <div class="card-body d-flex flex-column gap-3">
                            <div class="d-flex align-items-start justify-content-between gap-3">
                                <div class="min-w-0">
                                    <p class="fw-bold text-dark mb-1">{{ $vehicle->make }} {{ $vehicle->model }}</p>
                                    <p class="small text-muted mb-0">{{ $vehicleType }} · {{ $vehicle->year ?? '—' }}</p>
                                </div>
                                <x-ui.badge :status="$isArchived ? 'archived' : 'active'" :label="$isArchived ? __('Archivé') : __('Actif')" />
                            </div>

                            <div class="d-flex align-items-center flex-wrap gap-2">
                                <span class="badge text-bg-light text-dark font-monospace fw-bold px-3 py-2">{{ strtoupper($vehicle->immatriculation) }}</span>
                                @if($expiredDocs > 0)
                                    <x-ui.badge status="expired" :label="__(':count expiré(s)', ['count' => $expiredDocs])" />
                                @elseif($expiringSoon > 0)
                                    <x-ui.badge status="warning" :label="__(':count bientôt', ['count' => $expiringSoon])" />
                                @else
                                    <x-ui.badge status="valid" :label="__('En règle')" />
                                @endif
                            </div>

                            <dl class="autosur-vehicle-meta mb-0">
                                <div>
                                    <dt>{{ __('Documents liés') }}</dt>
                                    <dd>{{ $vehicle->documents->count() }}</dd>
                                </div>
                                <div>
                                    <dt>{{ __('Rappels') }}</dt>
                                    <dd>{{ $remindersCount }}</dd>
                                </div>
                                <div>
                                    <dt>{{ __('À renouveler') }}</dt>
                                    <dd>{{ $expiredDocs + $expiringSoon }}</dd>
                                </div>
                            </dl>

                            <div class="d-flex flex-wrap gap-2 mt-auto pt-2 border-top">
                                <a href="{{ route('vehicles.show', $vehicle) }}" class="btn btn-primary btn-sm fw-bold">{{ __('Ouvrir le dossier') }}</a>
                                <a href="{{ route('documents.create', ['vehicle_id' => $vehicle->id]) }}" class="btn btn-outline-secondary btn-sm fw-semibold">{{ __('Ajouter une pièce') }}</a>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        @if($vehicles->hasPages())
            <div class="mt-4">{{ $vehicles->links() }}</div>
        @endif
    @endif
@endsection
