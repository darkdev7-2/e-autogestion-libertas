<footer class="app-footer d-flex flex-column flex-md-row justify-content-between align-items-center py-3 text-muted small bg-white border-top">
    <div class="mb-2 mb-md-0">
        <strong class="text-dark">&copy; {{ now()->year }} <a href="{{ url('/') }}" class="text-decoration-none text-primary">{{ config('app.name') }}</a>.</strong>
        <span class="d-none d-sm-inline ms-1">{{ __('Gestion automobile intelligente.') }}</span>
    </div>
    <div class="d-flex align-items-center gap-2">
        <span>{{ auth()->user()?->isPartnerUser() ? __('Espace Partenaire Autosûr') : __('Espace Client Autosûr') }}</span>
        <span class="badge bg-light text-secondary border">v1.0</span>
    </div>
</footer>
