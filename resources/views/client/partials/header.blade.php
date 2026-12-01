@php
    $meta              = $clientNavigation['user'] ?? [];
    $notificationCount = isset($latestNotifications) ? count($latestNotifications) : 0;
    $isPartner         = auth()->user()?->isPartnerUser();
@endphp

<nav class="app-header navbar navbar-expand bg-body">
    <div class="container-fluid">
        <ul class="navbar-nav">
            <li class="nav-item">
                <a class="nav-link" data-lte-toggle="sidebar" href="#" role="button" aria-label="{{ __('Basculer la barre latérale') }}">
                    <i class="bi bi-list"></i>
                </a>
            </li>
        </ul>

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

        <ul class="navbar-nav ms-auto align-items-center gap-1">
            {{-- Sélecteur de langue --}}
            <li class="nav-item d-none d-sm-block">
                <div class="btn-group btn-group-sm" role="group" aria-label="{{ __('Sélecteur de langue') }}">
                    <a href="{{ route('locale.switch', 'fr') }}" class="btn {{ app()->getLocale() === 'fr' ? 'btn-primary' : 'btn-outline-secondary' }}">FR</a>
                    <a href="{{ route('locale.switch', 'en') }}" class="btn {{ app()->getLocale() === 'en' ? 'btn-primary' : 'btn-outline-secondary' }}">EN</a>
                </div>
            </li>

            {{-- Cloche de notifications --}}
            <li class="nav-item dropdown">
                <a class="nav-link position-relative" data-bs-toggle="dropdown" href="#" aria-expanded="false">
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
                        <a href="{{ route('client.notifications.index') }}" class="dropdown-item">
                            <div class="fw-semibold text-truncate">{{ $notification->subject ?? __('Notification') }}</div>
                            <div class="small text-muted">{{ $notification->created_at?->diffForHumans() }}</div>
                        </a>
                    @empty
                        <span class="dropdown-item text-muted small text-center">{{ __('Tout est à jour.') }}</span>
                    @endforelse
                    <div class="dropdown-divider"></div>
                    <a href="{{ route('client.notifications.index') }}" class="dropdown-item dropdown-footer">{{ __('Voir toutes les notifications') }}</a>
                </div>
            </li>

            {{-- Menu profil --}}
            <li class="nav-item dropdown">
                <a class="nav-link d-flex align-items-center gap-2" data-bs-toggle="dropdown" href="#" aria-expanded="false">
                    <span class="admin-avatar {{ $meta['avatar_class'] ?? 'avatar-client' }}">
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
                    <a href="{{ route('notification-preferences.edit') }}" class="dropdown-item">
                        <i class="bi bi-bell me-2"></i>{{ __('Préférences notifications') }}
                    </a>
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
