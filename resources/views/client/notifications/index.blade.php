@extends('layouts.client')

@section('header', __('Mes notifications'))

@section('breadcrumb')
    <x-breadcrumb :items="[['label' => __('Notifications')]]" />
@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/client-notifications.css') }}?v={{ filemtime(public_path('assets/css/client-notifications.css')) }}">
@endpush

@section('content')
<div class="notification-page">
    <div class="notification-intro">
        <p>{{ __('client_notifications.intro') }}</p>
        <a href="{{ route('notification-preferences.edit') }}" class="btn btn-outline-primary notification-action">
            <i class="bi bi-sliders" aria-hidden="true"></i>{{ __('client_notifications.preferences') }}
        </a>
    </div>

    <div class="notification-columns {{ $expiredDocuments->isEmpty() ? '' : 'notification-columns--with-renewals' }}">
        @if ($expiredDocuments->isNotEmpty())
            <section class="notification-panel notification-renewals" aria-labelledby="expired-documents-title">
                <div class="notification-panel-heading">
                    <h2 id="expired-documents-title">
                        <i class="bi bi-calendar-exclamation" aria-hidden="true"></i>
                        {{ __('client_notifications.expired') }}
                    </h2>
                </div>
                <ul class="notification-list">
                    @foreach ($expiredDocuments as $expiry)
                        @php
                            $document = $expiry['document'];
                        @endphp
                        <li class="notification-renewal">
                            <strong>{{ $document->vehicleDocumentLabel() }}</strong>
                            <span class="notification-meta">{{ $document->vehicle->immatriculation }}</span>
                            <span class="notification-meta">
                                {{ __('Date d’expiration') }}
                                <time datetime="{{ $document->expiry_date->toDateString() }}">{{ $document->expiry_date->format('d/m/Y') }}</time>
                            </span>
                            <x-renewal-action :expiry="$expiry" class="notification-action" />
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        <section class="notification-panel notification-history" aria-labelledby="notification-history-title">
            <div class="notification-panel-heading">
                <h2 id="notification-history-title">{{ __('Historique des notifications') }}</h2>
                <p class="notification-meta">{{ trans_choice('client_notifications.count', $logs->total()) }}</p>
                <nav class="notification-filters" aria-label="{{ __('client_notifications.filter_label') }}">
                    <a href="{{ route('client.notifications.index') }}" @if ($channel === null) aria-current="true" @endif>
                        {{ __('client_notifications.all') }}
                    </a>
                    @foreach ($channels as $key => $filter)
                        <a href="{{ route('client.notifications.index', ['channel' => $key]) }}" @if ($channel === $key) aria-current="true" @endif>
                            {{ $filter['label'] }}
                        </a>
                    @endforeach
                </nav>
            </div>

            @if ($logs->isEmpty())
                <div class="notification-empty">
                    <i class="bi bi-bell" aria-hidden="true"></i>
                    <p>{{ $channel ? __('client_notifications.empty_channel') : __('Aucune notification pour le moment.') }}</p>
                    @if ($channel)
                        <a href="{{ route('client.notifications.index') }}">{{ __('client_notifications.reset') }}</a>
                    @endif
                </div>
            @else
                <ul id="notification-history-items" class="notification-list">
                    @foreach ($logs as $log)
                        @php
                            $expiry = $expiredDocuments->get($log->renewalReminderDocumentId());
                            $document = $expiry['document'] ?? $log->document;
                            $icon = $channels[$log->canal]['icon'] ?? 'bell';
                        @endphp
                        <li class="notification-item">
                            <span class="notification-channel-icon" aria-hidden="true"><i class="bi bi-{{ $icon }}"></i></span>
                            <div class="notification-subject">
                                <h3>{{ $log->displaySubject() }}</h3>
                                @if ($document)
                                    <p class="notification-meta">{{ $document->vehicleDocumentLabel() }}</p>
                                @endif
                                @if ($expiry)
                                    <x-renewal-action :expiry="$expiry" class="notification-action btn-sm" />
                                @endif
                            </div>
                            <div class="notification-delivery">
                                <x-ui.badge :status="$log->deliveryStatus()" :label="$log->displayStatus()" />
                                <span class="notification-meta">{{ $log->displayChannel() }}</span>
                                @if ($log->created_at)
                                    <time class="notification-meta" datetime="{{ $log->created_at->toAtomString() }}">
                                        {{ $log->created_at->format('d/m/Y H:i') }}
                                    </time>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
            @if ($logs->hasPages())
                <div class="notification-pagination">{{ $logs->links() }}</div>
            @endif
        </section>
    </div>
</div>
@endsection
