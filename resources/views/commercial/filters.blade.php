<form method="GET" action="{{ $filterUrl }}" class="admin-card admin-list-filters commercial-period" aria-label="{{ __('commercial.filters') }}">
    <div class="admin-list-field">
        <label class="form-label" for="commercial-from">{{ __('commercial.from') }}</label>
        <input type="date" id="commercial-from" name="du" class="form-control" value="{{ old('du', $period['du'] ?? '') }}">
        <x-input-error :messages="$errors->get('du')" />
    </div>
    <div class="admin-list-field">
        <label class="form-label" for="commercial-to">{{ __('commercial.to') }}</label>
        <input type="date" id="commercial-to" name="au" class="form-control" value="{{ old('au', $period['au'] ?? '') }}">
        <x-input-error :messages="$errors->get('au')" />
    </div>
    <div class="admin-filter-actions">
        <button class="btn btn-primary">{{ __('commercial.apply') }}</button>
        @if (filled($period['du'] ?? '') || filled($period['au'] ?? ''))
            <a href="{{ $filterUrl }}" class="btn btn-outline-secondary">{{ __('commercial.clear') }}</a>
        @endif
    </div>
    <p class="admin-record-meta mb-0 w-100">{{ __('commercial.period_help') }}</p>
</form>
