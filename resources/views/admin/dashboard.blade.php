@extends('layouts.admin')

@section('header', __('Tableau de bord'))

@section('breadcrumb')
    <x-breadcrumb :items="[['label' => __('Tableau de bord')]]" />
@endsection

@section('content')

    {{-- KPI métrique : échéances --}}
    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card metric-card text-bg-warning h-100">
                <div class="card-body">
                    <div class="d-flex align-items-start justify-content-between gap-3">
                        <div>
                            <div class="metric-label text-dark-emphasis">{{ __('Dans 30 jours') }}</div>
                            <div class="metric-value mt-2 text-dark">{{ $countJ30 }}</div>
                            <div class="small text-dark-emphasis mt-2">{{ __('Échéances à anticiper') }}</div>
                        </div>
                        <i class="bi bi-clock-history fs-2 opacity-75"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card metric-card text-bg-danger h-100">
                <div class="card-body">
                    <div class="d-flex align-items-start justify-content-between gap-3">
                        <div>
                            <div class="metric-label">{{ __('Dans 7 jours') }}</div>
                            <div class="metric-value mt-2">{{ $countJ7 }}</div>
                            <div class="small text-white-50 mt-2">{{ __('Dossiers urgents') }}</div>
                        </div>
                        <i class="bi bi-exclamation-triangle fs-2 opacity-75"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card metric-card text-bg-primary h-100">
                <div class="card-body">
                    <div class="d-flex align-items-start justify-content-between gap-3">
                        <div>
                            <div class="metric-label">{{ __("Aujourd'hui") }}</div>
                            <div class="metric-value mt-2">{{ $countToday }}</div>
                            <div class="small text-white-50 mt-2">{{ __('Expirent ce jour') }}</div>
                        </div>
                        <i class="bi bi-calendar-check fs-2 opacity-75"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card metric-card text-bg-dark h-100">
                <div class="card-body">
                    <div class="d-flex align-items-start justify-content-between gap-3">
                        <div>
                            <div class="metric-label">{{ __('Expirés') }}</div>
                            <div class="metric-value mt-2">{{ $countExpired }}</div>
                            <div class="small text-white-50 mt-2">{{ __('Documents à traiter') }}</div>
                        </div>
                        <i class="bi bi-x-octagon fs-2 opacity-75"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Info-boxes --}}
    <div class="row g-3 mb-4">
        <div class="col-12 col-md-6 col-xl-3">
            <div class="info-box shadow-sm rounded-4">
                <span class="info-box-icon text-bg-primary rounded-4"><i class="bi bi-truck"></i></span>
                <div class="info-box-content">
                    <span class="info-box-text">{{ __('Véhicules gérés') }}</span>
                    <span class="info-box-number">{{ $totalVehicles }}</span>
                </div>
            </div>
        </div>
        <div class="col-12 col-md-6 col-xl-3">
            <div class="info-box shadow-sm rounded-4">
                <span class="info-box-icon text-bg-warning rounded-4"><i class="bi bi-people"></i></span>
                <div class="info-box-content">
                    <span class="info-box-text">{{ __('Clients actifs') }}</span>
                    <span class="info-box-number">{{ $totalClients }}</span>
                </div>
            </div>
        </div>
        <div class="col-12 col-md-6 col-xl-3">
            <div class="info-box shadow-sm rounded-4">
                <span class="info-box-icon text-bg-success rounded-4"><i class="bi bi-file-earmark-text"></i></span>
                <div class="info-box-content">
                    <span class="info-box-text">{{ __('Documents stockés') }}</span>
                    <span class="info-box-number">{{ $totalDocuments }}</span>
                </div>
            </div>
        </div>
        <div class="col-12 col-md-6 col-xl-3">
            <div class="info-box shadow-sm rounded-4">
                <span class="info-box-icon text-bg-secondary rounded-4"><i class="bi bi-credit-card"></i></span>
                <div class="info-box-content">
                    <span class="info-box-text">{{ __('Paiements complétés') }}</span>
                    <span class="info-box-number">{{ $totalPayments }}</span>
                </div>
            </div>
        </div>
    </div>

    {{-- Charts row --}}
    <div class="row g-4 mb-4">

        {{-- Bar chart : activité mensuelle --}}
        <div class="col-12 col-xl-8">
            <div class="card content-card h-100">
                <div class="card-header d-flex align-items-center justify-content-between">
                    <div>
                        <h5 class="fw-bold mb-1">{{ __('Activité mensuelle') }}</h5>
                        <p class="small text-muted mb-0">{{ __('Véhicules et clients inscrits — 6 derniers mois') }}</p>
                    </div>
                </div>
                <div class="card-body">
                    <canvas id="chartActivity" height="110"></canvas>
                </div>
            </div>
        </div>

        {{-- Doughnut : statuts documents --}}
        <div class="col-12 col-xl-4">
            <div class="card content-card h-100">
                <div class="card-header">
                    <h5 class="fw-bold mb-1">{{ __('Statuts des documents') }}</h5>
                    <p class="small text-muted mb-0">{{ __('Répartition globale') }}</p>
                </div>
                <div class="card-body d-flex flex-column align-items-center justify-content-center">
                    <div style="position:relative;width:200px;height:200px;">
                        <canvas id="chartDocStatus"></canvas>
                    </div>
                    <div class="d-flex gap-3 mt-3 flex-wrap justify-content-center">
                        <span class="d-flex align-items-center gap-1 small">
                            <span class="d-inline-block rounded-circle" style="width:10px;height:10px;background:#22c55e;"></span>
                            {{ __('Valides') }} ({{ $charts['doc_valid'] }})
                        </span>
                        <span class="d-flex align-items-center gap-1 small">
                            <span class="d-inline-block rounded-circle" style="width:10px;height:10px;background:#f59e0b;"></span>
                            {{ __('Bientôt') }} ({{ $charts['doc_expiring'] }})
                        </span>
                        <span class="d-flex align-items-center gap-1 small">
                            <span class="d-inline-block rounded-circle" style="width:10px;height:10px;background:#ef4444;"></span>
                            {{ __('Expirés') }} ({{ $charts['doc_expired'] }})
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Charts row 2 : paiements + table + sidebar --}}
    <div class="row g-4">

        {{-- Colonne principale : échéances + nouveaux clients --}}
        <div class="col-12 col-xl-8">
            <div class="d-flex flex-column gap-4">
                <div class="card content-card table-card">
                    <div class="card-header autosur-section-head d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2">
                        <div>
                            <h5 class="fw-bold mb-1">{{ __('Échéances prioritaires') }}</h5>
                            <p class="text-muted small mb-0">{{ __('Dossiers qui demandent une action.') }}</p>
                        </div>
                        <a href="{{ route('admin.documents.index') }}" class="btn btn-outline-primary btn-sm">{{ __('Voir tous') }}</a>
                    </div>
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>{{ __('Client') }}</th>
                                    <th>{{ __('Document') }}</th>
                                    <th>{{ __('Échéance') }}</th>
                                    <th>{{ __('Statut') }}</th>
                                    <th class="text-end">{{ __('Action') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($echeancesList as $echeance)
                                    @php
                                        $date = \Carbon\Carbon::parse($echeance->date_echeance);
                                        $isPast = $date->isPast();
                                        $isUrgent = !$isPast && $date->diffInDays(now()) <= 7;
                                        $statusClass = $isPast || $echeance->statut === 'expiré'
                                            ? 'text-bg-danger'
                                            : ($isUrgent ? 'text-bg-warning' : ($echeance->statut === 'annulé' ? 'text-bg-secondary' : 'text-bg-success'));
                                        $statusLabel = $isPast || $echeance->statut === 'expiré'
                                            ? __('Expiré')
                                            : ($isUrgent ? __('Urgent') : ($echeance->statut === 'annulé' ? __('Annulé') : __('Actif')));
                                    @endphp
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center gap-3">
                                                <span class="admin-avatar avatar-admin">
                                                    {{ strtoupper(substr($echeance->client->name ?? '??', 0, 2)) }}
                                                </span>
                                                <div class="min-w-0">
                                                    <div class="fw-semibold text-truncate">{{ $echeance->client->name ?? '—' }}</div>
                                                    <div class="small text-muted font-monospace">{{ $echeance->vehicle->immatriculation ?? '—' }}</div>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="fw-medium">{{ $echeance->document->title ?? __('Document') }}</div>
                                            <div class="small text-muted text-capitalize">{{ str_replace('_', ' ', $echeance->document->type ?? '—') }}</div>
                                        </td>
                                        <td>
                                            <div class="fw-semibold">{{ $date->format('d/m/Y') }}</div>
                                            <div class="small text-muted">{{ $date->diffForHumans() }}</div>
                                        </td>
                                        <td><span class="badge {{ $statusClass }}">{{ $statusLabel }}</span></td>
                                        <td class="text-end">
                                            @can('update', $echeance->document)
                                                <form method="POST" action="{{ route('admin.documents.regenerate-echeances', $echeance->document_id) }}" class="d-inline">
                                                    @csrf
                                                    <button type="submit" class="btn btn-outline-primary btn-sm"
                                                            onclick="return confirm('{{ __('Recalculer les échéances pour ce document ?') }}')">
                                                        {{ __('Recalculer') }}
                                                    </button>
                                                </form>
                                            @endcan
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center py-5 text-muted">
                                            <i class="bi bi-clock-history fs-2 d-block mb-2"></i>
                                            {{ __('Aucune échéance active.') }}
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if($echeancesList->hasPages())
                        <div class="card-footer bg-white">{{ $echeancesList->links() }}</div>
                    @endif
                </div>

                <div class="card content-card table-card">
                    <div class="card-header autosur-section-head d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2">
                        <div>
                            <h5 class="fw-bold mb-1">{{ __('Nouveaux clients') }}</h5>
                            <p class="text-muted small mb-0">{{ __('Dernières inscriptions à suivre.') }}</p>
                        </div>
                        <a href="{{ route('admin.clients.index') }}" class="btn btn-outline-primary btn-sm">{{ __('Gérer') }}</a>
                    </div>
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>{{ __('Client') }}</th>
                                    <th>{{ __('Contact') }}</th>
                                    <th>{{ __('Inscription') }}</th>
                                    <th>{{ __('Statut') }}</th>
                                    <th class="text-end">{{ __('Action') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($latestUsers as $client)
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center gap-3">
                                                <span class="admin-avatar avatar-prestataire">{{ strtoupper(substr($client->name, 0, 2)) }}</span>
                                                <div class="min-w-0">
                                                    <div class="fw-semibold text-truncate" style="max-width: 180px;">{{ $client->name }}</div>
                                                    <div class="small text-muted font-monospace">{{ $client->phone ?? '—' }}</div>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="fw-medium text-truncate" style="max-width: 220px;">{{ $client->email }}</div>
                                        </td>
                                        <td>
                                            <div class="fw-semibold">{{ $client->created_at->format('d/m/Y') }}</div>
                                            <div class="small text-muted">{{ $client->created_at->diffForHumans() }}</div>
                                        </td>
                                        <td>
                                            <span class="badge {{ $client->status === 'active' ? 'text-bg-success' : 'text-bg-secondary' }}">
                                                {{ $client->status === 'active' ? __('Actif') : __('Inactif') }}
                                            </span>
                                        </td>
                                        <td class="text-end">
                                            @can('view', $client)
                                                <a href="{{ route('admin.clients.show', $client) }}" class="btn btn-outline-primary btn-sm">
                                                    {{ __('Ouvrir') }}
                                                </a>
                                            @endcan
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center py-5 text-muted">
                                            <i class="bi bi-people fs-2 d-block mb-2"></i>
                                            {{ __('Aucun client récent.') }}
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        {{-- Colonne droite : paiements chart + actions + clients --}}
        <div class="col-12 col-xl-4">
            <div class="d-flex flex-column gap-4">

                {{-- Line chart paiements --}}
                <div class="card content-card">
                    <div class="card-header">
                        <h5 class="fw-bold mb-1">{{ __('Paiements complétés') }}</h5>
                        <p class="small text-muted mb-0">{{ __('Montant XOF — 6 derniers mois') }}</p>
                    </div>
                    <div class="card-body">
                        <canvas id="chartPayments" height="130"></canvas>
                    </div>
                </div>

                <div class="card content-card border-0 shadow-sm overflow-hidden">
                    <div class="card-header autosur-section-head bg-white border-bottom-0">
                        <div>
                            <h5 class="card-title fw-bold">{{ __('Prestations à suivre') }}</h5>
                            <p class="small mb-0">{{ __('Le point rapide sur les dossiers qui demandent encore un devis, un paiement ou une clôture.') }}</p>
                        </div>
                        <a href="{{ route('admin.requests.index') }}" class="btn btn-outline-primary btn-sm">{{ __('Ouvrir') }}</a>
                    </div>
                    <div class="card-body">
                        <div class="autosur-request-mini-grid mb-4">
                            <div class="autosur-request-mini-item">
                                <span class="autosur-request-mini-label">{{ __('Ouverts') }}</span>
                                <strong class="autosur-request-mini-value">{{ $requestSummary['open'] }}</strong>
                            </div>
                            <div class="autosur-request-mini-item">
                                <span class="autosur-request-mini-label">{{ __('À chiffrer') }}</span>
                                <strong class="autosur-request-mini-value">{{ $requestSummary['pending'] }}</strong>
                            </div>
                            <div class="autosur-request-mini-item">
                                <span class="autosur-request-mini-label">{{ __('Paiement attendu') }}</span>
                                <strong class="autosur-request-mini-value">{{ $requestSummary['quoted'] }}</strong>
                            </div>
                            <div class="autosur-request-mini-item">
                                <span class="autosur-request-mini-label">{{ __('Sans partenaire') }}</span>
                                <strong class="autosur-request-mini-value">{{ $requestSummary['unassigned'] }}</strong>
                            </div>
                        </div>

                        @if($latestServiceRequests->isEmpty())
                            <div class="autosur-client-path-empty py-3">
                                <div class="autosur-client-path-empty__icon">
                                    <i class="bi bi-kanban"></i>
                                </div>
                                <h3 class="h6 fw-bold text-dark mb-2">{{ __('Aucune prestation ouverte') }}</h3>
                                <p class="autosur-client-path-empty__copy mb-0">{{ __('Les nouveaux dossiers à piloter apparaîtront ici dès qu’une demande client devra être chiffrée ou suivie.') }}</p>
                            </div>
                        @else
                            <div class="autosur-request-mini-list">
                                @foreach($latestServiceRequests as $serviceRequest)
                                    <div class="autosur-request-mini-row">
                                        <div class="min-w-0">
                                            <div class="fw-semibold text-dark text-truncate">{{ $serviceRequest->referenceNumber() }} · {{ $serviceRequest->client->name ?? __('Client inconnu') }}</div>
                                            <div class="small text-muted text-truncate">
                                                @if($serviceRequest->vehicle)
                                                    {{ $serviceRequest->vehicle->immatriculation }} ·
                                                @endif
                                                {{ __('Partenaire') }} :
                                                {{ $serviceRequest->partner?->name ?? __('Non assigné') }}
                                            </div>
                                        </div>
                                        <div class="d-flex align-items-center gap-2 flex-shrink-0">
                                            <x-request.status-badge :status="$serviceRequest->status" />
                                            <a href="{{ route('admin.requests.show', $serviceRequest) }}" class="btn btn-sm btn-light border text-primary fw-semibold rounded-pill px-3">
                                                {{ __('Voir') }}
                                            </a>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>

                {{-- Actions rapides --}}
                @can('viewAnyClient', \App\Models\User::class)
                    <div class="card content-card">
                        <div class="card-header">
                            <h5 class="fw-bold mb-0">{{ __('Actions rapides') }}</h5>
                        </div>
                        <div class="card-body">
                            <div class="row g-3">
                                @can('createClient', \App\Models\User::class)
                                    <div class="col-6">
                                        <a href="{{ route('admin.clients.create') }}" class="quick-action d-flex flex-column align-items-center justify-content-center text-center p-3 h-100 text-decoration-none">
                                            <i class="bi bi-person-plus fs-4 mb-2"></i>
                                            <span class="small fw-semibold">{{ __('Nouveau client') }}</span>
                                        </a>
                                    </div>
                                @endcan
                                @can('create', \App\Models\Vehicle::class)
                                    <div class="col-6">
                                        <a href="{{ route('admin.vehicles.create') }}" class="quick-action d-flex flex-column align-items-center justify-content-center text-center p-3 h-100 text-decoration-none">
                                            <i class="bi bi-truck-front fs-4 mb-2"></i>
                                            <span class="small fw-semibold">{{ __('Nouveau véhicule') }}</span>
                                        </a>
                                    </div>
                                @endcan
                                @can('viewAny', \App\Models\Ticket::class)
                                    <div class="col-6">
                                        <a href="{{ route('admin.tickets.index') }}" class="quick-action d-flex flex-column align-items-center justify-content-center text-center p-3 h-100 text-decoration-none">
                                            <i class="bi bi-life-preserver fs-4 mb-2"></i>
                                            <span class="small fw-semibold">{{ __('Tickets') }}</span>
                                        </a>
                                    </div>
                                @endcan
                                @can('viewAny', \App\Models\Payment::class)
                                    <div class="col-6">
                                        <a href="{{ route('admin.payments.index') }}" class="quick-action d-flex flex-column align-items-center justify-content-center text-center p-3 h-100 text-decoration-none">
                                            <i class="bi bi-credit-card-2-front fs-4 mb-2"></i>
                                            <span class="small fw-semibold">{{ __('Paiements') }}</span>
                                        </a>
                                    </div>
                                @endcan
                            </div>
                        </div>
                    </div>
                @endcan
            </div>
        </div>
    </div>

@endsection

@push('scripts')
<script src="{{ asset('vendor/chartjs/chart.min.js') }}"></script>
<script>
(function () {
    'use strict';

    const fontFamily = "'Source Sans 3', system-ui, sans-serif";
    const gridColor  = 'rgba(0,0,0,0.05)';

    // -- Bar chart : activité mensuelle --
    new Chart(document.getElementById('chartActivity'), {
        type: 'bar',
        data: {
            labels: @json($charts['labels']),
            datasets: [
                {
                    label: '{{ __("Véhicules") }}',
                    data: @json($charts['monthly_vehicles']),
                    backgroundColor: 'rgba(37, 99, 235, 0.75)',
                    borderRadius: 6,
                    borderSkipped: false,
                },
                {
                    label: '{{ __("Clients") }}',
                    data: @json($charts['monthly_clients']),
                    backgroundColor: 'rgba(8, 145, 178, 0.65)',
                    borderRadius: 6,
                    borderSkipped: false,
                },
            ],
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            plugins: {
                legend: { position: 'top', labels: { font: { family: fontFamily, size: 12 }, boxWidth: 12, padding: 16 } },
                tooltip: { mode: 'index', intersect: false },
            },
            scales: {
                x: { grid: { display: false }, ticks: { font: { family: fontFamily } } },
                y: { beginAtZero: true, grid: { color: gridColor }, ticks: { precision: 0, font: { family: fontFamily } } },
            },
        },
    });

    // -- Doughnut : statuts documents --
    const totalDocs = {{ $charts['doc_valid'] + $charts['doc_expiring'] + $charts['doc_expired'] }};
    new Chart(document.getElementById('chartDocStatus'), {
        type: 'doughnut',
        data: {
            labels: ['{{ __("Valides") }}', '{{ __("Bientôt") }}', '{{ __("Expirés") }}'],
            datasets: [{
                data: @json([$charts['doc_valid'], $charts['doc_expiring'], $charts['doc_expired']]),
                backgroundColor: ['#22c55e', '#f59e0b', '#ef4444'],
                borderWidth: 0,
                hoverOffset: 6,
            }],
        },
        options: {
            cutout: '72%',
            plugins: {
                legend: { display: false },
                tooltip: { callbacks: { label: ctx => ` ${ctx.label} : ${ctx.raw} (${totalDocs ? Math.round(ctx.raw / totalDocs * 100) : 0}%)` } },
            },
        },
    });

    // -- Line chart : paiements --
    new Chart(document.getElementById('chartPayments'), {
        type: 'line',
        data: {
            labels: @json($charts['labels']),
            datasets: [{
                label: '{{ __("Montant XOF") }}',
                data: @json($charts['monthly_payments']),
                borderColor: '#2563eb',
                backgroundColor: 'rgba(37, 99, 235, 0.08)',
                borderWidth: 2,
                pointBackgroundColor: '#2563eb',
                pointRadius: 4,
                fill: true,
                tension: 0.4,
            }],
        },
        options: {
            responsive: true,
            plugins: {
                legend: { display: false },
                tooltip: { callbacks: { label: ctx => ` ${ctx.raw.toLocaleString('fr-FR')} XOF` } },
            },
            scales: {
                x: { grid: { display: false }, ticks: { font: { family: fontFamily, size: 11 } } },
                y: { beginAtZero: true, grid: { color: gridColor }, ticks: { font: { family: fontFamily, size: 11 }, callback: v => v.toLocaleString('fr-FR') } },
            },
        },
    });
})();
</script>
@endpush
