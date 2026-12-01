@extends('layouts.admin')

@section('header', __('Documents'))

@section('breadcrumb')
    <x-breadcrumb :items="[['label' => __('Documents')]]" />
@endsection

@section('content')

    {{-- En-tête --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div>
            <h2 class="text-lg font-bold text-gray-900">{{ __('Archives numériques') }}</h2>
            <p class="text-sm text-gray-400 mt-0.5">
                {{ __('Total documents: :count', ['count' => $documents->total()]) }}
            </p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('documents.index', ['print' => 1]) }}" target="_blank"
               class="inline-flex items-center gap-2 px-4 py-2.5 text-sm font-semibold text-gray-700 bg-white hover:bg-gray-50 border border-gray-200 rounded-xl transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                </svg>
                {{ __('Exporter PDF') }}
            </a>
            @can('create', \App\Models\Document::class)
                <a href="{{ route('documents.create') }}"
                   class="inline-flex items-center gap-2 px-4 py-2.5 text-sm font-semibold text-white rounded-xl transition-colors"
                   style="background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%); box-shadow: 0 4px 12px rgba(37,99,235,0.3);">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                    </svg>
                    {{ __('Ajouter') }}
                </a>
            @endcan
        </div>
    </div>

    {{-- Tableau --}}
    <div class="bg-white rounded-2xl border border-gray-100 overflow-hidden"
         style="box-shadow: 0 1px 4px rgba(0,0,0,0.04);">

        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead>
                    <tr style="background: #f8fafc; border-bottom: 1px solid #f1f5f9;">
                        <th class="px-5 py-3.5 text-[11px] font-bold uppercase tracking-wider text-gray-400">{{ __('Type') }}</th>
                        <th class="px-5 py-3.5 text-[11px] font-bold uppercase tracking-wider text-gray-400">{{ __('Véhicule') }}</th>
                        <th class="px-5 py-3.5 text-[11px] font-bold uppercase tracking-wider text-gray-400">{{ __('Date début') }}</th>
                        <th class="px-5 py-3.5 text-[11px] font-bold uppercase tracking-wider text-gray-400">{{ __('Date fin') }}</th>
                        <th class="px-5 py-3.5 text-[11px] font-bold uppercase tracking-wider text-gray-400">{{ __('Statut') }}</th>
                        <th class="px-5 py-3.5 text-[11px] font-bold uppercase tracking-wider text-gray-400 text-right">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($documents as $doc)
                        @php
                            $computedStatus = $doc->computed_status;

                            [$statusLabel, $statusCls, $dotCls] = match ($computedStatus) {
                                'archived' => [__('Archivé'), 'bg-gray-100 text-gray-500', 'bg-gray-400'],
                                'expired' => [__('Expiré'), 'bg-red-100 text-red-700', 'bg-red-500'],
                                'expiring_soon' => [__('Bientôt expiré'), 'bg-amber-100 text-amber-700', 'bg-amber-500'],
                                default => [__('Valide'), 'bg-green-100 text-green-700', 'bg-green-500'],
                            };

                            $typeIcons = [
                                'assurance'   => 'M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z',
                                'carte_grise' => 'M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z',
                                'visite_technique' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4',
                                'default'     => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z',
                            ];
                            $icon = $typeIcons[$doc->type] ?? $typeIcons['default'];
                        @endphp
                        <tr class="border-b border-gray-50 hover:bg-blue-50/30 transition-colors duration-100">

                            {{-- Type --}}
                            <td class="px-5 py-4">
                                <div class="flex items-center gap-2.5">
                                    <div class="w-8 h-8 rounded-lg bg-indigo-50 flex items-center justify-center flex-shrink-0">
                                        <svg class="w-4 h-4 text-indigo-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="{{ $icon }}"/>
                                        </svg>
                                    </div>
                                    <span class="text-sm font-semibold text-gray-800 capitalize">
                                        {{ __($doc->type) }}
                                    </span>
                                </div>
                            </td>

                            {{-- Véhicule --}}
                            <td class="px-5 py-4">
                                @if($doc->vehicle)
                                    <p class="text-sm font-bold text-gray-800 font-mono">{{ $doc->vehicle->immatriculation }}</p>
                                    <p class="text-xs text-gray-400 mt-0.5">{{ $doc->vehicle->make }} {{ $doc->vehicle->model }}</p>
                                @else
                                    <span class="text-sm text-gray-400">—</span>
                                @endif
                            </td>

                            {{-- Date début --}}
                            <td class="px-5 py-4">
                                <span class="text-sm text-gray-600 font-medium">
                                    {{ $doc->start_date ? \Carbon\Carbon::parse($doc->start_date)->format('d/m/Y') : '—' }}
                                </span>
                            </td>

                            {{-- Date fin --}}
                            <td class="px-5 py-4">
                                <span class="text-sm font-semibold {{ $computedStatus === 'expired' ? 'text-red-600' : ($computedStatus === 'expiring_soon' ? 'text-amber-700' : 'text-gray-700') }}">
                                    {{ $doc->expiry_date?->format('d/m/Y') ?? '—' }}
                                </span>
                            </td>

                            {{-- Statut --}}
                            <td class="px-5 py-4">
                                <span class="inline-flex items-center gap-1 text-[11px] font-bold px-2.5 py-1 rounded-full {{ $statusCls }}">
                                    <span class="w-1.5 h-1.5 rounded-full inline-block {{ $dotCls }}"></span>
                                    {{ $statusLabel }}
                                </span>
                            </td>

                            {{-- Actions --}}
                            <td class="px-5 py-4">
                                <div class="flex items-center justify-end gap-1">
                                    <a href="{{ route('documents.show', $doc) }}" target="_blank"
                                       title="{{ __('Télécharger') }}"
                                       class="p-2 rounded-lg text-gray-400 hover:text-blue-600 hover:bg-blue-50 transition-colors">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                  d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                                        </svg>
                                    </a>

                                    @can('update', $doc)
                                        <a href="{{ route('documents.edit', $doc) }}"
                                           title="{{ __('Modifier') }}"
                                           class="p-2 rounded-lg text-gray-400 hover:text-amber-600 hover:bg-amber-50 transition-colors">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                      d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                            </svg>
                                        </a>
                                    @endcan

                                    @if($doc->status !== 'archived' && $doc->vehicle)
                                        @can('createForVehicle', [\App\Models\Document::class, $doc->vehicle])
                                            <a href="{{ route('documents.renew', $doc) }}"
                                               title="{{ __('Renouveler') }}"
                                               class="p-2 rounded-lg text-gray-400 hover:text-emerald-600 hover:bg-emerald-50 transition-colors">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                          d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                                                </svg>
                                            </a>
                                        @endcan
                                    @endif

                                    @if($doc->status !== 'archived')
                                        @can('archive', $doc)
                                            <form method="POST" action="{{ route('documents.archive', $doc) }}" class="inline-block"
                                                  onsubmit="return confirm('{{ __('Archiver ce document ? Il ne sera plus visible pour le client.') }}');">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" title="{{ __('Archiver') }}"
                                                        class="p-2 rounded-lg text-gray-400 hover:text-orange-600 hover:bg-orange-50 transition-colors">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                              d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"/>
                                                    </svg>
                                                </button>
                                            </form>
                                        @endcan
                                    @endif

                                    @can('delete', $doc)
                                        <form method="POST" action="{{ route('documents.destroy', $doc) }}" class="inline-block"
                                              onsubmit="return confirm('{{ __('Supprimer définitivement ce document ? Cette action est irréversible.') }}');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" title="{{ __('Supprimer') }}"
                                                    class="p-2 rounded-lg text-gray-400 hover:text-red-600 hover:bg-red-50 transition-colors">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                          d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                                </svg>
                                            </button>
                                        </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-16 text-center">
                                <x-ui.empty-state
                                    :title="__('Aucun document trouvé')"
                                    :description="__('Les documents ajoutés apparaîtront ici.')"
                                    icon="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"
                                />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($documents->hasPages())
            <div class="px-5 py-4 border-t border-gray-100 bg-gray-50/50">
                {{ $documents->withQueryString()->links() }}
            </div>
        @endif
    </div>

@endsection
