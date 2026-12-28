@extends('layouts.admin')

@section('header', __('Tableau de bord'))
@section('body-class', 'admin-dashboard-page')

@section('breadcrumb')
    @php
        $today = now(config('libertas.timezone_display'))->startOfDay()->locale(app()->getLocale());
    @endphp
    <time datetime="{{ $today->toDateString() }}" class="dashboard-date text-capitalize">
        <i class="bi bi-calendar3" aria-hidden="true"></i> {{ $today->isoFormat('dddd D MMMM YYYY') }}
    </time>
@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/admin-dashboard.css') }}?v={{ filemtime(public_path('assets/css/admin-dashboard.css')) }}">
@endpush

@section('content')
    @php
        $weekEnd = $today->copy()->addDays(7);
        $formatCount = fn (int $value): string => number_format($value, thousands_separator: app()->isLocale('fr') ? "\u{202f}" : ',');
        $metrics = [
            ['key' => 'quotes', 'value' => $requestSummary['pending'], 'icon' => 'clipboard-check', 'tone' => 'brand'],
            ['key' => 'in_progress', 'value' => $requestSummary['in_progress'], 'icon' => 'layers', 'tone' => 'neutral'],
            ['key' => 'week', 'value' => $countJ7, 'icon' => 'calendar-event', 'tone' => 'warning',
                'note' => trans_choice('admin_dashboard.due_today', $countToday)],
            ['key' => 'overdue', 'value' => $countExpired, 'icon' => 'exclamation-circle', 'tone' => 'danger',
                'note' => trans_choice('admin_dashboard.upcoming_month', $countJ30)],
        ];
        $documentSegments = [
            ['key' => 'valid', 'count' => $documentStatus['valid'], 'color' => '#12a876'],
            ['key' => 'expiring', 'count' => $documentStatus['expiring'], 'color' => '#e8a033'],
            ['key' => 'expired', 'count' => $documentStatus['expired'], 'color' => '#df5b58'],
        ];
        $documentTotal = array_sum(array_column($documentSegments, 'count'));
        $quickActions = array_filter([
            ['label' => __('Nouveau client'), 'route' => 'admin.clients.create', 'icon' => 'person-plus', 'allowed' => auth()->user()->can('createClient', \App\Models\User::class)],
            ['label' => __('Nouveau véhicule'), 'route' => 'admin.vehicles.create', 'icon' => 'car-front', 'allowed' => auth()->user()->can('create', \App\Models\Vehicle::class)],
            ['label' => __('Tickets'), 'route' => 'admin.tickets.index', 'icon' => 'life-preserver', 'allowed' => auth()->user()->can('viewAny', \App\Models\Ticket::class)],
        ], fn (array $action): bool => $action['allowed']);
        $overviewMetrics = [
            'requests' => 'inbox', 'clients' => 'people', 'vehicles' => 'car-front', 'documents' => 'file-earmark-text',
        ];
        $hasActivity = $activitySummary['requests'] + $activitySummary['clients'] + $activitySummary['vehicles'] > 0;
        $formatAmount = fn (float $amount): string => number_format(
            $amount, floor($amount) === $amount ? 0 : 2, app()->isLocale('fr') ? ',' : '.',
            app()->isLocale('fr') ? "\u{202f}" : ',',
        );
    @endphp

    <div class="admin-dashboard">
        <section class="dashboard-activity" aria-labelledby="dashboard-activity-title">
            @include('admin.partials.dashboard-period')

            <dl class="dashboard-metrics dashboard-overview-metrics mb-0">
                <div class="dashboard-card dashboard-metric dashboard-gross-metric">
                    <dt>{{ __('admin_dashboard.gross_receipts') }}</dt>
                    <dd class="dashboard-metric-value mb-0">{{ $formatAmount($activitySummary['gross']) }} <span>FCFA</span></dd>
                    <dd class="dashboard-meta mb-0">{{ trans_choice('admin_dashboard.confirmed_payment_count', $activitySummary['payments']) }}</dd>
                </div>
                @foreach ($overviewMetrics as $key => $icon)
                    <div class="dashboard-card dashboard-metric">
                        <span class="dashboard-metric-icon dashboard-tone-brand" aria-hidden="true"><i class="bi bi-{{ $icon }}"></i></span>
                        <dt>{{ __('admin_dashboard.new_'.$key) }}</dt>
                        <dd class="dashboard-metric-value mb-0">{{ $formatCount($activitySummary[$key]) }}</dd>
                    </div>
                @endforeach
            </dl>

            <section class="dashboard-activity" aria-labelledby="dashboard-trend-title">
                <header class="dashboard-section-header">
                    <h2 id="dashboard-trend-title">{{ __('admin_dashboard.activity_trend') }}</h2>
                </header>
                <div class="dashboard-columns">
                    <section class="dashboard-card" aria-labelledby="dashboard-payments-title">
                        <header class="dashboard-card-header">
                            <div>
                                <h3 id="dashboard-payments-title">{{ __('admin_dashboard.gross_receipts') }}</h3>
                                <p>{{ __('admin_dashboard.payment_chart_detail') }}</p>
                            </div>
                            @can('viewAny', \App\Models\Payment::class)
                                <a class="dashboard-button" href="{{ route('admin.payments.index') }}">{{ __('Paiements') }}</a>
                            @endcan
                        </header>
                        @if ($activitySummary['payments'] > 0)
                            <div class="dashboard-chart"><canvas id="chartPayments" role="img" aria-labelledby="dashboard-payments-title"></canvas></div>
                        @else
                            <div class="dashboard-empty"><p>{{ __('admin_dashboard.no_payments') }}</p></div>
                        @endif
                    </section>

                    <section class="dashboard-card" aria-labelledby="dashboard-new-activity-title">
                        <header class="dashboard-card-header">
                            <h3 id="dashboard-new-activity-title">{{ __('admin_dashboard.activity_chart_title') }}</h3>
                        </header>
                        @if ($hasActivity)
                            <div class="dashboard-chart"><canvas id="chartActivity" role="img" aria-labelledby="dashboard-new-activity-title"></canvas></div>
                        @else
                            <div class="dashboard-empty"><p>{{ __('admin_dashboard.no_activity') }}</p></div>
                        @endif
                    </section>
                </div>
                @if ($hasActivity || $activitySummary['payments'] > 0)
                    <details class="dashboard-card dashboard-details">
                        <summary class="dashboard-card-header">
                            {{ __('admin_dashboard.chart_values') }}
                            <i class="bi bi-chevron-down" aria-hidden="true"></i>
                        </summary>
                        <div class="table-responsive">
                            <table class="table dashboard-chart-values mb-0">
                                <caption class="visually-hidden">{{ __('admin_dashboard.chart_values') }}</caption>
                                <thead>
                                    <tr>
                                        <th scope="col">{{ __('admin_dashboard.period') }}</th>
                                        <th scope="col">{{ __('admin_dashboard.gross_receipts') }} (FCFA)</th>
                                        <th scope="col">{{ __('admin_dashboard.chart_requests') }}</th>
                                        <th scope="col">{{ __('Clients') }}</th>
                                        <th scope="col">{{ __('Véhicules') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($charts['labels'] as $index => $label)
                                        <tr>
                                            <th scope="row">{{ $label }}</th>
                                            <td>{{ $formatAmount($charts['gross_payments'][$index]) }}</td>
                                            <td>{{ $formatCount($charts['new_requests'][$index]) }}</td>
                                            <td>{{ $formatCount($charts['new_clients'][$index]) }}</td>
                                            <td>{{ $formatCount($charts['new_vehicles'][$index]) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </details>
                @endif
            </section>

            @can('viewAnyClient', \App\Models\User::class)
                <details class="dashboard-card dashboard-details">
                    <summary class="dashboard-card-header">
                        {{ __('admin_dashboard.period_clients') }}
                        <i class="bi bi-chevron-down" aria-hidden="true"></i>
                    </summary>
                    <ul class="dashboard-list">
                        @forelse ($latestUsers as $client)
                            @php
                                $registeredAt = $client->created_at->copy()->setTimezone($today->timezone);
                            @endphp
                            <li class="dashboard-client-row">
                                <div class="dashboard-list-main">
                                    @can('viewClient', $client)
                                        <a class="dashboard-list-title dashboard-document-link" href="{{ route('admin.clients.show', $client) }}">{{ $client->name }}</a>
                                    @else
                                        <span class="dashboard-list-title">{{ $client->name }}</span>
                                    @endcan
                                    <span class="dashboard-meta">{{ $client->email }}{{ $client->phone ? ' · '.$client->phone : '' }}</span>
                                </div>
                                <time class="dashboard-meta text-nowrap" datetime="{{ $registeredAt->toDateString() }}">{{ $registeredAt->format('d/m/Y') }}</time>
                            </li>
                        @empty
                            <li class="dashboard-empty">{{ __('admin_dashboard.no_clients') }}</li>
                        @endforelse
                    </ul>
                </details>
            @endcan
        </section>

        <section class="dashboard-activity" aria-labelledby="dashboard-operations-title">
            <header class="dashboard-section-header">
                <div>
                    <h2 id="dashboard-operations-title">{{ __('admin_dashboard.operations') }}</h2>
                    <p class="dashboard-meta mb-0 mt-1">{{ __('admin_dashboard.operations_today') }}</p>
                </div>
            </header>
            <dl class="dashboard-metrics mb-0" aria-label="{{ __('admin_dashboard.priority_metrics') }}">
                @foreach ($metrics as $metric)
                    <div class="dashboard-card dashboard-metric">
                        <span class="dashboard-metric-icon dashboard-tone-{{ $metric['tone'] }}" aria-hidden="true">
                            <i class="bi bi-{{ $metric['icon'] }}"></i>
                        </span>
                        <dt>{{ __('admin_dashboard.'.$metric['key']) }}</dt>
                        <dd class="dashboard-metric-value mb-0">{{ $formatCount($metric['value']) }}</dd>
                        @isset($metric['note'])
                            <dd class="dashboard-meta mb-0">{{ $metric['note'] }}</dd>
                        @endisset
                    </div>
                @endforeach
            </dl>

            @include('admin.partials.dashboard-queues')

            <div @class(['dashboard-columns' => $quickActions !== []])>
                <section class="dashboard-card" aria-labelledby="dashboard-documents-title">
                    <header class="dashboard-card-header">
                        <h3 id="dashboard-documents-title">{{ __('admin_dashboard.document_status') }}</h3>
                        <a class="dashboard-button" href="{{ route('admin.documents.index') }}">{{ __('admin_dashboard.view_documents') }}</a>
                    </header>
                    @if ($documentTotal > 0)
                        <div class="dashboard-document-chart">
                            <div class="dashboard-donut">
                                <canvas id="chartDocStatus" aria-hidden="true"></canvas>
                                <div class="dashboard-donut-total">
                                    <strong>{{ $formatCount($documentTotal) }}</strong>
                                    <span>{{ __('admin_dashboard.document_total') }}</span>
                                </div>
                            </div>
                            <dl class="dashboard-document-breakdown">
                                @foreach ($documentSegments as $segment)
                                    <div>
                                        <dt>
                                            <span class="dashboard-legend-dot" style="--dot-color: {{ $segment['color'] }}" aria-hidden="true"></span>
                                            {{ __('admin_dashboard.document_'.$segment['key']) }}
                                        </dt>
                                        <dd>{{ $formatCount($segment['count']) }}</dd>
                                    </div>
                                @endforeach
                            </dl>
                        </div>
                    @else
                        <div class="dashboard-empty">
                            <i class="bi bi-file-earmark-text" aria-hidden="true"></i>
                            <p>{{ __('admin_dashboard.no_documents') }}</p>
                        </div>
                    @endif
                </section>

                @if ($quickActions !== [])
                    <nav class="dashboard-card dashboard-actions" aria-labelledby="dashboard-actions-title">
                        <header class="dashboard-card-header">
                            <h3 id="dashboard-actions-title">{{ __('Actions rapides') }}</h3>
                        </header>
                        <ul class="dashboard-list">
                            @foreach ($quickActions as $action)
                                <li>
                                    <a class="dashboard-action-link" href="{{ route($action['route']) }}">
                                        <span class="dashboard-action-icon" aria-hidden="true"><i class="bi bi-{{ $action['icon'] }}"></i></span>
                                        <span>{{ $action['label'] }}</span>
                                        <i class="bi bi-chevron-right" aria-hidden="true"></i>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </nav>
                @endif
            </div>
        </section>
    </div>
@endsection

@push('scripts')
    <script>
        (() => {
            const form = document.querySelector('[data-dashboard-period]');
            const period = form.elements.period;
            const updateFields = () => {
                form.querySelectorAll('[data-period-field]').forEach(field => {
                    const enabled = field.dataset.periodField === period.value;
                    const input = field.querySelector('input');
                    field.hidden = !enabled;
                    input.disabled = !enabled;
                    input.required = enabled;
                });
            };

            period.addEventListener('change', updateFields);
            updateFields();
        })();
    </script>
    @include('admin.partials.dashboard-charts')
@endpush
