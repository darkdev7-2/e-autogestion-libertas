@extends('layouts.client')

@section('header', __('partner_requests.dashboard'))

@section('breadcrumb')
    <x-breadcrumb :home-url="route('partner.dashboard')" :items="[['label' => __('Tableau de bord')]]" />
@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/partner-requests.css') }}?v={{ filemtime(public_path('assets/css/partner-requests.css')) }}">
@endpush

@section('content')
    <div class="partner-workspace pb-4">
        @include('partner.requests.queue-filters')

        <section class="card content-card partner-queue-card" aria-labelledby="partner-open-title">
            <header class="partner-queue-card-header">
                <h2 id="partner-open-title">{{ __('partner_requests.open_requests') }}</h2>
                <a href="{{ route('partner.requests.index') }}" class="btn btn-outline-primary btn-sm">
                    {{ __('partner_requests.all') }} <i class="bi bi-arrow-right" aria-hidden="true"></i>
                </a>
            </header>
            @include('partner.requests.queue-list', ['emptyTitle' => __('partner_requests.empty_open')])
        </section>

        <section class="card content-card partner-queue-card" aria-labelledby="partner-vehicles-title">
            <header class="partner-queue-card-header">
                <h2 id="partner-vehicles-title">{{ __('partner_requests.assigned_vehicles') }} <span class="partner-queue-count">{{ $assignedVehicleCount }}</span></h2>
                <a href="{{ route('partner.vehicles.index') }}" class="btn btn-outline-secondary btn-sm">{{ __('partner_requests.view_vehicles') }}</a>
            </header>
        </section>
    </div>
@endsection
