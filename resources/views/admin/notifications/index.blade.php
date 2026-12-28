@extends('layouts.admin')

@section('header', __('Journaux de notifications'))

@section('breadcrumb')
    <x-breadcrumb :items="[['label' => __('Journaux de notifications')]]" />
@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/admin-notification-logs.css') }}?v={{ filemtime(public_path('assets/css/admin-notification-logs.css')) }}">
@endpush

@section('content')
    @php
        $channelLabels = ['email' => __('Email'), 'sms' => __('SMS'), 'whatsapp' => __('WhatsApp'), 'none' => __('Aucun canal')];
        $channelIcons = ['email' => 'envelope', 'sms' => 'chat-left-text', 'whatsapp' => 'whatsapp', 'none' => 'dash-circle'];
        $statusLabels = [
            'failed' => __('Échoué'), 'skipped' => __('Non envoyé'), 'sent' => __('Envoyé'),
            'pending' => __('En attente'), 'queued' => __('En file'),
        ];
        $shortcuts = [
            ['failed', __('Échecs d’envoi'), 'exclamation-circle', 'failed'],
            ['skipped', __('Non envoyées'), 'dash-circle', 'skipped'],
            ['sent', __('Envoyées'), 'check2-circle', 'sent'],
            ['total', __('Toutes les notifications'), 'list-ul', null],
        ];
        $activeFilters = array_filter($filters, fn ($value) => filled($value));
        $baseFilters = \Illuminate\Support\Arr::only($activeFilters, ['search', 'channel']);
        $currentStatus = $activeFilters['status'] ?? null;
        $timezone = config('libertas.timezone_display');
    @endphp

    <div class="notification-log-workspace">
        <nav class="admin-metrics notification-log-shortcuts" aria-label="{{ __('Filtres rapides des notifications') }}">
            @foreach($shortcuts as [$key, $label, $icon, $status])
                <a href="{{ route('admin.notifications.index', $baseFilters + ($status ? ['status' => $status] : [])) }}"
                   class="admin-card notification-log-shortcut notification-log-shortcut-{{ $key }}"
                   @if($currentStatus === $status) aria-current="true" @endif>
                    <span class="admin-record-icon"><i class="bi bi-{{ $icon }}" aria-hidden="true"></i></span>
                    <span class="notification-log-shortcut-label">{{ $label }}</span>
                    <strong>{{ number_format($overview[$key], 0, '', ' ') }}</strong>
                </a>
            @endforeach
        </nav>

        <x-admin.table-panel :label="__('Journaux de notifications')" :paginator="$logs">
            <x-slot:filters>
                <form method="GET" action="{{ route('admin.notifications.index') }}"
                      class="admin-list-filters notification-log-filters"
                      role="search" aria-label="{{ __('Rechercher dans les notifications') }}">
                    <div class="admin-list-field admin-list-search">
                        <label for="notification-search" class="form-label">{{ __('Recherche') }}</label>
                        <input id="notification-search" name="search" type="search" maxlength="255"
                               class="form-control" value="{{ $filters['search'] ?? '' }}" placeholder="{{ __('Destinataire, sujet...') }}">
                    </div>

                    <div class="admin-list-field">
                        <label for="notification-channel" class="form-label">{{ __('Canal') }}</label>
                        <select id="notification-channel" name="channel" class="form-select">
                            <option value="">{{ __('Tous les canaux') }}</option>
                            @foreach($channels as $channel)
                                <option value="{{ $channel }}" @selected(($filters['channel'] ?? null) === $channel)>{{ $channelLabels[$channel] }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="admin-list-field">
                        <label for="notification-status" class="form-label">{{ __('Statut') }}</label>
                        <select id="notification-status" name="status" class="form-select">
                            <option value="">{{ __('Tous les statuts') }}</option>
                            @foreach($statuses as $status)
                                <option value="{{ $status }}" @selected($currentStatus === $status)>{{ $statusLabels[$status] }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="admin-filter-actions">
                        <button type="submit" class="btn btn-primary">{{ __('Appliquer') }}</button>
                        @if($activeFilters)
                            <a href="{{ route('admin.notifications.index') }}" class="btn btn-outline-secondary">{{ __('Réinitialiser') }}</a>
                        @endif
                    </div>
                </form>
            </x-slot:filters>

            @if($logs->isEmpty())
                @if($currentStatus === 'failed')
                    <x-ui.empty-state class="admin-record-empty" icon="bi-check2-circle"
                        :title="__('Aucun échec d’envoi pour ces filtres.')" />
                @elseif($activeFilters)
                    <x-ui.empty-state class="admin-record-empty" icon="bi-search"
                        :title="__('Aucune notification ne correspond aux filtres.')" />
                @else
                    <x-ui.empty-state class="admin-record-empty" icon="bi-envelope"
                        :title="__('Aucune notification enregistrée pour l\'instant.')"
                        :description="__('Les notifications envoyées et les tentatives de livraison apparaîtront ici.')" />
                @endif
            @else
                <p class="notification-log-count">{{ __('Résultats') }} · {{ number_format($logs->total(), 0, '', ' ') }}</p>
                <table class="table admin-table align-middle mb-0 notification-log-table">
                    <thead>
                        <tr>
                            <th scope="col">{{ __('Statut') }}</th>
                            <th scope="col">{{ __('Notification') }}</th>
                            <th scope="col">{{ __('Canal et date') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($logs as $log)
                            @php
                                $status = $log->deliveryStatus();
                                $issue = $log->displayDeliveryIssue();
                                $recipient = $log->user?->name ?: $log->recipient_email;
                                $loggedAt = $log->created_at?->timezone($timezone);
                                $technicalData = is_array($log->data) ? $log->data : [];
                                if ($log->code_erreur && empty($technicalData['error'])) {
                                    $technicalData['error'] = $log->code_erreur;
                                }
                            @endphp
                            <tr @class(['notification-log-failed' => $status === 'failed'])>
                                <td>
                                    <x-ui.badge :status="$status ?? 'default'" :label="$log->displayStatus()" />
                                </td>
                                <td>
                                    <div class="notification-log-subject">{{ $log->displaySubject() }}</div>
                                    @if($recipient)
                                        <div class="notification-log-meta">
                                            {{ $recipient }}@if($log->recipient_email && $recipient !== $log->recipient_email) · {{ $log->recipient_email }}@endif
                                        </div>
                                    @endif
                                    @if($issue)
                                        <p @class(['notification-log-issue', 'notification-log-issue-error' => $status === 'failed'])>{{ $issue }}</p>
                                    @endif
                                    @if($technicalData)
                                        <details class="notification-log-details">
                                            <summary>{{ __('Détails techniques') }}</summary>
                                            <pre>{{ json_encode($technicalData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE) }}</pre>
                                        </details>
                                    @endif
                                </td>
                                <td>
                                    <span class="notification-log-channel">
                                        <i class="bi bi-{{ $channelIcons[$log->canal] ?? 'dash-circle' }}" aria-hidden="true"></i>
                                        {{ $log->displayChannel() }}
                                    </span>
                                    @if($loggedAt)
                                        <time class="notification-log-meta d-block" datetime="{{ $loggedAt->toIso8601String() }}">
                                            {{ $loggedAt->format('d/m/Y H:i') }}
                                        </time>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </x-admin.table-panel>
    </div>
@endsection
