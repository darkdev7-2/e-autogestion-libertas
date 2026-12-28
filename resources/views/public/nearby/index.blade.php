@extends('layouts.public')

@section('title', __('nearby.title').' | AutoSûr')
@section('meta_description', __('nearby.description'))

@push('styles')
    <link rel="canonical" href="{{ route('public.nearby.index') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/nearby-services.css') }}?v={{ filemtime(public_path('assets/css/nearby-services.css')) }}">
@endpush

@push('scripts')
    <script src="{{ asset('assets/js/nearby-services.js') }}?v={{ filemtime(public_path('assets/js/nearby-services.js')) }}" defer></script>
@endpush

@section('content')
    <div class="container nearby-directory">
        <header class="nearby-heading">
            <h1>{{ __('nearby.title') }}</h1>
            <p>{{ __('nearby.description') }}</p>
        </header>

        <form class="nearby-filters" method="GET" action="{{ route('public.nearby.index') }}" id="nearby-filters">
            <div>
                <label class="form-label" for="nearby-service">{{ __('nearby.service') }}</label>
                <select class="form-select" name="service" id="nearby-service">
                    <option value="">{{ __('nearby.all_services') }}</option>
                    @foreach (\App\Models\ServiceLocation::SERVICES as $service)
                        <option value="{{ $service }}" @selected(($filters['service'] ?? null) === $service)>{{ __("nearby.services.$service") }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="form-label" for="nearby-vehicle">{{ __('Type de véhicule') }}</label>
                <x-vehicle.type-select id="nearby-vehicle" name="vehicule" :selected="$filters['vehicule'] ?? null" />
            </div>
            <div>
                <label class="form-label" for="nearby-zone">{{ __('nearby.zone') }}</label>
                <input class="form-control" type="search" id="nearby-zone" name="zone" maxlength="120"
                       value="{{ $filters['zone'] ?? '' }}" placeholder="{{ __('nearby.zone_example') }}">
            </div>
            <button type="submit" class="btn nearby-submit"><i class="bi bi-search" aria-hidden="true"></i> {{ __('Rechercher') }}</button>
        </form>
        <div class="nearby-location">
            <button type="button" class="btn btn-outline-primary" id="nearby-use-location" hidden
                    data-url="{{ route('public.nearby.nearest') }}" data-token="{{ csrf_token() }}"
                    data-loading="{{ __('nearby.loading_location') }}" data-unavailable="{{ __('nearby.location_unavailable') }}"
                    data-denied="{{ __('nearby.location_denied') }}" data-failed="{{ __('nearby.location_failed') }}"
                    aria-controls="nearby-results">
                <i class="bi bi-crosshair" aria-hidden="true"></i> {{ __('nearby.use_location') }}
            </button>
            @if (array_filter($filters, fn ($value) => filled($value)) !== [])
                <a href="{{ route('public.nearby.index') }}">{{ __('nearby.reset_filters') }}</a>
            @endif
            <span role="status" id="nearby-location-status"></span>
        </div>

        <section id="nearby-results" aria-labelledby="nearby-results-title">
            @include('public.nearby.results')
        </section>
    </div>
@endsection
