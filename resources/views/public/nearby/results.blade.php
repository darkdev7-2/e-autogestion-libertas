<h2 id="nearby-results-title" tabindex="-1">{{ __($distances === null ? 'nearby.results' : 'nearby.nearest') }}</h2>

@if ($locations->isEmpty())
    <p class="nearby-empty">{{ __($distances === null ? 'nearby.empty' : 'nearby.empty_nearby') }}</p>
@else
    <ul class="nearby-results-grid" role="list">
        @foreach ($locations as $location)
            <li class="nearby-address">
                <header>
                    <h3>{{ $location->name }}</h3>
                    @if ($distances !== null)
                        <p class="nearby-distance">{{ __('nearby.distance', ['distance' => number_format($distances[$location->id], 1, app()->getLocale() === 'fr' ? ',' : '.', '')]) }}</p>
                    @endif
                </header>
                <address>
                    <i class="bi bi-geo-alt" aria-hidden="true"></i>
                    {{ implode(' · ', array_filter([$location->address, $location->neighborhood, $location->commune])) }}
                </address>
                <ul class="nearby-offerings" role="list">
                    @foreach ($location->offerings->groupBy('service') as $service => $offerings)
                        <li>
                            <strong>{{ __("nearby.services.$service") }}</strong>
                            <span>{{ $offerings->map(fn ($offering) => \App\Models\Vehicle::typeLabel($offering->vehicle_type))->filter()->implode(', ') }}</span>
                        </li>
                    @endforeach
                </ul>
                @if ($location->opening_hours)
                    <p class="nearby-hours"><i class="bi bi-clock" aria-hidden="true"></i> {{ $location->opening_hours }}</p>
                @endif
                <div class="nearby-actions">
                    <a class="btn btn-outline-primary" href="{{ $location->telephoneUri() }}"><i class="bi bi-telephone" aria-hidden="true"></i> {{ __('nearby.call') }}<span class="visually-hidden"> {{ $location->name }}</span></a>
                    <a class="btn btn-outline-secondary" href="{{ $location->directionsUrl() }}"><i class="bi bi-sign-turn-right" aria-hidden="true"></i> {{ __('nearby.directions') }}<span class="visually-hidden"> {{ $location->name }}</span></a>
                </div>
            </li>
        @endforeach
    </ul>
    @if ($distances === null && $locations->hasPages())
        <div class="nearby-pagination">{{ $locations->links('pagination::bootstrap-5') }}</div>
    @endif
@endif
