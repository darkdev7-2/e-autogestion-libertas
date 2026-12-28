@extends('layouts.admin')

@section('uses-edit-dialog', 'yes')

@section('header', __('Véhicules'))
@section('page-summary', __('Total véhicules : :count', ['count' => $vehicles->total()]))

@section('breadcrumb')
    <x-breadcrumb :items="[['label' => __('Véhicules')]]" />
@endsection

@section('page-actions')
    @can('export', \App\Models\Vehicle::class)
        <a href="{{ route('admin.vehicles.export') }}" class="btn btn-outline-secondary">
            <i class="bi bi-download" aria-hidden="true"></i> {{ __('Exporter CSV') }}
        </a>
    @endcan
    @can('create', \App\Models\Vehicle::class)
        <a href="{{ route('admin.vehicles.create') }}" class="btn btn-primary">
            <i class="bi bi-plus-lg" aria-hidden="true"></i> {{ __('Ajouter un véhicule') }}
        </a>
    @endcan
@endsection

@section('content')
    <x-admin.table-panel :label="__('Véhicules')" :paginator="$vehicles->withQueryString()">
        <x-slot:filters>
            <form action="{{ route('admin.vehicles.index') }}" method="GET"
                  class="admin-list-filters">

                <div class="admin-list-field admin-list-search">
                    <label for="search" class="form-label">{{ __('Recherche') }}</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-search" aria-hidden="true"></i></span>
                        <input type="text" name="search" id="search" value="{{ request('search') }}"
                               placeholder="{{ __('Immat, marque, client...') }}"
                               class="form-control">
                    </div>
                </div>

                <div class="admin-list-field">
                    <label for="type_vehicule" class="form-label">{{ __('Type') }}</label>
                    <select name="type_vehicule" id="type_vehicule"
                            class="form-select">
                        <option value="">{{ __('Tous les types') }}</option>
                        <option value="auto"     {{ request('type_vehicule') === 'auto'     ? 'selected' : '' }}>{{ __('Automobile') }}</option>
                        <option value="moto"     {{ request('type_vehicule') === 'moto'     ? 'selected' : '' }}>{{ __('Moto') }}</option>
                        <option value="tricycle" {{ request('type_vehicule') === 'tricycle' ? 'selected' : '' }}>{{ __('Tricycle') }}</option>
                        <option value="camion"   {{ request('type_vehicule') === 'camion'   ? 'selected' : '' }}>{{ __('Camion') }}</option>
                    </select>
                </div>

                <div class="admin-list-field">
                    <label for="status" class="form-label">{{ __('Statut') }}</label>
                    <select name="status" id="status"
                            class="form-select">
                        <option value="">{{ __('Tous les statuts') }}</option>
                        <option value="actif"   {{ request('status') === 'actif'   ? 'selected' : '' }}>{{ __('Actif') }}</option>
                        <option value="archive" {{ request('status') === 'archive' ? 'selected' : '' }}>{{ __('Archivé') }}</option>
                    </select>
                </div>

                <div class="admin-filter-actions">
                    <button type="submit"
                            class="btn btn-primary">
                        {{ __('Filtrer') }}
                    </button>
                    @if(request()->hasAny(['search', 'type_vehicule', 'status']))
                        <a href="{{ route('admin.vehicles.index') }}"
                           class="btn btn-outline-secondary">
                            {{ __('Réinitialiser') }}
                        </a>
                    @endif
                </div>
            </form>
        </x-slot:filters>

        <table @class(['table admin-table table-hover align-middle mb-0', 'admin-table-no-results' => $vehicles->isEmpty()])>
            <thead>
                <tr>
                    <th scope="col">{{ __('Immatriculation') }}</th>
                    <th scope="col">{{ __('Type') }}</th>
                    <th scope="col">{{ __('Marque / Modèle') }}</th>
                    <th scope="col">{{ __('Propriétaire') }}</th>
                    <th scope="col" class="text-center">{{ __('Statut') }}</th>
                    <th scope="col" class="text-center">{{ __('Année') }}</th>
                    <th scope="col" class="text-end">{{ __('Actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($vehicles as $vehicle)
                    @php
                        $typeColors = match ($vehicle->type_vehicule) {
                            'auto'     => 'bg-blue-100 text-blue-700',
                            'moto'     => 'bg-amber-100 text-amber-700',
                            'tricycle' => 'bg-violet-100 text-violet-700',
                            'camion'   => 'bg-orange-100 text-orange-700',
                            default    => 'bg-gray-100 text-gray-600',
                        };
                    @endphp
                    <tr>

                        {{-- Immat --}}
                        <td>
                            <a href="{{ route('admin.vehicles.show', $vehicle) }}" class="admin-record-name font-monospace text-decoration-none">
                                {{ $vehicle->immatriculation }}
                            </a>
                        </td>

                        {{-- Type --}}
                        <td>
                            <span class="text-[11px] font-bold px-2.5 py-1 rounded-full uppercase {{ $typeColors }}">
                                {{ $vehicle->type_vehicule }}
                            </span>
                        </td>

                        {{-- Marque/Modèle --}}
                        <td>
                            <p class="text-sm font-semibold text-gray-800">{{ $vehicle->make }} {{ $vehicle->model }}</p>
                        </td>

                        {{-- Propriétaire --}}
                        <td>
                            @if($vehicle->user)
                                <div class="flex items-center gap-2">
                                    <div class="w-7 h-7 rounded-lg bg-indigo-100 text-indigo-700 flex items-center justify-center text-[10px] font-bold flex-shrink-0">
                                        {{ strtoupper(substr($vehicle->user->name, 0, 2)) }}
                                    </div>
                                    <span class="text-sm font-medium text-gray-700">{{ $vehicle->user->name }}</span>
                                </div>
                            @else
                                <span class="inline-flex items-center gap-1 text-[11px] font-bold px-2.5 py-1 rounded-full bg-red-100 text-red-600">
                                    <span class="w-1.5 h-1.5 rounded-full bg-red-500 inline-block"></span>{{ __('Orphelin') }}
                                </span>
                            @endif
                        </td>

                        {{-- Statut --}}
                        <td class="text-center">
                            @if($vehicle->statut === 'actif')
                                <span class="inline-flex items-center gap-1 text-[11px] font-bold px-2.5 py-1 rounded-full bg-green-100 text-green-700">
                                    <span class="w-1.5 h-1.5 rounded-full bg-green-500 inline-block"></span>{{ __('Actif') }}
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1 text-[11px] font-bold px-2.5 py-1 rounded-full bg-gray-100 text-gray-500">
                                    <span class="w-1.5 h-1.5 rounded-full bg-gray-400 inline-block"></span>{{ __('Archivé') }}
                                </span>
                            @endif
                        </td>

                        {{-- Année --}}
                        <td class="text-center">
                            <span class="text-sm font-semibold text-gray-600">{{ $vehicle->year }}</span>
                        </td>

                        {{-- Actions --}}
                        <td class="text-end">
                            <div class="admin-cell-actions">
                                <a href="{{ route('admin.vehicles.show', $vehicle) }}"
                                   title="{{ __('Voir le dossier') }}" aria-label="{{ __('Voir le dossier') }}"
                                   class="btn btn-outline-secondary admin-icon-action">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                              d="M15 12a3 3 0 11-6 0 3 3 0 016 0zM2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                    </svg>
                                </a>
                                <a href="{{ route('admin.vehicles.edit', $vehicle) }}" data-admin-edit aria-haspopup="dialog"
                                   title="{{ __('Modifier') }}" aria-label="{{ __('Modifier') }}"
                                   class="btn btn-outline-secondary admin-icon-action">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                              d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/>
                                    </svg>
                                </a>
                                @can('deleteOrphan', $vehicle)
                                    <x-admin.list-action :action="route('admin.vehicles.orphans.destroy', ['vehicle' => $vehicle, 'from_list' => 1] + request()->only(['search', 'status', 'type_vehicule', 'page']))"
                                        :label="__('Supprimer le véhicule')" :confirmation="__('Supprimer ce véhicule orphelin ?')" icon="bi-trash" compact />
                                @elseif ($vehicle->statut === 'actif' && auth()->user()->can('delete', $vehicle))
                                    <x-admin.list-action :action="route('admin.vehicles.destroy', ['vehicle' => $vehicle, 'from_list' => 1] + request()->only(['search', 'status', 'type_vehicule', 'page']))"
                                        :label="__('Archiver le véhicule')"
                                        :confirmation="__('Archiver ce véhicule arrêtera les rappels. Confirmer ?')" variant="outline-secondary" icon="bi-archive" compact />
                                @endcan
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="admin-table-empty">
                            <x-ui.empty-state :title="__('Aucun véhicule trouvé')"
                                :description="__('Modifiez vos filtres ou ajoutez un véhicule.')" icon="bi-car-front">
                            @can('create', \App\Models\Vehicle::class)
                                <a class="btn btn-primary" href="{{ route('admin.vehicles.create') }}">{{ __('Ajouter un véhicule') }}</a>
                            @endcan
                            </x-ui.empty-state>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </x-admin.table-panel>

@endsection
