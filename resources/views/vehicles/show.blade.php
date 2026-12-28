@extends('layouts.client')

@section('header', $vehicle->make . ' ' . $vehicle->model)

@section('breadcrumb')
    <x-breadcrumb :items="[
        ['label' => __('Mes Véhicules'), 'url' => route('vehicles.index')],
        ['label' => strtoupper($vehicle->immatriculation)],
    ]" />
@endsection

@section('content')
    @php
        $typeLabel = ['auto' => __('Automobile'), 'moto' => __('Moto'), 'tricycle' => __('Tricycle'), 'camion' => __('Camion')];
        $isArchived = ($vehicle->statut ?? 'actif') === 'archive';
        $docTypeLabel = [
            'carte_grise' => __('Carte grise'), 'assurance' => __('Assurance'),
            'visite_technique' => __('Visite technique'), 'vignette' => __('Vignette'),
            'permis' => __('Permis de conduire'), 'autre' => __('Autre'),
        ];
        $docs = $vehicle->documents ?? collect();
        $reminders = $vehicle->reminders ?? collect();
        $expiredCount = $docs
            ->filter(fn ($doc) => in_array($doc->computed_status, ['expired', 'expiring_soon'], true))
            ->count();
    @endphp

    <div class="card content-card autosur-toolbar-card border-0 mb-4">
        <div class="card-body d-flex flex-wrap align-items-center gap-3">
            <div class="flex-grow-1">
                <span class="badge text-bg-primary-subtle text-primary text-uppercase fw-semibold mb-2">{{ __('Dossier véhicule') }}</span>
                <h2 class="h4 fw-bold text-dark mb-1">{{ $vehicle->make }} {{ $vehicle->model }}</h2>
                <p class="text-muted mb-0">{{ __('Suivez les documents, rappels et actions utiles de ce véhicule depuis une vue unique.') }}</p>
            </div>
            <div class="ms-auto d-flex flex-wrap gap-2 flex-shrink-0">
                @can('create', \App\Models\ServiceRequest::class)
                    <a href="{{ route('client.requests.create', ['vehicle_id' => $vehicle->id]) }}" class="btn btn-outline-primary fw-semibold">
                        <i class="bi bi-tools me-1" aria-hidden="true"></i>{{ __('client_portal.request_service') }}
                    </a>
                @endcan
                @can('createForVehicle', [\App\Models\Document::class, $vehicle])
                    <a href="{{ route('documents.create', ['vehicle_id' => $vehicle->id]) }}" class="btn btn-primary fw-bold">
                        <i class="bi bi-plus-lg me-1"></i>{{ __('Ajouter un document') }}
                    </a>
                @endcan
                @can('update', $vehicle)
                    <a href="{{ route('vehicles.edit', $vehicle) }}" class="btn btn-outline-secondary fw-semibold">
                        <i class="bi bi-pencil me-1"></i>{{ __('Modifier le véhicule') }}
                    </a>
                @endcan
            </div>
        </div>
    </div>

    @if (auth()->user()->hasAppRole('client'))
        <div class="d-flex flex-wrap gap-2 mb-4">
            <a class="btn btn-outline-primary" href="{{ route('public.nearby.index', ['service' => 'lavage', 'vehicule' => $vehicle->type_vehicule]) }}">
                <i class="bi bi-droplet" aria-hidden="true"></i> {{ __('nearby.find_wash') }}
            </a>
            <a class="btn btn-outline-primary" href="{{ route('public.nearby.index', ['service' => 'garage', 'vehicule' => $vehicle->type_vehicule]) }}">
                <i class="bi bi-tools" aria-hidden="true"></i> {{ __('nearby.find_garage') }}
            </a>
        </div>
    @endif

    <div class="rounded-3 overflow-hidden mb-4" style="background:linear-gradient(135deg,#0f1623 0%,#1e3a5f 100%);">
        <div class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-sm-between gap-3 px-4 py-4">
            <div class="d-flex align-items-center gap-3">
                <div class="d-flex align-items-center justify-content-center rounded-3 bg-white bg-opacity-10 flex-shrink-0" style="width:3rem;height:3rem;">
                    <i class="bi bi-truck fs-5 text-white"></i>
                </div>
                <div>
                    <h4 class="fw-bold text-white mb-0">{{ $vehicle->make }} {{ $vehicle->model }}</h4>
                    <p class="small text-white text-opacity-75 mb-0">
                        {{ $typeLabel[$vehicle->type_vehicule ?? 'auto'] ?? '' }}
                        @if($vehicle->year) · {{ $vehicle->year }} @endif
                    </p>
                </div>
            </div>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <code class="fw-bold text-white bg-white bg-opacity-10 px-3 py-1 rounded small">{{ strtoupper($vehicle->immatriculation) }}</code>
                <x-ui.badge :status="$isArchived ? 'archived' : 'active'" :label="$isArchived ? __('Archivé') : __('Actif')" />
            </div>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="info-box autosur-info-box mb-0">
                <span class="info-box-icon text-bg-light"><i class="bi bi-folder2-open"></i></span>
                <div class="info-box-content">
                    <span class="info-box-text">{{ __('Documents') }}</span>
                    <span class="info-box-number">{{ $docs->count() }}</span>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="info-box autosur-info-box mb-0">
                <span class="info-box-icon text-bg-warning-subtle text-warning"><i class="bi bi-arrow-repeat"></i></span>
                <div class="info-box-content">
                    <span class="info-box-text">{{ __('À renouveler') }}</span>
                    <span class="info-box-number">{{ $expiredCount }}</span>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="info-box autosur-info-box mb-0">
                <span class="info-box-icon text-bg-light"><i class="bi bi-bell"></i></span>
                <div class="info-box-content">
                    <span class="info-box-text">{{ __('Rappels') }}</span>
                    <span class="info-box-number">{{ $reminders->count() }}</span>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">

        {{-- Colonne latérale --}}
        <div class="col-lg-4">
            <div class="card content-card mb-4">
                <div class="card-header"><h6 class="card-title mb-0 fw-bold text-uppercase small text-muted">{{ __('Informations') }}</h6></div>
                <div class="card-body p-0">
                    <dl class="mb-0">
                        @foreach(['make' => __('Marque'), 'model' => __('Modèle'), 'year' => __('Année')] as $field => $label)
                            <div class="d-flex justify-content-between align-items-center px-4 py-2 border-bottom">
                                <dt class="small text-muted fw-normal mb-0">{{ $label }}</dt>
                                <dd class="small fw-semibold mb-0">{{ $vehicle->$field ?? __('—') }}</dd>
                            </div>
                        @endforeach
                        <div class="d-flex justify-content-between align-items-center px-4 py-2 border-bottom">
                            <dt class="small text-muted fw-normal mb-0">{{ __('Type') }}</dt>
                            <dd class="small fw-semibold mb-0">{{ $typeLabel[$vehicle->type_vehicule ?? 'auto'] ?? __('—') }}</dd>
                        </div>
                        @if($vehicle->numero_chassis)
                            <div class="d-flex justify-content-between align-items-center px-4 py-2">
                                <dt class="small text-muted fw-normal mb-0">{{ __('N° chassis') }}</dt>
                                <dd class="small fw-semibold font-monospace mb-0 text-truncate ms-3">{{ $vehicle->numero_chassis }}</dd>
                            </div>
                        @endif
                    </dl>
                </div>
            </div>

            <div class="card content-card">
                <div class="card-header"><h6 class="card-title mb-0 fw-bold text-uppercase small text-muted">{{ __('Actions') }}</h6></div>
                <div class="card-body d-flex flex-column gap-2">
                    @can('createForVehicle', [\App\Models\Document::class, $vehicle])
                        <a href="{{ route('documents.create', ['vehicle_id' => $vehicle->id]) }}" class="btn btn-primary fw-bold">
                            <i class="bi bi-plus-lg me-1"></i>{{ __('Ajouter un document') }}
                        </a>
                    @endcan
                    @can('update', $vehicle)
                        <a href="{{ route('vehicles.edit', $vehicle) }}" class="btn btn-outline-secondary fw-semibold">
                            <i class="bi bi-pencil me-1"></i>{{ __('Modifier le véhicule') }}
                        </a>
                    @endcan
                </div>
            </div>
        </div>

        {{-- Contenu principal --}}
        <div class="col-lg-8">

            {{-- Documents --}}
            <div class="card content-card table-card mb-4">
                <div class="card-header d-flex align-items-center justify-content-between">
                    <h5 class="card-title mb-0 fw-bold">{{ __('Documents administratifs') }}</h5>
                    @can('createForVehicle', [\App\Models\Document::class, $vehicle])
                        <a href="{{ route('documents.create', ['vehicle_id' => $vehicle->id]) }}" class="btn btn-primary btn-sm fw-bold">
                            <i class="bi bi-plus-lg me-1"></i>{{ __('Ajouter') }}
                        </a>
                    @endcan
                </div>
                @if($docs->isEmpty())
                    <div class="card-body"><x-ui.empty-state :title="__('Aucun document enregistré.')" icon="bi-file-earmark" /></div>
                @else
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="small text-uppercase text-muted">{{ __('Type') }}</th>
                                    <th class="small text-uppercase text-muted">{{ __('Statut') }}</th>
                                    <th class="small text-uppercase text-muted">{{ __('Expiration') }}</th>
                                    <th class="small text-uppercase text-muted text-end">{{ __('Actions') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($docs as $doc)
                                    <tr>
                                        <td>
                                            <p class="fw-semibold mb-0">{{ $docTypeLabel[$doc->type] ?? ucfirst(str_replace('_', ' ', $doc->type)) }}</p>
                                            @if($doc->title && $doc->title !== ($docTypeLabel[$doc->type] ?? ''))
                                                <p class="small text-muted mb-0">{{ $doc->title }}</p>
                                            @endif
                                        </td>
                                        <td><x-ui.badge :status="$doc->computed_status" /></td>
                                        <td class="small text-muted">{{ $doc->expiry_date?->timezone('Africa/Porto-Novo')->format('d/m/Y') ?? __('—') }}</td>
                                        <td class="text-end">
                                            <div class="d-flex justify-content-end gap-3">
                                                <a href="{{ route('documents.show', $doc) }}" target="_blank" class="small fw-semibold text-primary">{{ __('Voir') }}</a>
                                                <a href="{{ route('documents.download', $doc) }}" class="small fw-semibold text-success">{{ __('Télécharger') }}</a>
                                                @can('update', $doc)
                                                    <a href="{{ route('documents.edit', $doc) }}" class="small fw-semibold text-warning">{{ __('Modifier') }}</a>
                                                @endcan
                                                @can('delete', $doc)
                                                    <form action="{{ route('documents.destroy', $doc) }}" method="POST" class="d-inline"
                                                          onsubmit="return confirm('{{ __('Supprimer ce document ?') }}');">
                                                        @csrf @method('DELETE')
                                                        <button type="submit" class="btn btn-link btn-sm text-danger p-0 small fw-semibold">{{ __('Supprimer') }}</button>
                                                    </form>
                                                @endcan
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            {{-- Rappels --}}
            <div class="card content-card table-card">
                <div class="card-header">
                    <h5 class="card-title mb-0 fw-bold">{{ __('Rappels') }}</h5>
                </div>
                @if($reminders->isEmpty())
                    <div class="card-body"><x-ui.empty-state :title="__('Aucun rappel pour ce véhicule.')" icon="bi-clock" /></div>
                @else
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="small text-uppercase text-muted">{{ __('Type') }}</th>
                                    <th class="small text-uppercase text-muted">{{ __('Échéance') }}</th>
                                    <th class="small text-uppercase text-muted">{{ __('Statut') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($reminders as $reminder)
                                    <tr>
                                        <td class="fw-semibold small">{{ $reminder->document->title ?? ucfirst(str_replace('_', ' ', $reminder->type ?? '')) }}</td>
                                        <td class="small text-muted">{{ $reminder->due_date?->format('d/m/Y') ?? __('—') }}</td>
                                        <td><x-ui.badge :status="$reminder->status ?? 'pending'" /></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <div class="card content-card mt-4">
        <div class="card-body d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
            <p class="text-muted mb-0">{{ __('Besoin de revoir votre flotte complète ou d’ajouter un autre véhicule ?') }}</p>
            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('vehicles.index') }}" class="btn btn-outline-secondary fw-semibold">
                    <i class="bi bi-arrow-left me-1"></i>{{ __('Retour à mes véhicules') }}
                </a>
                <a href="{{ route('vehicles.create') }}" class="btn btn-primary fw-bold">
                    <i class="bi bi-plus-lg me-1"></i>{{ __('Nouveau véhicule') }}
                </a>
            </div>
        </div>
    </div>
@endsection
