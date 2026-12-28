<nav class="partner-queue-filters" aria-label="{{ __('partner_requests.filters') }}">
    @foreach (['ready' => 'clipboard-check', 'started' => 'person-check', 'waiting' => 'hourglass-split', 'history' => 'archive'] as $filter => $icon)
        <a href="{{ route('partner.requests.index', ['stage' => $filter] + ($activeFilters ?? [])) }}"
           class="partner-queue-filter" @if (($stage ?? null) === $filter) aria-current="page" @endif>
            <span class="partner-queue-filter-icon" aria-hidden="true"><i class="bi bi-{{ $icon }}"></i></span>
            <span>
                <span class="partner-queue-filter-label">{{ __('partner_requests.'.$filter) }}</span>
                <strong>{{ $counts[$filter] }}</strong>
            </span>
        </a>
    @endforeach
</nav>
