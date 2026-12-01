@extends('layouts.admin')

@section('header', __('Utilisateurs & rôles'))

@section('breadcrumb')
    <x-breadcrumb :items="[['label' => __('Utilisateurs & rôles')]]" />
@endsection

@section('content')
    @php
        $visibleUsers = $users->getCollection();
        $backofficeCount = $visibleUsers->filter(fn ($user) => in_array($user->primaryRole(), ['admin', 'prestataire', 'collaborateur'], true))->count();
        $clientCount = $visibleUsers->filter(fn ($user) => $user->primaryRole() === 'client')->count();
        $partnerCount = $visibleUsers->filter(fn ($user) => $user->primaryRole() === 'partner')->count();
    @endphp

    @if(session('success'))
        <x-ui.flash class="mb-4" type="success" :message="session('success')" />
    @endif

    {{-- Toolbar --}}
    <div class="card border-0 shadow-sm autosur-toolbar-card mb-4">
        <div class="card-body">
            <div class="row g-3 align-items-center">
                <div class="col-lg-7">
                    <p class="text-uppercase small fw-bold text-primary mb-1">{{ __('Gestion des accès') }}</p>
                    <h4 class="fw-bold text-dark mb-1">{{ __('Utilisateurs & rôles') }}</h4>
                    <p class="text-muted small mb-0">
                        {{ __('Total base de données : :count utilisateurs', ['count' => $users->total()]) }}
                    </p>
                </div>
                <div class="col-lg-5 text-lg-end">
                    @can('create', \App\Models\User::class)
                        <a href="{{ route('admin.users.create') }}" class="btn btn-primary fw-bold">
                            <i class="bi bi-person-plus-fill me-1"></i>{{ __('Nouvel utilisateur') }}
                        </a>
                    @endcan
                </div>
            </div>
        </div>
    </div>

    {{-- KPIs --}}
    <div class="row g-4 mb-4">
        <div class="col-sm-6 col-xl-3">
            <div class="p-3 bg-primary bg-opacity-10 rounded-4 h-100 d-flex align-items-center">
                <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-3 shadow-sm" style="width: 48px; height: 48px;">
                    <i class="bi bi-people-fill fs-5"></i>
                </div>
                <div>
                    <h3 class="fw-bold text-dark mb-0 lh-1">{{ $visibleUsers->count() }}</h3>
                    <div class="text-muted small text-uppercase fw-semibold mt-1">{{ __('Affichés') }}</div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="p-3 bg-dark bg-opacity-10 rounded-4 h-100 d-flex align-items-center">
                <div class="bg-dark text-white rounded-circle d-flex align-items-center justify-content-center me-3 shadow-sm" style="width: 48px; height: 48px;">
                    <i class="bi bi-briefcase-fill fs-5"></i>
                </div>
                <div>
                    <h3 class="fw-bold text-dark mb-0 lh-1">{{ $backofficeCount }}</h3>
                    <div class="text-muted small text-uppercase fw-semibold mt-1">{{ __('Back-office') }}</div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="p-3 bg-success bg-opacity-10 rounded-4 h-100 d-flex align-items-center">
                <div class="bg-success text-white rounded-circle d-flex align-items-center justify-content-center me-3 shadow-sm" style="width: 48px; height: 48px;">
                    <i class="bi bi-person-vcard-fill fs-5"></i>
                </div>
                <div>
                    <h3 class="fw-bold text-dark mb-0 lh-1">{{ $clientCount }}</h3>
                    <div class="text-muted small text-uppercase fw-semibold mt-1">{{ __('Clients') }}</div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="p-3 bg-warning bg-opacity-10 rounded-4 h-100 d-flex align-items-center">
                <div class="bg-warning text-dark rounded-circle d-flex align-items-center justify-content-center me-3 shadow-sm" style="width: 48px; height: 48px;">
                    <i class="bi bi-building-fill-gear fs-5"></i>
                </div>
                <div>
                    <h3 class="fw-bold text-dark mb-0 lh-1">{{ $partnerCount }}</h3>
                    <div class="text-muted small text-uppercase fw-semibold mt-1">{{ __('Partenaires') }}</div>
                </div>
            </div>
        </div>
    </div>

    {{-- Filtres --}}
    <div class="card content-card border-0 shadow-sm mb-4">
        <div class="card-body p-4">
            <form action="{{ route('admin.users.index') }}" method="GET" class="row g-3 align-items-end">
                <div class="col-xl-5">
                    <label for="search" class="form-label small fw-bold text-muted text-uppercase mb-1">{{ __('Recherche') }}</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-search"></i></span>
                        <input
                            type="text"
                            name="search"
                            id="search"
                            value="{{ request('search') }}"
                            placeholder="{{ __('Rechercher par nom, email...') }}"
                            class="form-control border-start-0 ps-0"
                        >
                    </div>
                </div>

                <div class="col-md-5 col-xl-4">
                    <label for="role" class="form-label small fw-bold text-muted text-uppercase mb-1">{{ __('Filtrer par Rôle') }}</label>
                    <select name="role" id="role" class="form-select fw-medium">
                        <option value="">{{ __('Tous les rôles') }}</option>
                        <option value="admin" @selected(request('role') === 'admin')>{{ __('Administrateur') }}</option>
                        <option value="prestataire" @selected(request('role') === 'prestataire')>{{ __('Prestataire') }}</option>
                        <option value="collaborateur" @selected(request('role') === 'collaborateur')>{{ __('Collaborateur') }}</option>
                        <option value="partner" @selected(request('role') === 'partner')>{{ __('Partenaire') }}</option>
                        <option value="client" @selected(request('role') === 'client')>{{ __('Client') }}</option>
                    </select>
                </div>

                <div class="col-md-7 col-xl-3 d-flex gap-2">
                    <button type="submit" class="btn btn-primary fw-bold flex-fill">
                        <i class="bi bi-funnel me-1"></i>{{ __('Appliquer') }}
                    </button>
                    @if(request()->hasAny(['search', 'role']))
                        <a href="{{ route('admin.users.index') }}" class="btn btn-light border fw-bold" title="{{ __('Réinitialiser les filtres') }}">
                            <i class="bi bi-x-circle text-muted"></i>
                        </a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    {{-- Liste des Utilisateurs --}}
    <div class="card content-card table-card border-0 shadow-sm">
        <div class="card-header autosur-section-head bg-white border-bottom-0 pt-4 pb-2 px-4 d-flex align-items-center justify-content-between">
            <h5 class="card-title fw-bold mb-0"><i class="bi bi-people text-secondary me-2"></i>{{ __('Liste des utilisateurs') }}</h5>
            <span class="badge text-bg-light text-dark border">{{ $users->total() }}</span>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="px-4 text-uppercase small text-muted">{{ __('Utilisateur') }}</th>
                        <th class="text-uppercase small text-muted">{{ __('Email') }}</th>
                        <th class="text-uppercase small text-muted">{{ __('Rôle') }}</th>
                        <th class="text-uppercase small text-muted">{{ __('Inscrit le') }}</th>
                        <th class="px-4 text-uppercase small text-muted text-end">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($users as $user)
                        @php
                            $role = $user->primaryRole();

                            [$avatarClass, $roleLabel, $badgeClass] = match ($role) {
                                'admin'         => ['avatar-admin', __('Administrateur'), 'text-bg-primary'],
                                'prestataire'   => ['avatar-prestataire', __('Prestataire'), 'text-bg-warning text-dark'],
                                'collaborateur' => ['avatar-collaborateur', __('Collaborateur'), 'text-bg-dark'],
                                'partner'       => ['avatar-partner', __('Partenaire'), 'text-bg-success'],
                                default         => ['avatar-client', __('Client'), 'text-bg-secondary'],
                            };
                        @endphp
                        <tr>
                            <td class="px-4">
                                <div class="d-flex align-items-center gap-3">
                                    <span class="admin-avatar shadow-sm {{ $avatarClass }}">
                                        {{ strtoupper(substr($user->name, 0, 2)) }}
                                    </span>
                                    <span class="fw-semibold text-dark text-truncate" style="max-width: 180px;" title="{{ $user->name }}">{{ $user->name }}</span>
                                </div>
                            </td>
                            <td>
                                <span class="text-muted fw-medium text-truncate d-inline-block" style="max-width: 220px;" title="{{ $user->email }}">{{ $user->email }}</span>
                            </td>
                            <td>
                                <span class="badge {{ $badgeClass }}">{{ $roleLabel }}</span>
                            </td>
                            <td>
                                <div class="fw-medium text-dark">{{ $user->created_at->format('d/m/Y') }}</div>
                                <div class="text-muted small">{{ $user->created_at->diffForHumans() }}</div>
                            </td>
                            <td class="px-4 text-end">
                                <div class="d-inline-flex gap-2">
                                    @can('update', $user)
                                        <a
                                            href="{{ route('admin.users.edit', $user->id) }}"
                                            title="{{ __('Modifier') }}"
                                            class="btn btn-outline-warning btn-sm fw-bold"
                                        >
                                            <i class="bi bi-pencil-square"></i>
                                        </a>
                                    @endcan
                                    @can('delete', $user)
                                        <form
                                            action="{{ route('admin.users.destroy', $user->id) }}"
                                            method="POST"
                                            class="d-inline-block"
                                            onsubmit="return confirm('{{ __('Supprimer définitivement cet utilisateur ?') }}');"
                                        >
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" title="{{ __('Supprimer') }}" class="btn btn-outline-danger btn-sm fw-bold">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-5 text-center">
                                <x-ui.empty-state
                                    class="py-2"
                                    :title="__('Aucun utilisateur trouvé')"
                                    :description="__('Modifiez vos filtres ou créez un nouvel utilisateur.')"
                                    icon="bi-person-x"
                                />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($users->hasPages())
            <div class="card-footer bg-white pt-4 pb-3">
                {{ $users->withQueryString()->links() }}
            </div>
        @endif
    </div>
@endsection
