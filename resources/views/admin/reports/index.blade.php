@extends('layouts.admin')

@section('header', __('Rapports'))

@section('breadcrumb')
    <x-breadcrumb :items="[['label' => __('Rapports')]]" />
@endsection

@section('content')
    @php
        $humanizeKey = static fn (?string $value): ?string => $value
            ? \Illuminate\Support\Str::of($value)->replace('_', ' ')->title()->toString()
            : null;

        $paymentBadge = [
            'approved' => ['text-bg-success', __('Approuvé')],
            'failed'   => ['text-bg-danger', __('Échoué')],
            'pending'  => ['text-bg-warning text-dark', __('En attente')],
            'queued'   => ['text-bg-primary', __('En file')],
            'refunded' => ['text-bg-secondary', __('Remboursé')],
        ];

        $ticketBadge = [
            'open'        => ['text-bg-success', __('Ouvert')],
            'closed'      => ['text-bg-secondary', __('Fermé')],
            'in_progress' => ['text-bg-primary', __('En cours')],
        ];

        $formattedPeriodLabel = __(':days derniers jours', ['days' => (int) rtrim($report['period'], 'd')]);
    @endphp

    {{-- Toolbar --}}
    <div class="card border-0 shadow-sm autosur-toolbar-card mb-4">
        <div class="card-body">
            <div class="row g-3 align-items-center">
                <div class="col-lg-7">
                    <p class="text-uppercase small fw-bold text-primary mb-1">{{ __('Rapports d\'activité') }}</p>
                    <h4 class="fw-bold text-dark mb-1">{{ __('Vue d\'ensemble des performances') }}</h4>
                    <p class="text-muted small mb-0">
                        {{ __('Données générées le :date', ['date' => now()->timezone('Africa/Porto-Novo')->format('d/m/Y H:i')]) }}
                    </p>
                </div>
                <div class="col-lg-5">
                    <form method="GET" action="{{ route('admin.reports.index') }}" class="row g-2 justify-content-lg-end">
                        <div class="col-sm-7">
                            <select id="period" name="period" class="form-select fw-semibold text-secondary">
                                @foreach($periodOptions as $opt)
                                    <option value="{{ $opt }}" @selected($report['period'] === $opt)>
                                        {{ __(':days derniers jours', ['days' => (int) rtrim($opt, 'd')]) }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-sm-auto">
                            <button type="submit" class="btn btn-primary fw-bold w-100">
                                <i class="bi bi-funnel me-1"></i>{{ __('Filtrer') }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    {{-- Primary KPIs (Global numbers) --}}
    <div class="row g-4 mb-4">
        <div class="col-sm-6 col-xl-3">
            <div class="p-3 bg-primary bg-opacity-10 rounded-4 h-100 d-flex align-items-center">
                <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-3 shadow-sm" style="width: 48px; height: 48px;">
                    <i class="bi bi-people-fill fs-5"></i>
                </div>
                <div>
                    <h3 class="fw-bold text-dark mb-0 lh-1">{{ $report['kpis']['clients'] }}</h3>
                    <div class="text-muted small text-uppercase fw-semibold mt-1">{{ __('Clients Actifs') }}</div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="p-3 bg-info bg-opacity-10 rounded-4 h-100 d-flex align-items-center">
                <div class="bg-info text-white rounded-circle d-flex align-items-center justify-content-center me-3 shadow-sm" style="width: 48px; height: 48px;">
                    <i class="bi bi-car-front-fill fs-5"></i>
                </div>
                <div>
                    <h3 class="fw-bold text-dark mb-0 lh-1">{{ $report['kpis']['vehicles'] }}</h3>
                    <div class="text-muted small text-uppercase fw-semibold mt-1">{{ __('Véhicules Gérés') }}</div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="p-3 bg-success bg-opacity-10 rounded-4 h-100 d-flex align-items-center">
                <div class="bg-success text-white rounded-circle d-flex align-items-center justify-content-center me-3 shadow-sm" style="width: 48px; height: 48px;">
                    <i class="bi bi-file-earmark-text-fill fs-5"></i>
                </div>
                <div>
                    <h3 class="fw-bold text-dark mb-0 lh-1">{{ $report['kpis']['documents'] }}</h3>
                    <div class="text-muted small text-uppercase fw-semibold mt-1">{{ __('Documents Suivis') }}</div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="p-3 bg-warning bg-opacity-10 rounded-4 h-100 d-flex align-items-center">
                <div class="bg-warning text-dark rounded-circle d-flex align-items-center justify-content-center me-3 shadow-sm" style="width: 48px; height: 48px;">
                    <i class="bi bi-credit-card-2-front-fill fs-5"></i>
                </div>
                <div>
                    <h3 class="fw-bold text-dark mb-0 lh-1">{{ number_format($report['kpis']['approved_payments_amount'], 0, ',', ' ') }}</h3>
                    <div class="text-muted small text-uppercase fw-semibold mt-1">{{ __('Revenus (CFA)') }}</div>
                </div>
            </div>
        </div>
    </div>

    {{-- Secondary KPIs (Alerts & Activity) --}}
    <div class="row g-4 mb-4">
        <div class="col-xl-8">
            <div class="card content-card border-0 shadow-sm h-100">
                <div class="card-header bg-white border-bottom-0 pt-4 pb-2 px-4">
                    <h5 class="card-title fw-bold mb-0"><i class="bi bi-graph-up text-primary me-2"></i>{{ __('Activité de la période') }} ({{ $formattedPeriodLabel }})</h5>
                </div>
                <div class="card-body p-4 pt-2">
                    <div class="row g-3">
                        <div class="col-sm-6 col-md-3">
                            <div class="p-3 bg-light rounded-3 text-center h-100">
                                <div class="fs-3 fw-bold text-primary">{{ $report['activity']['new_clients'] }}</div>
                                <div class="small fw-semibold text-muted text-uppercase mt-1">{{ __('Nouveaux clients') }}</div>
                            </div>
                        </div>
                        <div class="col-sm-6 col-md-3">
                            <div class="p-3 bg-light rounded-3 text-center h-100">
                                <div class="fs-3 fw-bold text-success">{{ $report['activity']['new_documents'] }}</div>
                                <div class="small fw-semibold text-muted text-uppercase mt-1">{{ __('Nouveaux documents') }}</div>
                            </div>
                        </div>
                        <div class="col-sm-6 col-md-3">
                            <div class="p-3 bg-light rounded-3 text-center h-100">
                                <div class="fs-3 fw-bold text-warning">{{ $report['activity']['payments_started'] }}</div>
                                <div class="small fw-semibold text-muted text-uppercase mt-1">{{ __('Paiements initiés') }}</div>
                            </div>
                        </div>
                        <div class="col-sm-6 col-md-3">
                            <div class="p-3 bg-light rounded-3 text-center h-100">
                                <div class="fs-3 fw-bold text-danger">{{ $report['activity']['notifications_sent'] }}</div>
                                <div class="small fw-semibold text-muted text-uppercase mt-1">{{ __('Notifs envoyées') }}</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-4">
            <div class="card content-card border-0 shadow-sm h-100">
                <div class="card-header bg-white border-bottom-0 pt-4 pb-2 px-4">
                    <h5 class="card-title fw-bold mb-0"><i class="bi bi-exclamation-circle text-danger me-2"></i>{{ __('Points d\'attention') }}</h5>
                </div>
                <div class="card-body p-0">
                    <ul class="list-group list-group-flush">
                        <li class="list-group-item d-flex align-items-center justify-content-between px-4 py-3">
                            <div class="d-flex align-items-center gap-3">
                                <div class="bg-danger bg-opacity-10 text-danger rounded-circle d-flex align-items-center justify-content-center" style="width:2.5rem;height:2.5rem;"><i class="bi bi-bell-fill"></i></div>
                                <span class="fw-medium text-dark">{{ __('Rappels en attente') }}</span>
                            </div>
                            <span class="badge text-bg-danger rounded-pill px-3 py-2">{{ $report['kpis']['pending_reminders'] }}</span>
                        </li>
                        <li class="list-group-item d-flex align-items-center justify-content-between px-4 py-3">
                            <div class="d-flex align-items-center gap-3">
                                <div class="bg-warning bg-opacity-10 text-warning-emphasis rounded-circle d-flex align-items-center justify-content-center" style="width:2.5rem;height:2.5rem;"><i class="bi bi-envelope-x-fill"></i></div>
                                <span class="fw-medium text-dark">{{ __('Notifications échouées') }}</span>
                            </div>
                            <span class="badge text-bg-warning text-dark rounded-pill px-3 py-2">{{ $report['kpis']['failed_notifications'] }}</span>
                        </li>
                        <li class="list-group-item d-flex align-items-center justify-content-between px-4 py-3">
                            <div class="d-flex align-items-center gap-3">
                                <div class="bg-info bg-opacity-10 text-info-emphasis rounded-circle d-flex align-items-center justify-content-center" style="width:2.5rem;height:2.5rem;"><i class="bi bi-life-preserver"></i></div>
                                <span class="fw-medium text-dark">{{ __('Tickets ouverts') }}</span>
                            </div>
                            <span class="badge text-bg-info rounded-pill px-3 py-2">{{ $report['kpis']['open_tickets'] }}</span>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    {{-- Distributions --}}
    <div class="row g-4 mb-4">
        <div class="col-xl-6">
            <div class="card content-card border-0 shadow-sm h-100">
                <div class="card-header bg-white border-bottom-0 pt-4 pb-2 px-4">
                    <h5 class="card-title fw-bold mb-0"><i class="bi bi-pie-chart text-secondary me-2"></i>{{ __('Distribution des paiements') }}</h5>
                </div>
                <div class="card-body p-0">
                    @if(count($report['payment_statuses']) > 0)
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <tbody>
                                    @foreach($report['payment_statuses'] as $status => $count)
                                        @php [$badgeClass, $label] = $paymentBadge[$status] ?? ['text-bg-secondary', __($humanizeKey($status) ?? 'Inconnu')]; @endphp
                                        <tr>
                                            <td class="px-4 fw-medium text-dark">{{ $label }}</td>
                                            <td class="px-4 text-end"><span class="badge {{ $badgeClass }}">{{ $count }}</span></td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="p-4 text-center">
                            <x-ui.empty-state
                                class="py-2"
                                :title="__('Aucun paiement')"
                                :description="__('Les statuts de paiements apparaîtront ici.')"
                                icon="bi-cash-coin"
                            />
                        </div>
                    @endif
                </div>
            </div>
        </div>
        <div class="col-xl-6">
            <div class="card content-card border-0 shadow-sm h-100">
                <div class="card-header bg-white border-bottom-0 pt-4 pb-2 px-4">
                    <h5 class="card-title fw-bold mb-0"><i class="bi bi-bar-chart text-secondary me-2"></i>{{ __('Distribution des tickets') }}</h5>
                </div>
                <div class="card-body p-0">
                    @if(count($report['ticket_statuses']) > 0)
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <tbody>
                                    @foreach($report['ticket_statuses'] as $status => $count)
                                        @php [$badgeClass, $label] = $ticketBadge[$status] ?? ['text-bg-secondary', __($humanizeKey($status) ?? 'Inconnu')]; @endphp
                                        <tr>
                                            <td class="px-4 fw-medium text-dark">{{ $label }}</td>
                                            <td class="px-4 text-end"><span class="badge {{ $badgeClass }}">{{ $count }}</span></td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="p-4 text-center">
                            <x-ui.empty-state
                                class="py-2"
                                :title="__('Aucun ticket')"
                                :description="__('Les statuts support apparaîtront ici.')"
                                icon="bi-headset"
                            />
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Tables --}}
    <div class="row g-4">
        <div class="col-xl-7">
            <div class="card content-card table-card border-0 shadow-sm h-100">
                <div class="card-header autosur-section-head bg-white border-bottom-0 pt-4 pb-2 px-4 d-flex align-items-center justify-content-between">
                    <h5 class="card-title fw-bold mb-0"><i class="bi bi-calendar-event text-warning me-2"></i>{{ __('Prochaines échéances') }}</h5>
                    <span class="badge text-bg-warning text-dark">{{ count($report['upcoming_deadlines']) }}</span>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="px-4 text-uppercase small text-muted">{{ __('Client / Véhicule') }}</th>
                                <th class="text-uppercase small text-muted">{{ __('Document') }}</th>
                                <th class="px-4 text-uppercase small text-muted text-end">{{ __('Échéance') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($report['upcoming_deadlines'] as $echeance)
                                @php
                                    $days = \Carbon\Carbon::parse($echeance->date_echeance)->diffInDays(now(), false);
                                    $isUrgent = $days >= -7 && $days <= 0;
                                @endphp
                                <tr>
                                    <td class="px-4">
                                        <div class="fw-semibold text-dark text-truncate" style="max-width: 150px;" title="{{ $echeance->client?->name ?? '—' }}">{{ $echeance->client?->name ?? '—' }}</div>
                                        <div class="fw-bold font-monospace small mt-1">{{ $echeance->vehicle?->immatriculation ?? '—' }}</div>
                                    </td>
                                    <td>
                                        <div class="fw-semibold text-dark">{{ $echeance->document?->title ?? '—' }}</div>
                                        <div class="text-muted small text-capitalize">{{ $echeance->type_document ?? '—' }}</div>
                                    </td>
                                    <td class="px-4 text-end">
                                        <span class="badge {{ $isUrgent ? 'text-bg-danger' : 'text-bg-light text-dark border' }}">
                                            {{ \Carbon\Carbon::parse($echeance->date_echeance)->timezone('Africa/Porto-Novo')->format('d/m/Y') }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="py-5 text-center">
                                        <x-ui.empty-state
                                            class="py-2"
                                            :title="__('Aucune échéance à venir')"
                                            :description="__('Les prochains documents à surveiller apparaîtront ici.')"
                                            icon="bi-calendar-check"
                                        />
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-xl-5">
            <div class="card content-card border-0 shadow-sm h-100">
                <div class="card-header autosur-section-head bg-white border-bottom-0 pt-4 pb-2 px-4 d-flex align-items-center justify-content-between">
                    <h5 class="card-title fw-bold mb-0"><i class="bi bi-x-octagon text-danger me-2"></i>{{ __('Notifications échouées') }}</h5>
                    <a href="{{ route('admin.notifications.index') }}" class="btn btn-outline-danger btn-sm fw-bold">
                        {{ __('Gérer') }}
                    </a>
                </div>
                <div class="card-body p-0">
                    @if(count($report['recent_failed_notifications']) > 0)
                        <ul class="list-group list-group-flush">
                            @foreach($report['recent_failed_notifications'] as $log)
                                <li class="list-group-item px-4 py-3">
                                    <div class="d-flex justify-content-between align-items-start mb-1">
                                        <div class="fw-semibold text-dark text-truncate" style="max-width: 150px;">{{ $log->user?->name ?? '—' }}</div>
                                        <div class="text-danger-emphasis small fw-medium">
                                            {{ $log->created_at?->timezone('Africa/Porto-Novo')->format('d/m/Y H:i') }}
                                        </div>
                                    </div>
                                    <div class="text-muted small text-truncate" style="max-width: 250px;" title="{{ $log->subject }}">{{ $log->subject }}</div>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <div class="card-body p-5 text-center">
                            <x-ui.empty-state
                                class="py-2"
                                :title="__('Aucune erreur récente')"
                                :description="__('Les derniers échecs d\'envoi seront listés ici.')"
                                icon="bi-check-circle"
                            />
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
