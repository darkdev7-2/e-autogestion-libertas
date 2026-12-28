@extends('layouts.admin')

@section('header', __('Véhicule :registration', ['registration' => strtoupper($vehicle->immatriculation)]))

@section('breadcrumb')
    <x-breadcrumb :items="[
        ['label' => __('Véhicules'), 'url' => route('admin.vehicles.index')],
        ['label' => strtoupper($vehicle->immatriculation)],
    ]" />
@endsection

@can('update', $vehicle)
    @section('uses-edit-dialog', 'yes')
@endcan

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/admin-vehicle-record.css') }}?v={{ filemtime(public_path('assets/css/admin-vehicle-record.css')) }}">
@endpush

@section('content')
    @php
        $owner = $vehicle->user;
        $isActive = $vehicle->statut === 'actif';
        $vehicleType = match ($vehicle->type_vehicule) {
            'auto' => __('Automobile'),
            'moto' => __('Moto'),
            'tricycle' => __('Tricycle'),
            'camion' => __('Camion'),
            default => '—',
        };
        $activity = [
            'documents' => [__('Documents'), 'file-earmark-text', $vehicle->documents->count()],
            'reminders' => [__('Rappels'), 'clock', $vehicle->reminders->count()],
            'partners' => [__('Partenaires'), 'people', $vehicle->partners->count()],
        ];
        $requestedTab = request()->query('tab');
        $activeTab = is_string($requestedTab) && isset($activity[$requestedTab]) ? $requestedTab : 'documents';
    @endphp

    <section class="admin-card vehicle-record" aria-labelledby="vehicle-record-title">
        <div class="admin-record-summary vehicle-record-header">
            <div class="vehicle-record-identity">
                <span class="admin-record-icon" aria-hidden="true"><i class="bi bi-car-front"></i></span>
                <div>
                    <h2 id="vehicle-record-title">{{ trim($vehicle->make.' '.$vehicle->model) ?: __('Véhicule') }}</h2>
                    <x-ui.badge :status="$isActive ? 'active' : 'archived'" />
                </div>
            </div>

            <div class="vehicle-record-actions">
                @can('create', \App\Models\Document::class)
                    <a href="{{ route('admin.documents.create', ['vehicle_id' => $vehicle->id]) }}" class="btn btn-sm btn-primary">
                        <i class="bi bi-plus-lg" aria-hidden="true"></i> {{ __('Ajouter un document') }}
                    </a>
                @endcan
                @can('update', $vehicle)
                    <a href="{{ route('admin.vehicles.edit', $vehicle) }}" data-admin-edit aria-haspopup="dialog"
                       class="btn btn-sm btn-outline-secondary">
                        <i class="bi bi-pencil" aria-hidden="true"></i> {{ __('Modifier') }}
                    </a>
                @endcan
                @can('deleteOrphan', $vehicle)
                    <x-admin.list-action :action="route('admin.vehicles.orphans.destroy', $vehicle)"
                        :label="__('Supprimer le véhicule')" :confirmation="__('Supprimer ce véhicule orphelin ?')" icon="bi-trash" />
                @elseif ($isActive && auth()->user()->can('delete', $vehicle))
                    <x-admin.list-action :action="route('admin.vehicles.destroy', $vehicle)"
                        :label="__('Archiver le véhicule')" :confirmation="__('Archiver ce véhicule arrêtera les rappels. Confirmer ?')"
                        variant="outline-secondary" icon="bi-archive" />
                @endcan
            </div>
        </div>

        <dl class="vehicle-record-facts">
            <div>
                <dt>{{ __('Propriétaire') }}</dt>
                <dd>
                    @if ($owner === null)
                        <x-ui.badge status="warning" :label="__('Sans propriétaire')" />
                    @elseif (auth()->user()->can('viewClient', $owner))
                        <a href="{{ route('admin.clients.show', $owner) }}">{{ $owner->name }}</a>
                    @else
                        {{ $owner->name }}
                    @endif
                </dd>
            </div>
            <div>
                <dt>{{ __('Type') }}</dt>
                <dd>{{ $vehicleType }}</dd>
            </div>
            <div>
                <dt>{{ __('Année') }}</dt>
                <dd>{{ $vehicle->year ?? '—' }}</dd>
            </div>
            <div class="vehicle-record-vin">
                <dt>{{ __('Châssis (VIN)') }}</dt>
                <dd>{{ $vehicle->numero_chassis ?: '—' }}</dd>
            </div>
        </dl>
    </section>

    <section class="admin-card admin-record-activity mt-3" aria-labelledby="vehicle-activity-title">
        <h2 id="vehicle-activity-title">{{ __('Suivi du véhicule') }}</h2>
        <x-admin.record-tabs id="vehicle-tabs" :items="$activity" :active="$activeTab" labelled-by="vehicle-activity-title" />

        <div class="tab-content">
            @foreach (array_keys($activity) as $panel)
                <div @class(['tab-pane fade', 'show active' => $panel === $activeTab]) id="{{ $panel }}"
                     role="tabpanel" aria-labelledby="{{ $panel }}-tab" tabindex="0">
                    @include('admin.vehicles.partials.'.$panel)
                </div>
            @endforeach
        </div>
    </section>
@endsection

@push('scripts')
    <script>
        document.getElementById('vehicle-tabs').addEventListener('shown.bs.tab', (event) => {
            const url = new URL(window.location.href);
            url.searchParams.set('tab', event.target.getAttribute('aria-controls'));
            window.history.replaceState(window.history.state, '', url);
        });
    </script>
@endpush
