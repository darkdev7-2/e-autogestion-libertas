@extends(auth()->user()->panelLayoutView())

@section('header', __('Recherche'))

@section('breadcrumb')
    <x-breadcrumb :items="[['label' => __('Recherche')]]" />
@endsection

@section('content')
    <div class="space-y-5">

        {{-- Barre de recherche --}}
        <div class="bg-white rounded-2xl border border-gray-100 px-5 py-4"
             style="box-shadow: 0 1px 4px rgba(0,0,0,0.04);">
            <form action="{{ route('search') }}" method="GET" class="flex items-center gap-3">
                <div class="flex-1 relative">
                    <svg class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400"
                         fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                    <input type="text" name="q" value="{{ $query }}"
                           class="w-full pl-10 pr-4 py-2.5 text-sm rounded-xl border border-gray-200 bg-gray-50 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition"
                           placeholder="{{ __('Immatriculation, nom, type de document…') }}"
                           autofocus>
                </div>
                <button type="submit"
                        class="px-5 py-2.5 text-sm font-bold text-white rounded-xl flex-shrink-0 transition-colors"
                        style="background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%); box-shadow: 0 4px 12px rgba(37,99,235,0.25);">
                    {{ __('Rechercher') }}
                </button>
            </form>
        </div>

        @if(!$query)
            <div class="bg-white rounded-2xl border border-gray-100 px-8 py-12 text-center"
                 style="box-shadow: 0 1px 4px rgba(0,0,0,0.04);">
                <div class="w-12 h-12 rounded-xl bg-gray-50 flex items-center justify-center mx-auto mb-3">
                    <svg class="w-6 h-6 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                </div>
                <p class="text-sm font-semibold text-gray-500">{{ __('Saisissez un mot-clé pour rechercher') }}</p>
            </div>

        @elseif($vehicles->isEmpty() && $documents->isEmpty() && $clients->isEmpty())
            <div class="bg-white rounded-2xl border border-gray-100 px-8 py-12 text-center"
                 style="box-shadow: 0 1px 4px rgba(0,0,0,0.04);">
                <div class="w-12 h-12 rounded-xl bg-gray-50 flex items-center justify-center mx-auto mb-3">
                    <svg class="w-6 h-6 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
                <p class="text-sm font-semibold text-gray-500">{{ __('Aucun résultat pour ":query"', ['query' => $query]) }}</p>
                <p class="text-xs text-gray-400 mt-1">{{ __('Vérifiez l\'orthographe ou essayez un autre terme.') }}</p>
            </div>

        @else
            @php
                $totalResults = $vehicles->count() + ($clients->count() ?? 0) + $documents->count();
            @endphp
            <p class="text-xs text-gray-400 font-medium">
                {{ __(':count résultat(s) pour « :query »', ['count' => $totalResults, 'query' => $query]) }}
            </p>

            {{-- Véhicules --}}
            @if($vehicles->isNotEmpty())
                <div class="bg-white rounded-2xl border border-gray-100 overflow-hidden"
                     style="box-shadow: 0 1px 4px rgba(0,0,0,0.04);">
                    <div class="flex items-center gap-3 px-5 py-4 border-b border-gray-100">
                        <div class="w-7 h-7 rounded-lg bg-blue-50 flex items-center justify-center">
                            <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                      d="M9 17a2 2 0 11-4 0 2 2 0 014 0zM19 17a2 2 0 11-4 0 2 2 0 014 0z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                      d="M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10l2.293 2.293A1 1 0 006 19h8a1 1 0 00.707-.293L17 16H5"/>
                            </svg>
                        </div>
                        <h3 class="text-sm font-bold text-gray-900">{{ __('Véhicules') }}</h3>
                        <span class="ml-auto text-xs font-bold text-gray-400">{{ $vehicles->count() }}</span>
                    </div>
                    <ul class="divide-y divide-gray-50">
                        @foreach($vehicles as $vehicle)
                            <li>
                                <a href="{{ route('vehicles.show', $vehicle) }}"
                                   class="flex items-center justify-between px-5 py-3.5 hover:bg-blue-50/30 transition-colors duration-100">
                                    <div>
                                        <p class="text-sm font-semibold text-gray-900">{{ $vehicle->make }} {{ $vehicle->model }}</p>
                                        <p class="text-xs text-gray-400 mt-0.5">
                                            <span class="font-mono font-bold text-gray-600">{{ strtoupper($vehicle->immatriculation) }}</span>
                                            @if($vehicle->user) · {{ $vehicle->user->name }} @endif
                                            @if($vehicle->year) · {{ $vehicle->year }} @endif
                                        </p>
                                    </div>
                                    <svg class="w-4 h-4 text-gray-300 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                                    </svg>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- Clients --}}
            @if(!empty($clients) && $clients->isNotEmpty())
                <div class="bg-white rounded-2xl border border-gray-100 overflow-hidden"
                     style="box-shadow: 0 1px 4px rgba(0,0,0,0.04);">
                    <div class="flex items-center gap-3 px-5 py-4 border-b border-gray-100">
                        <div class="w-7 h-7 rounded-lg bg-purple-50 flex items-center justify-center">
                            <svg class="w-4 h-4 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                      d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                            </svg>
                        </div>
                        <h3 class="text-sm font-bold text-gray-900">{{ __('Clients') }}</h3>
                        <span class="ml-auto text-xs font-bold text-gray-400">{{ $clients->count() }}</span>
                    </div>
                    <ul class="divide-y divide-gray-50">
                        @foreach($clients as $client)
                            <li>
                                <a href="{{ route('admin.clients.show', $client->id) }}"
                                   class="flex items-center justify-between px-5 py-3.5 hover:bg-blue-50/30 transition-colors duration-100">
                                    <div class="flex items-center gap-3">
                                        <div class="w-8 h-8 rounded-full flex items-center justify-center text-xs font-bold text-white flex-shrink-0"
                                             style="background: linear-gradient(135deg, #8b5cf6 0%, #6d28d9 100%);">
                                            {{ strtoupper(substr($client->name, 0, 2)) }}
                                        </div>
                                        <div>
                                            <p class="text-sm font-semibold text-gray-900">{{ $client->name }}</p>
                                            <p class="text-xs text-gray-400">
                                                {{ $client->email }}
                                                @if($client->phone) · {{ $client->phone }} @endif
                                            </p>
                                        </div>
                                    </div>
                                    <svg class="w-4 h-4 text-gray-300 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                                    </svg>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- Documents --}}
            @if($documents->isNotEmpty())
                <div class="bg-white rounded-2xl border border-gray-100 overflow-hidden"
                     style="box-shadow: 0 1px 4px rgba(0,0,0,0.04);">
                    <div class="flex items-center gap-3 px-5 py-4 border-b border-gray-100">
                        <div class="w-7 h-7 rounded-lg bg-emerald-50 flex items-center justify-center">
                            <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                      d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                        </div>
                        <h3 class="text-sm font-bold text-gray-900">{{ __('Documents') }}</h3>
                        <span class="ml-auto text-xs font-bold text-gray-400">{{ $documents->count() }}</span>
                    </div>
                    <ul class="divide-y divide-gray-50">
                        @foreach($documents as $doc)
                            <li>
                                <a href="{{ route('documents.show', $doc) }}" target="_blank"
                                   class="flex items-center justify-between px-5 py-3.5 hover:bg-blue-50/30 transition-colors duration-100">
                                    <div>
                                        <p class="text-sm font-semibold text-gray-900">
                                            {{ $doc->title ?? ucfirst(str_replace('_', ' ', $doc->type)) }}
                                        </p>
                                        <p class="text-xs text-gray-400 mt-0.5">
                                            @if($doc->vehicle)
                                                <span class="font-mono font-bold text-gray-600">{{ strtoupper($doc->vehicle->immatriculation) }}</span>
                                            @endif
                                            @if($doc->expiry_date)
                                                · {{ __('Exp.') }} {{ $doc->expiry_date->format('d/m/Y') }}
                                            @endif
                                        </p>
                                    </div>
                                    <svg class="w-4 h-4 text-gray-300 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                                    </svg>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        @endif
    </div>
@endsection
