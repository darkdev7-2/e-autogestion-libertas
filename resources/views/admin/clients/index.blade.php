@extends('layouts.admin')

@section('header', __('Client management'))

@section('breadcrumb')
    <x-breadcrumb :items="[['label' => __('Clients')]]" />
@endsection

@section('content')

    {{-- En-tête --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div>
            <h2 class="text-lg font-bold text-gray-900">{{ __('Clients') }}</h2>
            <p class="text-sm text-gray-400 mt-0.5">
                {{ __('Total clients: :count', ['count' => $clients->total()]) }}
            </p>
        </div>
        <div class="flex items-center gap-3">
            @can('createClient', \App\Models\User::class)
                <button type="button" @click="$dispatch('open-modal', 'import-clients')"
                    class="inline-flex items-center gap-2 px-4 py-2.5 text-sm font-semibold text-gray-700 bg-white border border-gray-200 rounded-xl hover:bg-gray-50 transition-colors shadow-sm">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a2 2 0 002 2h12a2 2 0 002-2v-1m-4-8l-4-4m0 0L8 8m4-4v12"/>
                    </svg>
                    {{ __('Importer') }}
                </button>

                <a href="{{ route('admin.clients.create') }}"
                    class="inline-flex items-center gap-2 px-4 py-2.5 text-sm font-semibold text-white rounded-xl transition-colors"
                    style="background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%); box-shadow: 0 4px 12px rgba(37,99,235,0.3);">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                    </svg>
                    {{ __('New client') }}
                </a>
            @endcan
        </div>
    </div>

    {{-- Flash messages --}}
    @if(session('success'))
        <x-ui.flash class="mb-5" type="success" :message="session('success')" />
    @endif
    @if(session('error'))
        <x-ui.flash class="mb-5" type="error" :message="session('error')" />
    @endif
    @if($errors->has('file'))
        <x-ui.flash class="mb-5" type="error" :message="$errors->first('file')" />
    @endif

    {{-- Filtres --}}
    <div class="bg-white rounded-2xl border border-gray-100 p-4 mb-5"
         style="box-shadow: 0 1px 4px rgba(0,0,0,0.04);">
        <form action="{{ route('admin.clients.index') }}" method="GET"
              class="flex flex-wrap gap-3 items-end">

            <div class="flex-1 min-w-[200px]">
                <label for="search" class="block text-xs font-semibold text-gray-500 uppercase tracking-wide mb-1.5">
                    {{ __('Search') }}
                </label>
                <div class="relative">
                    <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400 pointer-events-none"
                         fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                    <input type="text" name="search" id="search" value="{{ request('search') }}"
                           placeholder="{{ __('Name, email, phone...') }}"
                           class="w-full pl-9 pr-4 py-2 text-sm rounded-xl border border-gray-200 bg-gray-50 placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition">
                </div>
            </div>

            <div class="w-44">
                <label for="status" class="block text-xs font-semibold text-gray-500 uppercase tracking-wide mb-1.5">
                    {{ __('Status') }}
                </label>
                <select name="status" id="status"
                        class="w-full py-2 px-3 text-sm rounded-xl border border-gray-200 bg-gray-50 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition">
                    <option value="">{{ __('All statuses') }}</option>
                    <option value="active"   {{ request('status') === 'active'   ? 'selected' : '' }}>{{ __('Active') }}</option>
                    <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>{{ __('Inactive') }}</option>
                </select>
            </div>

            <div class="w-44">
                <label for="sort" class="block text-xs font-semibold text-gray-500 uppercase tracking-wide mb-1.5">
                    {{ __('Sort by') }}
                </label>
                <select name="sort" id="sort"
                        class="w-full py-2 px-3 text-sm rounded-xl border border-gray-200 bg-gray-50 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition">
                    <option value="created_at" {{ request('sort') === 'created_at' ? 'selected' : '' }}>{{ __('Date added') }}</option>
                    <option value="name"        {{ request('sort') === 'name'       ? 'selected' : '' }}>{{ __('Name') }}</option>
                    <option value="updated_at"  {{ request('sort') === 'updated_at' ? 'selected' : '' }}>{{ __('Last update') }}</option>
                </select>
            </div>

            <div class="flex gap-2">
                <button type="submit"
                        class="px-4 py-2 text-sm font-semibold text-white bg-gray-800 hover:bg-gray-900 rounded-xl transition-colors">
                    {{ __('Apply filters') }}
                </button>
                @if(request()->hasAny(['search', 'status', 'sort']))
                    <a href="{{ route('admin.clients.index') }}"
                       class="px-4 py-2 text-sm font-semibold text-gray-500 bg-gray-100 hover:bg-gray-200 rounded-xl transition-colors">
                        {{ __('Reset filters') }}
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
                        <th class="px-5 py-3.5 text-[11px] font-bold uppercase tracking-wider text-gray-400">{{ __('Client') }}</th>
                        <th class="px-5 py-3.5 text-[11px] font-bold uppercase tracking-wider text-gray-400">{{ __('Contact') }}</th>
                        <th class="px-5 py-3.5 text-[11px] font-bold uppercase tracking-wider text-gray-400 text-center">{{ __('Vehicles') }}</th>
                        <th class="px-5 py-3.5 text-[11px] font-bold uppercase tracking-wider text-gray-400 text-center">{{ __('Registered on') }}</th>
                        <th class="px-5 py-3.5 text-[11px] font-bold uppercase tracking-wider text-gray-400 text-center">{{ __('Status') }}</th>
                        <th class="px-5 py-3.5 text-[11px] font-bold uppercase tracking-wider text-gray-400 text-right">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($clients as $client)
                        <tr class="border-b border-gray-50 hover:bg-blue-50/30 transition-colors duration-100">

                            {{-- Client --}}
                            <td class="px-5 py-4">
                                <div class="flex items-center gap-3">
                                    <div class="w-9 h-9 rounded-xl flex items-center justify-center text-white text-xs font-bold flex-shrink-0 shadow-sm"
                                         style="background: linear-gradient(135deg, #6366f1 0%, #4f46e5 100%);">
                                        {{ strtoupper(substr($client->name, 0, 2)) }}
                                    </div>
                                    <div class="min-w-0">
                                        <p class="text-sm font-semibold text-gray-900 truncate leading-tight">{{ $client->name }}</p>
                                        <p class="text-xs text-gray-400 leading-tight mt-0.5">ID #{{ $client->id }}</p>
                                    </div>
                                </div>
                            </td>

                            {{-- Contact --}}
                            <td class="px-5 py-4">
                                <p class="text-sm text-gray-700 truncate">{{ $client->email }}</p>
                                <div class="flex items-center gap-2 mt-0.5">
                                    <p class="text-xs text-gray-400 mb-0">{{ $client->phone ?? '—' }}</p>
                                    <span class="inline-flex items-center gap-1 text-[10px] font-semibold px-2 py-0.5 rounded-full {{ $client->hasVerifiedEmail() ? 'bg-blue-50 text-blue-700' : 'bg-amber-50 text-amber-700' }}">
                                        <span class="w-1.5 h-1.5 rounded-full {{ $client->hasVerifiedEmail() ? 'bg-blue-500' : 'bg-amber-500' }} inline-block"></span>
                                        {{ $client->hasVerifiedEmail() ? __('Validé') : __('À valider') }}
                                    </span>
                                </div>
                            </td>

                            {{-- Véhicules --}}
                            <td class="px-5 py-4 text-center">
                                <span class="inline-flex items-center justify-center w-7 h-7 rounded-lg text-xs font-bold
                                             {{ $client->vehicles_count > 0 ? 'bg-blue-100 text-blue-700' : 'bg-gray-100 text-gray-400' }}">
                                    {{ $client->vehicles_count }}
                                </span>
                            </td>

                            {{-- Date --}}
                            <td class="px-5 py-4 text-center">
                                <p class="text-sm text-gray-600 font-medium">{{ $client->created_at->timezone('Africa/Porto-Novo')->format('d/m/Y') }}</p>
                                <p class="text-xs text-gray-400 mt-0.5">{{ $client->created_at->diffForHumans() }}</p>
                            </td>

                            {{-- Statut --}}
                            <td class="px-5 py-4 text-center">
                                @if($client->status === 'active')
                                    <span class="inline-flex items-center gap-1 text-[11px] font-bold px-2.5 py-1 rounded-full bg-green-100 text-green-700">
                                        <span class="w-1.5 h-1.5 rounded-full bg-green-500 inline-block"></span>{{ __('Active') }}
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 text-[11px] font-bold px-2.5 py-1 rounded-full bg-gray-100 text-gray-500">
                                        <span class="w-1.5 h-1.5 rounded-full bg-gray-400 inline-block"></span>{{ __('Inactive') }}
                                    </span>
                                @endif
                            </td>

                            {{-- Actions --}}
                            <td class="px-5 py-4">
                                <div class="flex items-center justify-end gap-1">
                                    @can('viewClient', $client)
                                        <a href="{{ route('admin.clients.show', $client) }}"
                                           title="{{ __('View dossier') }}"
                                           class="p-2 rounded-lg text-gray-400 hover:text-blue-600 hover:bg-blue-50 transition-colors">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                      d="M15 12a3 3 0 11-6 0 3 3 0 016 0zM2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                            </svg>
                                        </a>
                                    @endcan
                                    @can('updateClient', $client)
                                        @if(! $client->hasVerifiedEmail())
                                            <form action="{{ route('admin.clients.lifecycle.update', $client) }}" method="POST" class="inline-block">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="action" value="verify">
                                                <button type="submit"
                                                        title="{{ __('Valider le compte') }}"
                                                        class="p-2 rounded-lg text-gray-400 hover:text-blue-600 hover:bg-blue-50 transition-colors">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                                    </svg>
                                                </button>
                                            </form>
                                            <form action="{{ route('admin.clients.lifecycle.update', $client) }}" method="POST" class="inline-block">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="action" value="resend_verification">
                                                <button type="submit"
                                                        title="{{ __('Renvoyer le lien de vérification') }}"
                                                        class="p-2 rounded-lg text-gray-400 hover:text-blue-600 hover:bg-blue-50 transition-colors">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 4.26a2 2 0 002.22 0L21 8m-18 8h18a2 2 0 002-2V8a2 2 0 00-2-2H3a2 2 0 00-2 2v6a2 2 0 002 2z"/>
                                                    </svg>
                                                </button>
                                            </form>
                                            <form action="{{ route('admin.clients.lifecycle.update', $client) }}" method="POST" class="inline-block">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="action" value="resend_invitation">
                                                <button type="submit"
                                                        title="{{ __('Renvoyer l’invitation d’activation') }}"
                                                        class="p-2 rounded-lg text-gray-400 hover:text-indigo-600 hover:bg-indigo-50 transition-colors">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 11c0-2.761 2.239-5 5-5m-5 5v6m0-6H9m3 0h3m-3 6H8a2 2 0 01-2-2V9a2 2 0 012-2h3m5 10h1a2 2 0 002-2v-1"/>
                                                    </svg>
                                                </button>
                                            </form>
                                        @endif
                                        <form action="{{ route('admin.clients.lifecycle.update', $client) }}" method="POST"
                                              class="inline-block"
                                              onsubmit="return confirm('{{ $client->status === 'active' ? __('Suspendre ce compte client ?') : __('Réactiver ce compte client ?') }}');">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="action" value="{{ $client->status === 'active' ? 'suspend' : 'reactivate' }}">
                                            <button type="submit"
                                                    title="{{ $client->status === 'active' ? __('Suspendre') : __('Réactiver') }}"
                                                    class="p-2 rounded-lg {{ $client->status === 'active' ? 'text-gray-400 hover:text-red-600 hover:bg-red-50' : 'text-gray-400 hover:text-green-600 hover:bg-green-50' }} transition-colors">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    @if($client->status === 'active')
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 9v6m4-6v6M5 12a7 7 0 1114 0 7 7 0 01-14 0z"/>
                                                    @else
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.5 12a7.5 7.5 0 101.77-4.847M4 4v5h5"/>
                                                    @endif
                                                </svg>
                                            </button>
                                        </form>
                                        <a href="{{ route('admin.clients.edit', $client) }}"
                                           title="{{ __('Edit') }}"
                                           class="p-2 rounded-lg text-gray-400 hover:text-amber-600 hover:bg-amber-50 transition-colors">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                      d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                            </svg>
                                        </a>
                                    @endcan
                                    @can('deleteClient', $client)
                                        <form action="{{ route('admin.clients.destroy', $client) }}" method="POST"
                                              class="inline-block"
                                              onsubmit="return confirm('{{ __('This client owns :count vehicle(s). Confirm deactivation?', ['count' => $client->vehicles_count]) }}');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                    title="{{ __('Deactivate') }}"
                                                    class="p-2 rounded-lg text-gray-400 hover:text-red-600 hover:bg-red-50 transition-colors">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                          d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/>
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
                                <div class="flex flex-col items-center gap-3">
                                    <div class="w-14 h-14 rounded-2xl bg-gray-100 flex items-center justify-center">
                                        <svg class="w-7 h-7 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                                  d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                                        </svg>
                                    </div>
                                    <x-ui.empty-state
                                        :title="__('No clients found')"
                                        :description="__('Adjust your filters or add a new client.')"
                                        icon="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"
                                    >
                                    @can('createClient', \App\Models\User::class)
                                        <a href="{{ route('admin.clients.create') }}"
                                           class="inline-flex items-center gap-1.5 px-4 py-2 text-sm font-semibold text-white bg-blue-600 hover:bg-blue-700 rounded-xl transition-colors">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                                            </svg>
                                            {{ __('New client') }}
                                        </a>
                                    @endcan
                                    </x-ui.empty-state>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($clients->hasPages())
            <div class="px-5 py-4 border-t border-gray-100 bg-gray-50/50">
                {{ $clients->withQueryString()->links() }}
            </div>
        @endif
    </div>

    {{-- Modal d'import --}}
    @can('createClient', \App\Models\User::class)
        <x-ui.modal name="import-clients" :title="__('Importer des clients (Excel/CSV)')">
            <form action="{{ route('admin.clients.import') }}" method="POST" enctype="multipart/form-data" id="import-form">
                @csrf
                <div class="space-y-4">
                    <p class="text-sm text-gray-500">
                        {{ __('Téléchargez un fichier (.xlsx, .xls ou .csv) contenant vos clients. Les colonnes doivent être : Nom, Email, Téléphone, Adresse, Ville.') }}
                    </p>
                    <p class="text-sm">
                        <a href="{{ route('admin.clients.import-template') }}" class="text-blue-600 font-semibold hover:text-blue-800 inline-flex items-center gap-1.5 underline underline-offset-4">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a2 2 0 002 2h12a2 2 0 002-2v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                            </svg>
                            {{ __('Télécharger le modèle (.xlsx)') }}
                        </a>
                    </p>

                    <div class="p-6 border-2 border-dashed border-gray-200 rounded-2xl flex flex-col items-center justify-center bg-gray-50 hover:bg-gray-100 transition-colors cursor-pointer relative"
                         onclick="document.getElementById('file-input').click()">
                        <svg class="w-10 h-10 text-gray-400 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/>
                        </svg>
                        <span class="text-sm font-medium text-gray-600" id="file-name">{{ __('Cliquez pour sélectionner votre fichier') }}</span>
                        <input type="file" name="file" id="file-input" class="hidden" accept=".xlsx,.xls,.csv"
                               onchange="document.getElementById('file-name').textContent = this.files[0].name">
                    </div>

                    <div class="bg-blue-50 p-4 rounded-xl">
                        <div class="flex gap-3">
                            <svg class="w-5 h-5 text-blue-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            <div class="text-xs text-blue-700 leading-relaxed">
                                <strong>{{ __('Note :') }}</strong> {{ __('Les clients recevront un email automatique pour définir leur mot de passe et activer leur compte.') }}
                            </div>
                        </div>
                    </div>
                </div>

                <x-slot name="footer">
                    <button type="submit" form="import-form"
                            class="inline-flex w-full justify-center rounded-xl bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-blue-500 transition-colors sm:w-auto">
                        {{ __('Démarrer l\'importation') }}
                    </button>
                </x-slot>
            </form>
        </x-ui.modal>
    @endcan

@endsection
