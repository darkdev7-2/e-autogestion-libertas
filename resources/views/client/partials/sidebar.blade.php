@php
    $meta     = $clientNavigation['user'] ?? [];
    $sections = $clientNavigation['sections'] ?? [];
@endphp

<aside class="app-sidebar shadow" data-bs-theme="dark">
    <div class="sidebar-brand">
        @php
            $isPartner = auth()->user()?->isPartnerUser();
            $homeRoute  = $isPartner ? 'partner.dashboard' : 'client.dashboard';
        @endphp
        <a href="{{ route($homeRoute) }}" class="brand-link text-decoration-none px-3 py-3 d-flex align-items-center justify-content-center">
            <x-brand.logo
                variant="horizontal"
                class="brand-logo-image brand-logo-image--sidebar"
                alt="Logo AUTO SUR"
            />
        </a>
    </div>

    <div class="sidebar-wrapper">
        <nav class="mt-2">
            <ul class="nav sidebar-menu flex-column" data-lte-toggle="treeview" role="menu" data-accordion="false">
                @foreach($sections as $section)
                    @if($section['label'])
                        <li class="nav-header">{{ $section['label'] }}</li>
                    @endif

                    @foreach($section['items'] as $item)
                        <li class="nav-item">
                            <a href="{{ route($item['route']) }}" class="nav-link {{ $item['active'] ? 'active' : '' }}">
                                <span class="nav-icon d-inline-flex align-items-center justify-content-center">
                                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="{{ $item['active'] ? '2.2' : '1.75' }}" d="{{ $item['icon'] }}" />
                                    </svg>
                                </span>
                                <p>{{ $item['label'] }}</p>
                            </a>
                        </li>
                    @endforeach
                @endforeach
            </ul>
        </nav>
    </div>

    @auth
        <div class="sidebar-user-panel px-3 py-3 mt-auto">
            <div class="d-flex align-items-center justify-content-between gap-3">
                <div class="d-flex align-items-center gap-3 min-w-0">
                    <span class="admin-avatar {{ $meta['avatar_class'] ?? 'avatar-client' }}">
                        {{ $meta['initials'] ?? 'LB' }}
                    </span>
                    <div class="min-w-0">
                        <div class="fw-semibold text-white text-truncate">{{ auth()->user()->name }}</div>
                        <span class="badge {{ $meta['role_badge_class'] ?? 'text-bg-info' }}">
                            {{ $meta['role_label'] ?? __('Client') }}
                        </span>
                    </div>
                </div>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="btn btn-outline-light btn-sm" title="{{ __('Déconnexion') }}">
                        <i class="bi bi-box-arrow-right"></i>
                    </button>
                </form>
            </div>
        </div>
    @endauth
</aside>
