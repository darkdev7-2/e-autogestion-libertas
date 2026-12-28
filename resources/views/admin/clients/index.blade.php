@extends('layouts.admin')

@section('uses-edit-dialog', 'yes')

@section('header', __('Clients'))
@section('page-summary', __('Total clients: :count', ['count' => $clients->total()]))

@section('breadcrumb')
    <x-breadcrumb :items="[['label' => __('Clients')]]" />
@endsection

@section('page-actions')
    @can('createClient', \App\Models\User::class)
        <button type="button" class="btn btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#modal-import-clients">
            <i class="bi bi-upload" aria-hidden="true"></i> {{ __('Importer') }}
        </button>
        <a href="{{ route('admin.clients.create') }}" class="btn btn-primary">
            <i class="bi bi-plus-lg" aria-hidden="true"></i> {{ __('New client') }}
        </a>
    @endcan
@endsection

@section('content')
    @if(session('success'))
        <x-ui.flash class="mb-5" type="success" :message="session('success')" />
    @endif
    @if(session('error'))
        <x-ui.flash class="mb-5" type="error" :message="session('error')" />
    @endif
    @if($errors->has('file'))
        <x-ui.flash class="mb-5" type="error" :message="$errors->first('file')" />
    @endif

    <x-admin.table-panel :label="__('Clients')" :paginator="$clients->withQueryString()">
        <x-slot:filters>
            <form action="{{ route('admin.clients.index') }}" method="GET"
                  class="admin-list-filters">

                <div class="admin-list-field admin-list-search">
                    <label for="search" class="form-label">
                        {{ __('Search') }}
                    </label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-search" aria-hidden="true"></i></span>
                        <input type="text" name="search" id="search" value="{{ request('search') }}"
                               placeholder="{{ __('Name, email, phone...') }}"
                               class="form-control">
                    </div>
                </div>

                <div class="admin-list-field">
                    <label for="status" class="form-label">
                        {{ __('Status') }}
                    </label>
                    <select name="status" id="status"
                            class="form-select">
                        <option value="">{{ __('All statuses') }}</option>
                        <option value="active"   {{ request('status') === 'active'   ? 'selected' : '' }}>{{ __('Active') }}</option>
                        <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>{{ __('Inactive') }}</option>
                    </select>
                </div>

                <div class="admin-list-field">
                    <label for="sort" class="form-label">
                        {{ __('Sort by') }}
                    </label>
                    <select name="sort" id="sort"
                            class="form-select">
                        <option value="created_at" {{ request('sort') === 'created_at' ? 'selected' : '' }}>{{ __('Date added') }}</option>
                        <option value="name"        {{ request('sort') === 'name'       ? 'selected' : '' }}>{{ __('Name') }}</option>
                        <option value="updated_at"  {{ request('sort') === 'updated_at' ? 'selected' : '' }}>{{ __('Last update') }}</option>
                    </select>
                </div>

                <div class="admin-filter-actions">
                    <button type="submit"
                            class="btn btn-primary">
                        {{ __('Apply filters') }}
                    </button>
                    @if(request()->hasAny(['search', 'status', 'sort']))
                        <a href="{{ route('admin.clients.index') }}"
                           class="btn btn-outline-secondary">
                            {{ __('Reset filters') }}
                        </a>
                    @endif
                </div>
            </form>
        </x-slot:filters>

        <table @class(['table admin-table table-hover align-middle mb-0', 'admin-table-no-results' => $clients->isEmpty()])>
            <thead>
                <tr>
                    <th scope="col">{{ __('Client') }}</th>
                    <th scope="col">{{ __('Contact') }}</th>
                    <th scope="col" class="text-center">{{ __('Vehicles') }}</th>
                    <th scope="col" class="text-center">{{ __('Registered on') }}</th>
                    <th scope="col" class="text-center">{{ __('Status') }}</th>
                    <th scope="col" class="text-end">{{ __('Actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($clients as $client)
                    <tr>

                        {{-- Client --}}
                        <td>
                            <div class="flex items-center gap-3">
                                <div class="admin-record-icon" aria-hidden="true">
                                    {{ mb_strtoupper(mb_substr($client->name, 0, 2)) }}
                                </div>
                                <div class="min-w-0">
                                    @can('viewClient', $client)
                                        <a href="{{ route('admin.clients.show', $client) }}" class="admin-record-name text-decoration-none">{{ $client->name }}</a>
                                    @else
                                        <span class="admin-record-name">{{ $client->name }}</span>
                                    @endcan
                                    <p class="admin-record-meta mb-0">ID #{{ $client->id }}</p>
                                </div>
                            </div>
                        </td>

                        {{-- Contact --}}
                        <td>
                            <p class="text-sm text-gray-700 truncate">{{ $client->email ?? __('Non renseigné') }}</p>
                            <div class="flex items-center gap-2 mt-0.5">
                                <p class="text-xs text-gray-400 mb-0">{{ $client->phone ?? '—' }}</p>
                                <span class="inline-flex items-center gap-1 text-[10px] font-semibold px-2 py-0.5 rounded-full {{ $client->hasVerifiedContact() ? 'bg-blue-50 text-blue-700' : 'bg-amber-50 text-amber-700' }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ $client->hasVerifiedContact() ? 'bg-blue-500' : 'bg-amber-500' }} inline-block"></span>
                                    {{ $client->hasVerifiedContact() ? __('Validé') : __('À valider') }}
                                </span>
                            </div>
                        </td>

                        {{-- Véhicules --}}
                        <td class="text-center">
                            <span class="inline-flex items-center justify-center w-7 h-7 rounded-lg text-xs font-bold
                                         {{ $client->vehicles_count > 0 ? 'bg-blue-100 text-blue-700' : 'bg-gray-100 text-gray-400' }}">
                                {{ $client->vehicles_count }}
                            </span>
                        </td>

                        {{-- Date --}}
                        <td class="text-center">
                            <p class="text-sm text-gray-600 font-medium">{{ $client->created_at->timezone('Africa/Porto-Novo')->format('d/m/Y') }}</p>
                            <p class="text-xs text-gray-400 mt-0.5">{{ $client->created_at->diffForHumans() }}</p>
                        </td>

                        {{-- Statut --}}
                        <td class="text-center">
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
                        <td class="text-end">
                            <div class="admin-cell-actions">
                                @can('viewClient', $client)
                                    <a href="{{ route('admin.clients.show', $client) }}"
                                       title="{{ __('View dossier') }}" aria-label="{{ __('View dossier') }}"
                                       class="btn btn-outline-secondary admin-icon-action">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                  d="M15 12a3 3 0 11-6 0 3 3 0 016 0zM2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                        </svg>
                                    </a>
                                @endcan
                                @can('updateClient', $client)
                                    @if(! $client->usesPhoneAccess() && ! $client->hasVerifiedContact())
                                        <form action="{{ route('admin.clients.lifecycle.update', $client) }}" method="POST" class="inline-block">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="action" value="verify">
                                            <button type="submit"
                                                    title="{{ __('Valider le compte') }}" aria-label="{{ __('Valider le compte') }}"
                                                    class="btn btn-outline-secondary admin-icon-action">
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
                                                    title="{{ __('Renvoyer le lien de vérification') }}" aria-label="{{ __('Renvoyer le lien de vérification') }}"
                                                    class="btn btn-outline-secondary admin-icon-action">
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
                                                    title="{{ __('Renvoyer l’invitation d’activation') }}" aria-label="{{ __('Renvoyer l’invitation d’activation') }}"
                                                    class="btn btn-outline-secondary admin-icon-action">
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
                                                title="{{ $client->status === 'active' ? __('Suspendre') : __('Réactiver') }}" aria-label="{{ $client->status === 'active' ? __('Suspendre') : __('Réactiver') }}"
                                                class="btn btn-outline-secondary admin-icon-action">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                @if($client->status === 'active')
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 9v6m4-6v6M5 12a7 7 0 1114 0 7 7 0 01-14 0z"/>
                                                @else
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.5 12a7.5 7.5 0 101.77-4.847M4 4v5h5"/>
                                                @endif
                                            </svg>
                                        </button>
                                    </form>
                                    <a href="{{ route('admin.clients.edit', ['client' => $client] + $listContext) }}" data-admin-edit aria-haspopup="dialog"
                                       title="{{ __('Edit') }}" aria-label="{{ __('Edit') }}"
                                       class="btn btn-outline-secondary admin-icon-action">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                  d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                        </svg>
                                    </a>
                                @endcan
                                @can('deleteClient', $client)
                                    <x-admin.list-action :action="route('admin.clients.destroy', ['client' => $client, 'from_list' => 1] + $listContext)" :label="__('Supprimer')"
                                        :confirmation="__('Supprimer ce client ainsi que ses véhicules (:count) ?', ['count' => $client->vehicles_count])"
                                        icon="bi-trash" compact />
                                @endcan
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="admin-table-empty">
                            <x-ui.empty-state :title="__('No clients found')"
                                :description="__('Adjust your filters or add a new client.')" icon="bi-people">
                            @can('createClient', \App\Models\User::class)
                                <a class="btn btn-primary" href="{{ route('admin.clients.create') }}">{{ __('New client') }}</a>
                            @endcan
                            </x-ui.empty-state>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </x-admin.table-panel>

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

                    <div>
                        <label for="file-input" class="form-label">{{ __('Cliquez pour sélectionner votre fichier') }}</label>
                        <input type="file" name="file" id="file-input" class="form-control" accept=".xlsx,.xls,.csv" required>
                    </div>

                    <div class="bg-blue-50 p-4 rounded-xl">
                        <div class="flex gap-3">
                            <svg class="w-5 h-5 text-blue-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            <div class="text-xs text-blue-700 leading-relaxed">
                                <strong>{{ __('Note :') }}</strong> {{ __('client_phone.import') }}
                            </div>
                        </div>
                    </div>
                </div>

                <x-slot name="footer">
                    <button type="submit" form="import-form"
                            class="btn btn-primary">
                        {{ __('Démarrer l\'importation') }}
                    </button>
                </x-slot>
            </form>
        </x-ui.modal>
    @endcan

@endsection
