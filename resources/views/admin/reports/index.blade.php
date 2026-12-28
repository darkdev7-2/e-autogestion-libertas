@extends('layouts.admin')

@section('header', __('Rapports'))

@section('breadcrumb')
    <x-breadcrumb :items="[['label' => __('Rapports')]]" />
@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/admin-reports.css') }}?v={{ filemtime(public_path('assets/css/admin-reports.css')) }}">
@endpush

@section('content')
    @php
        $format = static fn (int|float $number): string => number_format($number, 0, '', ' ');
        $activityMetrics = [
            'new_clients' => [__('Nouveaux clients'), 'person-plus'],
            'new_documents' => [__('Nouveaux documents'), 'file-earmark-plus'],
            'payments_started' => [__('Paiements initiés'), 'credit-card'],
            'notifications_sent' => [__('Notifications envoyées'), 'envelope-check'],
        ];
        $canOpenLogs = auth()->user()->can('viewAny', \App\Models\NotificationLog::class);
        $operations = [
            'pending_reminders' => [__('Rappels en attente ou en file'), 'bell', route('admin.reminders.index')],
            'failed_notifications' => [__('Échecs d’envoi'), 'envelope-exclamation', $canOpenLogs ? route('admin.notifications.index', ['status' => 'failed']) : null],
            'open_tickets' => [__('Tickets à traiter'), 'headset', route('admin.tickets.index')],
        ];
        $globalMetrics = [
            'clients' => [__('Clients'), route('admin.clients.index')],
            'vehicles' => [__('Véhicules'), route('admin.vehicles.index')],
            'documents' => [__('Documents'), route('admin.documents.index')],
        ];
        $statusGroups = [
            [
                'title' => __('Paiements'),
                'counts' => $report['payment_statuses'],
                'empty' => __('Aucun paiement enregistré.'),
                'labels' => [
                    'approved' => __('Approuvé'), 'completed' => __('Terminé'), 'pending' => __('En attente'),
                    'failed' => __('Échoué'), 'refunded' => __('Remboursé'), 'cancelled' => __('Annulé'), 'queued' => __('En file'),
                ],
            ],
            [
                'title' => __('Tickets'),
                'counts' => $report['ticket_statuses'],
                'empty' => __('Aucun ticket enregistré.'),
                'labels' => ['open' => __('Ouvert'), 'closed' => __('Fermé'), 'in_progress' => __('En cours')],
            ],
        ];
        $today = $report['end'];
        $urgentThrough = $today->addDays(7);
        $timezone = config('libertas.timezone_display');
    @endphp

    <div class="report-workspace">
        <section class="admin-card" aria-labelledby="report-period-title">
            <div class="report-panel-header">
                <div>
                    <h2 id="report-period-title">{{ __('Activité de la période') }}</h2>
                    <p class="report-meta">
                        {{ __('Du :from au :to', ['from' => $report['start']->format('d/m/Y'), 'to' => $today->format('d/m/Y')]) }}
                    </p>
                </div>

                <nav class="report-period-options" aria-label="{{ __('Période du rapport') }}">
                    @foreach($periodOptions as $option)
                        <a class="btn btn-outline-secondary" href="{{ route('admin.reports.index', ['period' => $option]) }}"
                           @if($report['period'] === $option) aria-current="true" @endif>
                            {{ __(':days jours', ['days' => (int) $option]) }}
                        </a>
                    @endforeach
                </nav>
            </div>

            <dl class="report-metrics report-period-metrics">
                @foreach($activityMetrics as $key => [$label, $icon])
                    <div class="report-metric">
                        <dt>
                            <span class="admin-record-icon"><i class="bi bi-{{ $icon }}" aria-hidden="true"></i></span>
                            {{ $label }}
                        </dt>
                        <dd>{{ $format($report['activity'][$key]) }}</dd>
                    </div>
                @endforeach
            </dl>
        </section>

        <div class="report-operations-grid">
            <section class="admin-card" aria-labelledby="report-operations-title">
                <div class="report-panel-header">
                    <h2 id="report-operations-title">{{ __('Suivi opérationnel') }}</h2>
                </div>
                <ul class="report-operations" role="list">
                    @foreach($operations as $key => [$label, $icon, $url])
                        <li>
                            @if($url)
                                <a href="{{ $url }}" class="report-operation">
                            @else
                                <div class="report-operation">
                            @endif
                                    <span class="admin-record-icon {{ $key === 'failed_notifications' ? 'report-icon-alert' : '' }}">
                                        <i class="bi bi-{{ $icon }}" aria-hidden="true"></i>
                                    </span>
                                    <span>{{ $label }}</span>
                                    <strong>{{ $format($report['kpis'][$key]) }}</strong>
                            @if($url)
                                    <i class="bi bi-chevron-right report-operation-arrow" aria-hidden="true"></i>
                                </a>
                            @else
                                </div>
                            @endif
                        </li>
                    @endforeach
                </ul>

                @if($report['recent_failed_notifications']->isNotEmpty())
                    <details class="report-disclosure report-notification-history">
                        <summary>{{ __('Derniers échecs d’envoi') }} <i class="bi bi-chevron-down" aria-hidden="true"></i></summary>
                        <ul class="report-log-list" role="list">
                            @foreach($report['recent_failed_notifications'] as $log)
                                @php
                                    $loggedAt = $log->created_at?->timezone($timezone);
                                @endphp
                                <li>
                                    <strong>{{ $log->displaySubject() }}</strong>
                                    <div class="report-meta">
                                        @if($log->user){{ $log->user->name }} · @endif
                                        @if($loggedAt)<time datetime="{{ $loggedAt->toIso8601String() }}">{{ $loggedAt->format('d/m/Y H:i') }}</time>@endif
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    </details>
                @endif
            </section>

            <section class="admin-card" aria-labelledby="report-deadlines-title">
                <div class="report-panel-header">
                    <div>
                        <h2 id="report-deadlines-title">{{ __('Prochaines échéances') }}</h2>
                        <p class="report-meta">{{ __('Jusqu’au :date', ['date' => $report['deadline_end']->format('d/m/Y')]) }}</p>
                    </div>
                    <a href="{{ route('admin.documents.index') }}" class="btn btn-outline-secondary btn-sm">{{ __('Documents') }}</a>
                </div>

                @if($report['upcoming_deadlines']->isEmpty())
                    <p class="report-empty">{{ __('Aucune échéance à venir sur cette période.') }}</p>
                @else
                    <ul class="report-deadlines" role="list">
                        @foreach($report['upcoming_deadlines'] as $deadline)
                            @php
                                $document = $deadline->document;
                                $date = $deadline->date_echeance;
                                $dueOn = $date->toDateString();
                                $isToday = $dueOn === $today->toDateString();
                                $isSoon = $dueOn <= $urgentThrough->toDateString();
                            @endphp
                            <li class="report-deadline">
                                <div>
                                    @if($document)
                                        <a class="report-deadline-title" href="{{ route('admin.documents.show', $document) }}" target="_blank" rel="noopener">
                                            {{ $document->title ?: $document->vehicleDocumentLabel() }}
                                        </a>
                                    @else
                                        <strong>{{ __('Document indisponible') }}</strong>
                                    @endif
                                    <div class="report-meta">
                                        @if($deadline->client)
                                            {{ $deadline->client->name }}
                                            @if($deadline->vehicle) · @endif
                                        @endif
                                        @if($deadline->vehicle)
                                            <a href="{{ route('admin.vehicles.show', $deadline->vehicle) }}">{{ $deadline->vehicle->immatriculation }}</a>
                                        @endif
                                    </div>
                                </div>
                                <div class="report-deadline-date">
                                    <time datetime="{{ $dueOn }}" @class(['report-date-soon' => $isSoon])>{{ $date->format('d/m/Y') }}</time>
                                    @if($isToday)<span>{{ __('Aujourd’hui') }}</span>@endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>

        <section class="admin-card" aria-labelledby="report-totals-title">
            <div class="report-panel-header">
                <h2 id="report-totals-title">{{ __('Totaux actuels') }}</h2>
            </div>
            <dl class="report-metrics report-global-metrics">
                @foreach($globalMetrics as $key => [$label, $url])
                    <div class="report-metric">
                        <dt><a href="{{ $url }}">{{ $label }}</a></dt>
                        <dd>{{ $format($report['kpis'][$key]) }}</dd>
                    </div>
                @endforeach
                <div class="report-metric report-money">
                    <dt><a href="{{ route('admin.payments.index') }}">{{ __('Montant brut des paiements approuvés') }}</a></dt>
                    <dd>{{ $format($report['kpis']['approved_payments_amount']) }} <small>FCFA</small></dd>
                </div>
            </dl>

            <details class="report-disclosure">
                <summary>{{ __('Répartition des paiements et des tickets') }} <i class="bi bi-chevron-down" aria-hidden="true"></i></summary>
                <div class="report-status-groups">
                    @foreach($statusGroups as $group)
                        <div>
                            <h3>{{ $group['title'] }}</h3>
                            @if($group['counts'] === [])
                                <p class="report-meta">{{ $group['empty'] }}</p>
                            @else
                                @php
                                    $total = array_sum($group['counts']);
                                @endphp
                                <dl class="report-status-counts">
                                    @foreach($group['counts'] as $status => $count)
                                        @php
                                            $label = $group['labels'][$status] ?? (\Illuminate\Support\Str::headline($status) ?: __('Inconnu'));
                                        @endphp
                                        <div>
                                            <dt>{{ $label }}</dt>
                                            <dd>
                                                <meter min="0" max="{{ $total }}" value="{{ $count }}" aria-label="{{ $label }}"></meter>
                                                <span>{{ $format($count) }}</span>
                                            </dd>
                                        </div>
                                    @endforeach
                                </dl>
                            @endif
                        </div>
                    @endforeach
                </div>
            </details>
        </section>
    </div>
@endsection
