@extends('layouts.client')

@section('header', __('partner_requests.title'))

@section('breadcrumb')
    <x-breadcrumb :home-url="route('partner.dashboard')" :items="[['label' => __('partner_requests.title')]]" />
@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/partner-requests.css') }}?v={{ filemtime(public_path('assets/css/partner-requests.css')) }}">
@endpush

@section('content')
    <div class="partner-workspace pb-4">
        @include('partner.requests.queue-filters')

        <section class="card content-card partner-queue-card" aria-labelledby="partner-results-title">
            <header class="partner-queue-card-header">
                <h2 id="partner-results-title">
                    {{ __('partner_requests.'.$stage) }} <span class="partner-queue-count">{{ $requests->total() }}</span>
                </h2>
                @if ($stage !== 'all')
                    <a href="{{ route('partner.requests.index', $activeFilters) }}" class="btn btn-outline-secondary btn-sm">
                        {{ __('partner_requests.all') }} <span class="partner-queue-count">{{ $counts['all'] }}</span>
                    </a>
                @endif
            </header>
            <form class="partner-queue-search" action="{{ route('partner.requests.index') }}" method="GET" role="search">
                @if ($stage !== 'all')
                    <input type="hidden" name="stage" value="{{ $stage }}">
                @endif
                <div class="partner-queue-search-field">
                    <label class="form-label fw-semibold" for="partner-request-search">{{ __('partner_requests.search') }}</label>
                    <input type="search" name="search" id="partner-request-search" class="form-control" maxlength="120"
                           placeholder="{{ __('partner_requests.search_placeholder') }}" value="{{ $search }}">
                </div>
                <div class="partner-queue-vehicle-type">
                    <label class="form-label fw-semibold" for="partner-request-vehicle-type">{{ __('Type de véhicule') }}</label>
                    <x-vehicle.type-select id="partner-request-vehicle-type" :selected="$vehicleType" />
                </div>
                <button type="submit" class="btn btn-primary"><i class="bi bi-funnel" aria-hidden="true"></i> {{ __('Appliquer') }}</button>
                @if ($activeFilters !== [])
                    <a href="{{ route('partner.requests.index', $stage === 'all' ? [] : ['stage' => $stage]) }}" class="btn btn-outline-secondary">{{ __('Réinitialiser') }}</a>
                @endif
            </form>

            @include('partner.requests.queue-list', ['emptyTitle' => __($stage !== 'all' || $activeFilters !== [] ? 'partner_requests.empty_filtered' : 'partner_requests.empty_all')])

            @if ($requests->hasPages())
                <div class="partner-queue-pagination">{{ $requests->links('pagination::bootstrap-5') }}</div>
            @endif
        </section>
    </div>
@endsection
