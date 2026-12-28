@extends('layouts.admin')

@section('uses-edit-dialog', 'yes')
@section('header', __('Utilisateurs & rôles'))

@section('breadcrumb')
    <x-breadcrumb :items="[['label' => __('Utilisateurs & rôles')]]" />
@endsection

@section('page-actions')
    @can('create', \App\Models\User::class)
        <a href="{{ route('admin.users.create') }}" class="btn btn-primary">
            <i class="bi bi-person-plus" aria-hidden="true"></i> {{ __('Nouvel utilisateur') }}
        </a>
    @endcan
@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/admin-user-access.css') }}?v={{ filemtime(public_path('assets/css/admin-user-access.css')) }}">
@endpush

@section('content')
    @php
        $roleLabels = [
            'admin' => __('Administrateur'),
            'prestataire' => __('Prestataire'),
            'collaborateur' => __('Collaborateur'),
            'commercial' => __('commercial.role'),
            'partner' => __('Partenaire'),
            'client' => __('Client'),
        ];
        $statusLabels = ['active' => __('Actif'), 'inactive' => __('Inactif')];
        $shortcuts = [
            ['total', __('Tous les comptes'), 'people', null],
            ['active', __('Comptes actifs'), 'person-check', 'active'],
            ['inactive', __('Comptes inactifs'), 'person-dash', 'inactive'],
        ];
        $activeFilters = array_filter($filters, fn ($value) => filled($value));
        $baseFilters = \Illuminate\Support\Arr::only($activeFilters, ['search', 'role']);
        $currentStatus = $activeFilters['status'] ?? null;
        $listContext = $activeFilters + ($users->currentPage() > 1 ? ['page' => $users->currentPage()] : []);
        $timezone = config('libertas.timezone_display');
    @endphp

    <div class="user-access-workspace">
        @if(session('success'))
            <x-ui.flash class="mb-3" type="success" :message="session('success')" />
        @endif

        <nav class="user-access-shortcuts" aria-label="{{ __('Filtres rapides des comptes') }}">
            @foreach($shortcuts as [$key, $label, $icon, $status])
                <a href="{{ route('admin.users.index', $baseFilters + ($status ? ['status' => $status] : [])) }}"
                   class="admin-card user-access-shortcut"
                   @if($currentStatus === $status) aria-current="true" @endif>
                    <span class="admin-record-icon"><i class="bi bi-{{ $icon }}" aria-hidden="true"></i></span>
                    <span>{{ $label }}</span>
                    <strong>{{ number_format($overview[$key], 0, '', ' ') }}</strong>
                </a>
            @endforeach
        </nav>

        <x-admin.table-panel :label="__('Liste des utilisateurs')" :paginator="$users">
            <x-slot:filters>
                <form action="{{ route('admin.users.index') }}" method="GET" class="admin-list-filters user-access-filters"
                      role="search" aria-label="{{ __('Rechercher un compte') }}">
                    <div class="admin-list-field admin-list-search">
                        <label for="user-search" class="form-label">{{ __('Recherche') }}</label>
                        <input id="user-search" name="search" type="search" class="form-control" maxlength="255"
                               value="{{ $filters['search'] ?? '' }}" placeholder="{{ __('Nom, e-mail ou téléphone') }}">
                    </div>

                    <div class="admin-list-field">
                        <label for="user-role" class="form-label">{{ __('Rôle') }}</label>
                        <select id="user-role" name="role" class="form-select">
                            <option value="">{{ __('Tous les rôles') }}</option>
                            @foreach($roleLabels as $role => $label)
                                <option value="{{ $role }}" @selected(($filters['role'] ?? null) === $role)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="admin-list-field">
                        <label for="user-status" class="form-label">{{ __('État du compte') }}</label>
                        <select id="user-status" name="status" class="form-select">
                            <option value="">{{ __('Tous les états') }}</option>
                            @foreach($statusLabels as $status => $label)
                                <option value="{{ $status }}" @selected($currentStatus === $status)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="admin-filter-actions">
                        <button type="submit" class="btn btn-primary">{{ __('Appliquer') }}</button>
                        @if($activeFilters)
                            <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary">{{ __('Réinitialiser') }}</a>
                        @endif
                    </div>
                </form>
            </x-slot:filters>

            @if($users->isEmpty())
                <x-ui.empty-state class="admin-record-empty" icon="bi-person-x"
                    :title="$activeFilters ? __('Aucun compte ne correspond aux filtres.') : __('Aucun utilisateur trouvé')" />
            @else
                <p class="user-access-count">{{ __('Résultats') }} · {{ number_format($users->total(), 0, '', ' ') }}</p>
                <table class="table admin-table align-middle mb-0 user-access-table">
                    <thead>
                        <tr>
                            <th scope="col">{{ __('Compte') }}</th>
                            <th scope="col">{{ __('Rôle') }}</th>
                            <th scope="col">{{ __('Accès') }}</th>
                            <th scope="col" class="text-end">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($users as $user)
                            @php
                                $role = $user->primaryRole();
                                $active = $user->isActive();
                                $self = auth()->user()->is($user);
                                $registered = $user->created_at?->timezone($timezone);
                            @endphp
                            <tr>
                                <td>
                                    <div class="user-access-identity">
                                        <span class="admin-record-icon user-access-initials" aria-hidden="true">{{ mb_strtoupper(mb_substr($user->name, 0, 2)) }}</span>
                                        <div>
                                            <div class="user-access-name">
                                                <strong>{{ $user->name }}</strong>
                                                @if($self)<small>{{ __('Votre compte') }}</small>@endif
                                            </div>
                                            <div class="user-access-meta">{{ $user->email }}</div>
                                            @if($user->phone || $registered)
                                                <div class="user-access-meta">
                                                    @if($user->phone){{ $user->phone }}@endif
                                                    @if($user->phone && $registered) · @endif
                                                    @if($registered)
                                                        {{ __('Inscrit le') }}
                                                        <time datetime="{{ $registered->toIso8601String() }}">{{ $registered->format('d/m/Y') }}</time>
                                                    @endif
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <x-ui.badge :status="$role === 'admin' ? 'primary' : 'default'"
                                        :label="$roleLabels[$role] ?? __('Rôle indisponible')" />
                                </td>
                                <td>
                                    <x-ui.badge :status="$active ? 'active' : 'secondary'"
                                        :label="$statusLabels[$active ? 'active' : 'inactive']" />
                                    @if($active && $role === 'client' && !$user->hasVerifiedContact())
                                        <div class="user-access-meta user-access-email-pending">{{ $user->usesPhoneAccess() ? __('client_phone.pending') : __('E-mail à confirmer') }}</div>
                                    @endif
                                </td>
                                <td class="text-end">
                                    <div class="admin-cell-actions user-access-actions">
                                        @can('update', $user)
                                            <a href="{{ route('admin.users.edit', $user) }}" data-admin-edit aria-haspopup="dialog"
                                               class="btn btn-sm btn-outline-primary" aria-label="{{ __('Modifier :name', ['name' => $user->name]) }}">
                                                <i class="bi bi-pencil" aria-hidden="true"></i> {{ __('Modifier') }}
                                            </a>
                                        @endcan
                                        @can('toggleStatus', $user)
                                            <x-admin.list-action :action="route($role === 'client' ? 'admin.clients.lifecycle.update' : 'admin.users.toggle-status', $user)"
                                                method="PATCH" variant="outline-secondary"
                                                :label="$active ? __('Désactiver') : __('Réactiver')"
                                                :confirmation="$active ? __('Désactiver ce compte utilisateur ?') : __('Réactiver ce compte utilisateur ?')"
                                                :icon="$active ? 'bi-pause-circle' : 'bi-play-circle'">
                                                @if($role === 'client')
                                                    <input type="hidden" name="action" value="{{ $active ? 'suspend' : 'reactivate' }}">
                                                @else
                                                    <input type="hidden" name="status" value="{{ $active ? 'inactive' : 'active' }}">
                                                @endif
                                            </x-admin.list-action>
                                        @endcan
                                        @can('delete', $user)
                                            <details class="user-access-more">
                                                <summary class="btn btn-sm btn-outline-secondary">
                                                    {{ __('Plus') }} <i class="bi bi-chevron-down" aria-hidden="true"></i>
                                                </summary>
                                                <div class="user-access-delete">
                                                    <x-admin.list-action :action="route('admin.users.destroy', ['user' => $user, 'from_list' => 1] + $listContext)"
                                                        :label="__('Supprimer')"
                                                        :confirmation="__('Supprimer ce compte et les véhicules qui lui appartiennent ?')"
                                                        icon="bi-trash" />
                                                </div>
                                            </details>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </x-admin.table-panel>
    </div>
@endsection
