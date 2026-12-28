@php
    $meta              = $clientNavigation['user'] ?? [];
    $notificationCount = isset($latestNotifications) ? count($latestNotifications) : 0;
@endphp

<nav @class(['navbar navbar-expand bg-body', 'app-header' => ! $clientPortal, 'client-portal-header' => $clientPortal])
     aria-label="{{ __('Mon compte') }}">
    <div class="{{ $clientPortal ? 'container' : 'container-fluid' }}">
        @if ($clientPortal)
            <a class="client-portal-skip" href="#client-main">{{ __('Aller au contenu') }}</a>
            <a class="client-portal-brand" href="{{ route('client.dashboard') }}" aria-label="{{ __('client_portal.home') }}">
                <x-brand.logo alt="AutoSûr" width="662" height="196" />
            </a>
            <button class="btn btn-outline-secondary client-portal-menu d-lg-none ms-2" type="button" data-bs-toggle="collapse"
                    data-bs-target="#client-portal-navigation" aria-controls="client-portal-navigation" aria-expanded="false"
                    aria-label="{{ __('Menu') }}">
                <i class="bi bi-list" aria-hidden="true"></i>
            </button>
        @else
        <ul class="navbar-nav">
            <li class="nav-item">
                <a class="nav-link" data-lte-toggle="sidebar" href="#" role="button" aria-label="{{ __('Basculer la barre latérale') }}">
                    <i class="bi bi-list"></i>
                </a>
            </li>
        </ul>
        @endif

        <form action="{{ route('search') }}" method="GET" class="d-none d-lg-flex {{ $clientPortal ? 'client-portal-search ms-4' : 'ms-2' }} align-items-center me-auto" role="search">
            <div class="input-group input-group-sm" @unless ($clientPortal) style="width: 340px;" @endunless>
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
            <li @class(['nav-item', 'd-none d-sm-block' => ! $clientPortal])>
                <div class="btn-group btn-group-sm" role="group" aria-label="{{ __('Sélecteur de langue') }}">
                    <a href="{{ route('locale.switch', 'fr') }}" class="btn {{ app()->getLocale() === 'fr' ? 'btn-primary' : 'btn-outline-secondary' }}">FR</a>
                    <a href="{{ route('locale.switch', 'en') }}" class="btn {{ app()->getLocale() === 'en' ? 'btn-primary' : 'btn-outline-secondary' }}">EN</a>
                </div>
            </li>

            {{-- Cloche de notifications --}}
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
                        @php($expiry = $notificationRenewals[$notification->renewalReminderDocumentId()] ?? null)
                        <div>
                            <a href="{{ route('client.notifications.index') }}" class="dropdown-item">
                                <div class="fw-semibold text-wrap">{{ $notification->displaySubject() }}</div>
                                @if($expiry)
                                    <div class="small text-muted text-wrap">{{ $expiry['document']->vehicleDocumentLabel() }} · {{ $expiry['document']->vehicle->immatriculation }}</div>
                                @endif
                                <div class="small text-muted">{{ $notification->created_at?->diffForHumans() }}</div>
                            </a>
                            @if($expiry)
                                <div class="px-3 pb-2">
                                    <x-renewal-action :expiry="$expiry" class="btn-sm" />
                                </div>
                            @endif
                        </div>
                    @empty
                        <span class="dropdown-item text-muted small text-center">{{ __('Tout est à jour.') }}</span>
                    @endforelse
                    <div class="dropdown-divider"></div>
                    <a href="{{ route('client.notifications.index') }}" class="dropdown-item dropdown-footer">{{ __('Voir toutes les notifications') }}</a>
                </div>
            </li>

            {{-- Menu profil --}}
            <li class="nav-item dropdown">
                <a class="nav-link d-flex align-items-center gap-2" data-bs-toggle="dropdown" href="#" aria-expanded="false"
                   aria-label="{{ __('Mon profil') }}">
                    <span class="admin-avatar {{ $meta['avatar_class'] ?? 'avatar-client' }}" aria-hidden="true">
                        {{ $meta['initials'] ?? 'LB' }}
                    </span>
                    <span @class(['d-none d-md-inline text-body fw-semibold', 'client-portal-profile-name text-truncate' => $clientPortal])>{{ auth()->user()->name }}</span>
                </a>
                <div class="dropdown-menu dropdown-menu-end">
                    <span class="dropdown-item-text">
                        <div class="fw-semibold">{{ auth()->user()->name }}</div>
                        <div class="small text-muted text-break">{{ auth()->user()->email }}</div>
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
