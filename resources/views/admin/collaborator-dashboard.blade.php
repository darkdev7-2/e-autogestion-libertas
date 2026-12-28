@extends('layouts.admin')

@section('header', __('collaborator.workspace'))
@section('body-class', 'admin-dashboard-page')

@section('breadcrumb')
    @php
        $today = now(config('libertas.timezone_display'))->startOfDay()->locale(app()->getLocale());
        $weekEnd = $today->copy()->addDays(7);
    @endphp
    <time datetime="{{ $today->toDateString() }}" class="dashboard-date text-capitalize">
        <i class="bi bi-calendar3" aria-hidden="true"></i> {{ $today->isoFormat('dddd D MMMM YYYY') }}
    </time>
@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/admin-dashboard.css') }}?v={{ filemtime(public_path('assets/css/admin-dashboard.css')) }}">
@endpush

@section('content')
    <div class="admin-dashboard">
        <section class="dashboard-activity" aria-labelledby="collaborator-priorities-title">
            <header class="dashboard-section-header">
                <h2 id="collaborator-priorities-title">{{ __('collaborator.priorities') }}</h2>
                <div class="admin-page-actions">
                    @can('create', \App\Models\Vehicle::class)
                        <a class="btn btn-outline-secondary" href="{{ route('admin.vehicles.create') }}">
                            <i class="bi bi-car-front" aria-hidden="true"></i> {{ __('Nouveau véhicule') }}
                        </a>
                    @endcan
                    @can('create', \App\Models\Document::class)
                        <a class="btn btn-primary" href="{{ route('admin.documents.create') }}">
                            <i class="bi bi-plus-lg" aria-hidden="true"></i> {{ __('Ajouter un document') }}
                        </a>
                    @endcan
                </div>
            </header>

            <x-admin.metric-grid class="mb-0" :items="[
                [__('collaborator.open_requests'), $requestSummary['open'], 'clipboard-check'],
                [__('admin_dashboard.overdue'), $countExpired, 'exclamation-circle'],
                [__('admin_dashboard.week'), $countJ7, 'calendar-event'],
                [__('collaborator.open_tickets'), $openTicketsCount, 'life-preserver'],
            ]" />

            @include('admin.partials.dashboard-queues')
        </section>

        <section class="dashboard-card" aria-labelledby="collaborator-tickets-title">
            <header class="dashboard-card-header">
                <h2 id="collaborator-tickets-title">{{ __('collaborator.open_tickets') }}</h2>
                <a class="dashboard-button" href="{{ route('admin.tickets.index', ['status' => 'open']) }}">
                    {{ __('collaborator.view_tickets') }} <i class="bi bi-arrow-right" aria-hidden="true"></i>
                </a>
            </header>
            @if ($latestOpenTickets->isNotEmpty())
                <ul class="dashboard-list">
                    @foreach ($latestOpenTickets as $ticket)
                        <li class="dashboard-client-row">
                            <div class="dashboard-list-main">
                                <a class="dashboard-list-title dashboard-document-link" href="{{ route('admin.tickets.show', $ticket) }}">{{ $ticket->subject }}</a>
                                <span class="dashboard-meta">#{{ $ticket->id }}</span>
                            </div>
                            @php($createdAt = $ticket->created_at->tz(config('libertas.timezone_display'))->locale(app()->getLocale()))
                            <time datetime="{{ $createdAt->toDateString() }}" class="dashboard-meta">{{ $createdAt->isoFormat('D MMM YYYY') }}</time>
                        </li>
                    @endforeach
                </ul>
            @else
                <div class="dashboard-empty">
                    <i class="bi bi-life-preserver" aria-hidden="true"></i>
                    <p>{{ __('collaborator.no_tickets') }}</p>
                </div>
            @endif
        </section>
    </div>
@endsection
