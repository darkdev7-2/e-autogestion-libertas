@php
    $meta = $adminNavigation['user'] ?? [];
    $notificationCount = isset($latestNotifications) ? count($latestNotifications) : 0;
@endphp

<nav class="app-header navbar navbar-expand bg-body">
    <div class="container-fluid">
        <ul class="navbar-nav">
            <li class="nav-item">
                <a class="nav-link" data-lte-toggle="sidebar" href="#" role="button" aria-label="{{ __('Basculer la barre laterale') }}">
                    <i class="bi bi-list"></i>
                </a>
            </li>
        </ul>

        @if (($meta['role'] ?? null) !== 'commercial')
            <form action="{{ route('search') }}" method="GET" class="d-none d-lg-flex align-items-center ms-2 me-auto" role="search">
                <div class="input-group input-group-sm" style="width: 340px;">
                    <span class="input-group-text bg-body border-end-0">
                        <i class="bi bi-search"></i>
                    </span>
                    <input
                        class="form-control border-start-0"
                        type="search"
                        name="q"
                        value="{{ request('q') }}"
                        placeholder="{{ __('Recherche (nom, plaque, VIN...)') }}"
                        aria-label="{{ __('Recherche globale') }}"
                    >
                </div>
            </form>
        @endif

        <ul class="navbar-nav ms-auto align-items-center gap-1">
            <li @class(['nav-item', 'd-none d-sm-block' => ($meta['role'] ?? null) !== 'commercial'])>
                <div class="btn-group btn-group-sm" role="group" aria-label="{{ __('Sélecteur de langue') }}">
                    <a href="{{ route('locale.switch', 'fr') }}" class="btn {{ app()->getLocale() === 'fr' ? 'btn-primary' : 'btn-outline-secondary' }}">FR</a>
                    <a href="{{ route('locale.switch', 'en') }}" class="btn {{ app()->getLocale() === 'en' ? 'btn-primary' : 'btn-outline-secondary' }}">EN</a>
                </div>
            </li>

            @can('viewAny', \App\Models\NotificationLog::class)
                <li class="nav-item dropdown">
                    <a class="nav-link position-relative" data-bs-toggle="dropdown" href="#" aria-expanded="false" aria-label="{{ __('Notifications') }}">
                        <i class="bi bi-bell"></i>
                        @if($notificationCount > 0)
                            <span class="navbar-badge badge text-bg-danger">{{ $notificationCount }}</span>
                        @endif
                    </a>
                    <div class="dropdown-menu dropdown-menu-lg dropdown-menu-end">
                        <span class="dropdown-item dropdown-header">
                            {{ trans_choice('{0} Aucune notification|{1} :count notification|[2,*] :count notifications', $notificationCount, ['count' => $notificationCount]) }}
                        </span>
                        <div class="dropdown-divider"></div>
                        @forelse(($latestNotifications ?? []) as $notification)
                            <a href="{{ route('admin.notifications.index') }}" class="dropdown-item">
                                <div class="fw-semibold text-wrap">{{ $notification->displaySubject() }}</div>
                                <div class="small text-muted text-truncate">{{ $notification->recipient_email }}</div>
                            </a>
                        @empty
                            <span class="dropdown-item text-center text-muted small">{{ __('Tout est à jour.') }}</span>
                        @endforelse
                        <div class="dropdown-divider"></div>
                        <a href="{{ route('admin.notifications.index') }}" class="dropdown-item dropdown-footer text-center">{{ __('Toutes les notifications') }}</a>
                    </div>
                </li>
            @endcan

            <li class="nav-item dropdown">
                <a class="nav-link d-flex align-items-center gap-2" data-bs-toggle="dropdown" href="#" aria-expanded="false">
                    <span class="admin-avatar {{ $meta['avatar_class'] ?? 'avatar-admin' }}">
                        {{ $meta['initials'] ?? 'LB' }}
                    </span>
                    <span class="d-none d-md-inline text-body fw-semibold">{{ auth()->user()->name }}</span>
                </a>
                <div class="dropdown-menu dropdown-menu-end">
                    <span class="dropdown-item-text">
                        <div class="fw-semibold">{{ auth()->user()->name }}</div>
                        <div class="small text-muted">{{ auth()->user()->email }}</div>
                    </span>
                    <div class="dropdown-divider"></div>
                    <a href="{{ route('profile.edit') }}" class="dropdown-item">
                        <i class="bi bi-person me-2"></i>{{ __('Mon profil') }}
                    </a>
                    @can('viewSettings', \App\Models\User::class)
                        <a href="{{ route('admin.settings.index') }}" class="dropdown-item">
                            <i class="bi bi-gear me-2"></i>{{ __('Paramètres') }}
                        </a>
                    @endcan
                    <div class="dropdown-divider"></div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="dropdown-item text-danger">
                            <i class="bi bi-box-arrow-right me-2"></i>{{ __('Déconnexion') }}
                        </button>
                    </form>
                </div>
            </li>
        </ul>
    </div>
</nav>
