<form method="GET" action="{{ $filterUrl }}" class="admin-card" role="search" aria-label="{{ __('commercial.filters') }}">
    <div class="admin-list-filters border-0">
        @isset ($search)
            <div class="admin-list-field admin-list-search">
                <label for="commercial-search" class="form-label">{{ __('commercial.search_label') }}</label>
                <input type="search" id="commercial-search" name="search" class="form-control" maxlength="255"
                       placeholder="{{ __('commercial.search_placeholder') }}" value="{{ $search }}">
                <x-input-error :messages="$errors->get('search')" />
            </div>
        @endisset
        <div class="admin-list-field">
            <label for="commercial-from" class="form-label">{{ __('commercial.from') }}</label>
            <input type="date" id="commercial-from" name="du" class="form-control" value="{{ old('du', $period['du'] ?? '') }}">
            <x-input-error :messages="$errors->get('du')" />
        </div>
        <div class="admin-list-field">
            <label for="commercial-to" class="form-label">{{ __('commercial.to') }}</label>
            <input type="date" id="commercial-to" name="au" class="form-control" value="{{ old('au', $period['au'] ?? '') }}">
            <x-input-error :messages="$errors->get('au')" />
        </div>
        <div class="admin-filter-actions d-flex flex-wrap gap-2">
            <button type="submit" class="btn btn-primary">{{ __('commercial.apply') }}</button>
            @if (filled($search ?? '') || filled($period['du'] ?? '') || filled($period['au'] ?? ''))
                <a href="{{ $filterUrl }}" class="btn btn-outline-secondary">{{ __('commercial.clear_filters') }}</a>
            @endif
        </div>
        <p class="admin-record-meta mb-0 w-100">{{ __('commercial.period_help') }}</p>
    </div>
</form>
