@extends('layouts.admin')

@section('header', __('Gestion des véhicules'))

@section('breadcrumb')
    <x-breadcrumb :items="[['label' => __('Véhicules')]]" />
@endsection

@section('content')

    {{-- En-tête --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div>
            <h2 class="text-lg font-bold text-gray-900">{{ __('Véhicules') }}</h2>
            <p class="text-sm text-gray-400 mt-0.5">
                {{ __('Total véhicules : :count', ['count' => $vehicles->total()]) }}
            </p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('admin.vehicles.export') }}"
               class="inline-flex items-center gap-2 px-4 py-2.5 text-sm font-semibold text-emerald-700 bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 rounded-xl transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                </svg>
                {{ __('Exporter CSV') }}
            </a>
            <a href="{{ route('vehicles.create') }}"
               class="inline-flex items-center gap-2 px-4 py-2.5 text-sm font-semibold text-white rounded-xl transition-colors"
               style="background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%); box-shadow: 0 4px 12px rgba(37,99,235,0.3);">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
                {{ __('Ajouter') }}
            </a>
        </div>
    </div>

    {{-- Filtres --}}
    <div class="bg-white rounded-2xl border border-gray-100 p-4 mb-5"
         style="box-shadow: 0 1px 4px rgba(0,0,0,0.04);">
        <form action="{{ route('vehicles.index') }}" method="GET"
              class="flex flex-wrap gap-3 items-end">

            <div class="flex-1 min-w-[200px]">
                <label for="search" class="block text-xs font-semibold text-gray-500 uppercase tracking-wide mb-1.5">{{ __('Recherche') }}</label>
                <div class="relative">
                    <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400 pointer-events-none"
                         fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                    <input type="text" name="search" id="search" value="{{ request('search') }}"
                           placeholder="{{ __('Immat, marque, client...') }}"
                           class="w-full pl-9 pr-4 py-2 text-sm rounded-xl border border-gray-200 bg-gray-50 placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition">
                </div>
            </div>

            <div class="w-44">
                <label for="type_vehicule" class="block text-xs font-semibold text-gray-500 uppercase tracking-wide mb-1.5">{{ __('Type') }}</label>
                <select name="type_vehicule" id="type_vehicule"
                        class="w-full py-2 px-3 text-sm rounded-xl border border-gray-200 bg-gray-50 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition">
                    <option value="">{{ __('Tous les types') }}</option>
                    <option value="auto"     {{ request('type_vehicule') === 'auto'     ? 'selected' : '' }}>{{ __('Automobile') }}</option>
                    <option value="moto"     {{ request('type_vehicule') === 'moto'     ? 'selected' : '' }}>{{ __('Moto') }}</option>
                    <option value="tricycle" {{ request('type_vehicule') === 'tricycle' ? 'selected' : '' }}>{{ __('Tricycle') }}</option>
                    <option value="camion"   {{ request('type_vehicule') === 'camion'   ? 'selected' : '' }}>{{ __('Camion') }}</option>
                </select>
            </div>

            <div class="w-44">
                <label for="status" class="block text-xs font-semibold text-gray-500 uppercase tracking-wide mb-1.5">{{ __('Statut') }}</label>
                <select name="status" id="status"
                        class="w-full py-2 px-3 text-sm rounded-xl border border-gray-200 bg-gray-50 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition">
                    <option value="">{{ __('Tous les statuts') }}</option>
                    <option value="actif"   {{ request('status') === 'actif'   ? 'selected' : '' }}>{{ __('Actif') }}</option>
                    <option value="archive" {{ request('status') === 'archive' ? 'selected' : '' }}>{{ __('Archivé') }}</option>
                </select>
            </div>

            <div class="flex gap-2">
                <button type="submit"
                        class="px-4 py-2 text-sm font-semibold text-white bg-gray-800 hover:bg-gray-900 rounded-xl transition-colors">
                    {{ __('Filtrer') }}
                </button>
                @if(request()->hasAny(['search', 'type_vehicule', 'status']))
                    <a href="{{ route('vehicles.index') }}"
                       class="px-4 py-2 text-sm font-semibold text-gray-500 bg-gray-100 hover:bg-gray-200 rounded-xl transition-colors">
                        {{ __('Réinitialiser') }}
                    </a>
                @endif
            </div>
        </form>
    </div>

    {{-- Tableau --}}
    <div class="bg-white rounded-2xl border border-gray-100 overflow-hidden"
         style="box-shadow: 0 1px 4px rgba(0,0,0,0.04);">

        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead>
                    <tr style="background: #f8fafc; border-bottom: 1px solid #f1f5f9;">
                        <th class="px-5 py-3.5 text-[11px] font-bold uppercase tracking-wider text-gray-400">{{ __('Immatriculation') }}</th>
                        <th class="px-5 py-3.5 text-[11px] font-bold uppercase tracking-wider text-gray-400">{{ __('Type') }}</th>
                        <th class="px-5 py-3.5 text-[11px] font-bold uppercase tracking-wider text-gray-400">{{ __('Marque / Modèle') }}</th>
                        <th class="px-5 py-3.5 text-[11px] font-bold uppercase tracking-wider text-gray-400">{{ __('Propriétaire') }}</th>
                        <th class="px-5 py-3.5 text-[11px] font-bold uppercase tracking-wider text-gray-400 text-center">{{ __('Statut') }}</th>
                        <th class="px-5 py-3.5 text-[11px] font-bold uppercase tracking-wider text-gray-400 text-center">{{ __('Année') }}</th>
                        <th class="px-5 py-3.5 text-[11px] font-bold uppercase tracking-wider text-gray-400 text-right">{{ __('Actions') }}</th>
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
                        <tr class="border-b border-gray-50 hover:bg-blue-50/30 transition-colors duration-100">

                            {{-- Immat --}}
                            <td class="px-5 py-4">
                                <span class="text-sm font-bold text-gray-900 font-mono tracking-wide">
                                    {{ $vehicle->immatriculation }}
                                </span>
                            </td>

                            {{-- Type --}}
                            <td class="px-5 py-4">
                                <span class="text-[11px] font-bold px-2.5 py-1 rounded-full uppercase {{ $typeColors }}">
                                    {{ $vehicle->type_vehicule }}
                                </span>
                            </td>

                            {{-- Marque/Modèle --}}
                            <td class="px-5 py-4">
                                <p class="text-sm font-semibold text-gray-800">{{ $vehicle->make }} {{ $vehicle->model }}</p>
                            </td>

                            {{-- Propriétaire --}}
                            <td class="px-5 py-4">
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
                            <td class="px-5 py-4 text-center">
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
                            <td class="px-5 py-4 text-center">
                                <span class="text-sm font-semibold text-gray-600">{{ $vehicle->year }}</span>
                            </td>

                            {{-- Actions --}}
                            <td class="px-5 py-4">
                                <div class="flex items-center justify-end gap-1">
                                    <a href="{{ route('vehicles.show', $vehicle) }}"
                                       title="{{ __('Voir le dossier') }}"
                                       class="p-2 rounded-lg text-gray-400 hover:text-blue-600 hover:bg-blue-50 transition-colors">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                  d="M15 12a3 3 0 11-6 0 3 3 0 016 0zM2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                        </svg>
                                    </a>
                                    <a href="{{ route('admin.vehicles.edit', $vehicle) }}"
                                       title="{{ __('Modifier') }}"
                                       class="p-2 rounded-lg text-gray-400 hover:text-amber-600 hover:bg-amber-50 transition-colors">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                  d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/>
                                        </svg>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-16 text-center">
                                <x-ui.empty-state
                                    :title="__('Aucun véhicule trouvé')"
                                    :description="__('Modifiez vos filtres ou ajoutez un véhicule.')"
                                    icon="M8 16.5a1.5 1.5 0 11-3 0 1.5 1.5 0 013 0zM15 16.5a1.5 1.5 0 11-3 0 1.5 1.5 0 013 0z M3 4a1 1 0 00-1 1v10a1 1 0 001 1h1.05a2.5 2.5 0 014.9 0H10a1 1 0 001-1V5a1 1 0 00-1-1H3zM14 7a1 1 0 00-1 1v6.05A2.5 2.5 0 0115.95 16H17a1 1 0 001-1v-5a1 1 0 00-.293-.707l-2-2A1 1 0 0015 7h-1z"
                                >
                                    <a href="{{ route('vehicles.create') }}"
                                       class="inline-flex items-center gap-1.5 px-4 py-2 text-sm font-semibold text-white bg-blue-600 hover:bg-blue-700 rounded-xl transition-colors">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                                        </svg>
                                        {{ __('Ajouter un véhicule') }}
                                    </a>
                                </x-ui.empty-state>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($vehicles->hasPages())
            <div class="px-5 py-4 border-t border-gray-100 bg-gray-50/50">
                {{ $vehicles->withQueryString()->links() }}
            </div>
        @endif
    </div>

@endsection
