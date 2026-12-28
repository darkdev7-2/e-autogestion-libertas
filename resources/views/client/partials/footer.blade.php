@if ($clientPortal)
    <footer class="client-portal-footer">
        <div class="container">
            <span>&copy; {{ now()->year }} AutoSûr</span>
            <a href="{{ route('home') }}"><i class="bi bi-arrow-left" aria-hidden="true"></i> {{ __('client_portal.public_site') }}</a>
            <a href="{{ route('tickets.index') }}">{{ __('Support Client') }}</a>
        </div>
    </footer>
@else
<footer class="app-footer d-flex flex-column flex-md-row justify-content-between align-items-center py-3 text-muted small bg-white border-top">
    <div class="mb-2 mb-md-0">
        <strong class="text-dark">&copy; {{ now()->year }} <a href="{{ url('/') }}" class="text-decoration-none text-primary">AutoSûr</a>.</strong>
        <span class="d-none d-sm-inline ms-1">{{ __('Gestion automobile intelligente.') }}</span>
    </div>
    <div class="d-flex align-items-center gap-2">
        <span>{{ auth()->user()?->isPartnerUser() ? __('Espace Partenaire Autosûr') : __('Espace Client Autosûr') }}</span>
        <span class="badge bg-light text-secondary border">v1.0</span>
    </div>
</footer>
@endif
