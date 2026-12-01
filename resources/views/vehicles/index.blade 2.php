@extends('layouts.client')

@section('header', __('Mes Véhicules'))

@section('breadcrumb')
    <x-breadcrumb :items="[['label' => __('Mes Véhicules')]]" />
@endsection

@section('content')
    @php
        $typeLabel = ['auto' => __('Automobile'), 'moto' => __('Moto'), 'tricycle' => __('Tricycle'), 'camion' => __('Camion')];
        $visibleVehicles = $vehicles->getCollection();
        $linkedDocuments = $visibleVehicles->sum(fn ($vehicle) => $vehicle->documents->count());
        $renewalsToMonitor = $visibleVehicles->sum(fn ($vehicle) => $vehicle->documents->whereIn('status', ['expired', 'expiring_soon'])->count());
    @endphp

    <div class="card content-card autosur-toolbar-card border-0 mb-4">
        <div class="card-body d-flex flex-wrap align-items-center gap-3">
            <div class="flex-grow-1">
                <span class="badge text-bg-primary-subtle text-primary text-uppercase fw-semibold mb-2">{{ __('Flotte client') }}</span>
                <h2 class="h4 fw-bold text-dark mb-1">{{ __('Mes Véhicules') }}</h2>
                <p class="text-muted mb-0">{{ __('Retrouvez tous vos véhicules suivis, leurs documents et les prochaines échéances depuis un seul espace.') }}</p>
            </div>
            <div class="ms-auto d-flex flex-wrap gap-2 flex-shrink-0">
                <a href="{{ route('documents.index') }}" class="btn btn-outline-secondary fw-semibold">
                    <i class="bi bi-folder2-open me-1"></i>{{ __('Mes Documents') }}
                </a>
                <a href="{{ route('vehicles.create') }}" class="btn btn-primary fw-bold">
                    <i class="bi bi-plus-lg me-1"></i>{{ __('Nouveau véhicule') }}
                </a>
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
                    <a href="{{ route('vehicles.create') }}" class="btn btn-primary fw-bold">
                        {{ __('Ajouter un véhicule') }}
                    </a>
                </x-ui.empty-state>
            </div>
        </div>
    @else
        <div class="row g-3 mb-4">
            <div class="col-md-6 col-xl-3">
                <div class="small-box autosur-small-box text-bg-primary mb-0">
                    <div class="inner">
                        <p>{{ __('Véhicules enregistrés') }}</p>
                        <h3>{{ $vehicles->total() }}</h3>
                    </div>
                    <div class="small-box-icon"><i class="bi bi-car-front"></i></div>
                </div>
            </div>
            <div class="col-md-6 col-xl-3">
                <div class="info-box autosur-info-box mb-0">
                    <span class="info-box-icon text-bg-light"><i class="bi bi-grid"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">{{ __('Affichés sur cette page') }}</span>
                        <span class="info-box-number">{{ $visibleVehicles->count() }}</span>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-xl-3">
                <div class="info-box autosur-info-box mb-0">
                    <span class="info-box-icon text-bg-light"><i class="bi bi-folder-check"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">{{ __('Documents liés') }}</span>
                        <span class="info-box-number">{{ $linkedDocuments }}</span>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-xl-3">
                <div class="info-box autosur-info-box mb-0">
                    <span class="info-box-icon text-bg-warning-subtle text-warning"><i class="bi bi-exclamation-triangle"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">{{ __('Renouvellements à suivre') }}</span>
                        <span class="info-box-number">{{ $renewalsToMonitor }}</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-3">
            @foreach($vehicles as $vehicle)
                @php
                    $isArchived  = ($vehicle->statut ?? 'actif') === 'archive';
                    $expiredDocs = $vehicle->documents->where('status', 'expired')->count();
                    $expiringSoon = $vehicle->documents->where('status', 'expiring_soon')->count();
                    $remindersCount = $vehicle->reminders->count();
                @endphp
                <div class="col-sm-6 col-lg-4">
                    <a href="{{ route('vehicles.show', $vehicle) }}" class="card content-card text-decoration-none h-100 d-block">
                        <div class="card-body d-flex flex-column gap-3">
                            <div class="d-flex align-items-start justify-content-between">
                                <div class="d-flex align-items-center justify-content-center rounded-3 flex-shrink-0 {{ $isArchived ? 'bg-secondary bg-opacity-10' : 'bg-primary bg-opacity-10' }}" style="width:2.5rem;height:2.5rem;">
                                    <i class="bi bi-truck {{ $isArchived ? 'text-secondary' : 'text-primary' }}"></i>
                                </div>
                                <x-ui.badge :status="$isArchived ? 'archived' : 'active'" :label="$isArchived ? __('Archivé') : __('Actif')" />
                            </div>

                            <div>
                                <p class="fw-bold text-dark mb-0">{{ $vehicle->make }} {{ $vehicle->model }}</p>
                                <p class="small text-muted mb-0">{{ $typeLabel[$vehicle->type_vehicule ?? 'auto'] ?? ucfirst($vehicle->type_vehicule ?? '') }} · {{ $vehicle->year ?? '—' }}</p>
                            </div>

                            <div class="row g-2">
                                <div class="col-6">
                                    <div class="border rounded-3 px-3 py-2 bg-light">
                                        <p class="small text-muted text-uppercase fw-semibold mb-1">{{ __('Documents') }}</p>
                                        <p class="fw-bold text-dark mb-0">{{ $vehicle->documents->count() }}</p>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="border rounded-3 px-3 py-2 bg-light">
                                        <p class="small text-muted text-uppercase fw-semibold mb-1">{{ __('Rappels') }}</p>
                                        <p class="fw-bold text-dark mb-0">{{ $remindersCount }}</p>
                                    </div>
                                </div>
                            </div>

                            <div class="d-flex align-items-center justify-content-between pt-2 border-top mt-auto">
                                <code class="small fw-bold text-dark bg-light px-2 py-1 rounded">{{ strtoupper($vehicle->immatriculation) }}</code>
                                <div>
                                    @if($expiredDocs > 0)
                                        <x-ui.badge status="expired" :label="__(':count expiré(s)', ['count' => $expiredDocs])" />
                                    @elseif($expiringSoon > 0)
                                        <x-ui.badge status="warning" :label="__(':count bientôt', ['count' => $expiringSoon])" />
                                    @else
                                        <span class="small text-muted">{{ __(':count doc(s)', ['count' => $vehicle->documents->count()]) }}</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </a>
                </div>
            @endforeach
        </div>

        @if($vehicles->hasPages())
            <div class="mt-4">{{ $vehicles->links() }}</div>
        @endif
    @endif
@endsection
