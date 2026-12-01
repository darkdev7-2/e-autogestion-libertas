@extends('layouts.admin')

@section('header', __('Rappels'))

@section('breadcrumb')
    <x-breadcrumb :items="[['label' => __('Rappels')]]" />
@endsection

@section('content')
    @php
        $typeLabels = [
            'expiry_warning_30d' => 'J-30',
            'expiry_warning_7d'  => 'J-7',
            'expiry_warning_1d'  => 'J-1',
            'expiry_today'       => __('Jour J'),
            'expiry_overdue_3d'  => __('Relance J+3'),
        ];

        $typeBadge = [
            'expiry_warning_30d' => 'text-bg-warning text-dark',
            'expiry_warning_7d'  => 'text-bg-warning text-dark',
            'expiry_warning_1d'  => 'text-bg-danger',
            'expiry_today'       => 'text-bg-danger',
            'expiry_overdue_3d'  => 'text-bg-secondary',
        ];

        $statusCls = [
            'pending'   => ['text-bg-warning text-dark', __('En attente')],
            'queued'    => ['text-bg-primary', __('En file')],
            'sent'      => ['text-bg-success', __('Envoyé')],
            'failed'    => ['text-bg-danger', __('Échoué')],
            'cancelled' => ['text-bg-secondary', __('Annulé')],
        ];

        $windowLabels = [
            'overdue'  => __('Rappels en retard'),
            'today'    => __('Aujourd\'hui uniquement'),
            'upcoming' => __('Prochains rappels'),
        ];
    @endphp

    <div class="row g-4 mb-4">
        <div class="col-xl-3 col-md-6">
            <div class="small-box text-bg-primary autosur-small-box">
                <div class="inner">
                    <h3>{{ $overview['total'] }}</h3>
                    <p>{{ __('Total rappels') }}</p>
                </div>
                <div class="small-box-icon">
                    <i class="bi bi-bell-fill"></i>
                </div>
                <div class="small-box-footer">
                    {{ __('Tous les rappels') }}
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="small-box text-bg-warning autosur-small-box">
                <div class="inner">
                    <h3>{{ $overview['pending'] }}</h3>
                    <p>{{ __('Rappels en attente') }}</p>
                </div>
                <div class="small-box-icon">
                    <i class="bi bi-hourglass-split"></i>
                </div>
                <div class="small-box-footer">
                    {{ __('À exécuter') }}
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="small-box text-bg-info autosur-small-box">
                <div class="inner">
                    <h3>{{ $overview['due_today'] }}</h3>
                    <p>{{ __('Échus aujourd\'hui') }}</p>
                </div>
                <div class="small-box-icon">
                    <i class="bi bi-calendar-event-fill"></i>
                </div>
                <div class="small-box-footer">
                    {{ __('Suivi prioritaire') }}
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="small-box text-bg-danger autosur-small-box">
                <div class="inner">
                    <h3>{{ $overview['failed'] }}</h3>
                    <p>{{ __('Rappels échoués') }}</p>
                </div>
                <div class="small-box-icon">
                    <i class="bi bi-exclamation-octagon-fill"></i>
                </div>
                <div class="small-box-footer">
                    {{ __('À corriger') }}
                </div>
            </div>
        </div>
    </div>

    <div class="card content-card shadow-sm mb-4">
        <div class="card-header">
            <h3 class="card-title fw-semibold">{{ __('Filtres') }}</h3>
        </div>
        <div class="card-body">
            <form method="GET" action="{{ route('admin.reminders.index') }}" class="row g-3 align-items-end">
                <div class="col-xl-4">
                    <label for="search" class="form-label small fw-semibold text-secondary">{{ __('Recherche') }}</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-search"></i></span>
                        <input
                            id="search"
                            name="search"
                            type="text"
                            value="{{ $filters['search'] ?? '' }}"
                            placeholder="{{ __('Client, véhicule, document...') }}"
                            class="form-control"
                        >
                    </div>
                </div>

                <div class="col-md-4 col-xl-2">
                    <label for="status" class="form-label small fw-semibold text-secondary">{{ __('Statut') }}</label>
                    <select id="status" name="status" class="form-select">
                        <option value="">{{ __('Tous les statuts') }}</option>
                        @foreach($statusOptions as $opt)
                            <option value="{{ $opt }}" @selected(($filters['status'] ?? null) === $opt)>
                                {{ $statusCls[$opt][1] ?? \Illuminate\Support\Str::of($opt)->replace('_', ' ')->title()->toString() }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-4 col-xl-2">
                    <label for="type" class="form-label small fw-semibold text-secondary">{{ __('Type') }}</label>
                    <select id="type" name="type" class="form-select">
                        <option value="">{{ __('Tous les types') }}</option>
                        @foreach($typeOptions as $opt)
                            <option value="{{ $opt }}" @selected(($filters['type'] ?? null) === $opt)>
                                {{ $typeLabels[$opt] ?? \Illuminate\Support\Str::of($opt)->replace('_', ' ')->title()->toString() }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-4 col-xl-2">
                    <label for="window" class="form-label small fw-semibold text-secondary">{{ __('Fenêtre') }}</label>
                    <select id="window" name="window" class="form-select">
                        <option value="">{{ __('Toutes les fenêtres') }}</option>
                        @foreach($windowOptions as $opt)
                            <option value="{{ $opt }}" @selected(($filters['window'] ?? null) === $opt)>
                                {{ $windowLabels[$opt] ?? \Illuminate\Support\Str::of($opt)->replace('_', ' ')->title()->toString() }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-xl-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary flex-fill">
                        <i class="bi bi-funnel me-1"></i>{{ __('Appliquer') }}
                    </button>
                    @if(array_filter($filters ?? []))
                        <a href="{{ route('admin.reminders.index') }}" class="btn btn-outline-secondary">
                            {{ __('Réinitialiser') }}
                        </a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <div class="card content-card table-card shadow-sm">
        <div class="card-header autosur-section-head d-flex align-items-center justify-content-between">
            <h3 class="card-title fw-semibold mb-0">{{ __('Rappels planifiés') }}</h3>
            <span class="badge text-bg-primary">{{ $reminders->total() }}</span>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>{{ __('Client') }}</th>
                        <th>{{ __('Véhicule') }}</th>
                        <th>{{ __('Document') }}</th>
                        <th>{{ __('Type') }}</th>
                        <th>{{ __('Échéance') }}</th>
                        <th>{{ __('Statut') }}</th>
                        <th class="text-end">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($reminders as $reminder)
                        @php
                            $client = $reminder->vehicle?->user;
                            $document = $reminder->document;
                            $status = $reminder->status ?? 'pending';
                            [$statusClass, $statusLabel] = $statusCls[$status] ?? ['text-bg-secondary', \Illuminate\Support\Str::of($status)->replace('_', ' ')->title()->toString()];
                        @endphp
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-3">
                                    <span class="admin-avatar avatar-admin">
                                        {{ strtoupper(substr($client?->name ?? '??', 0, 2)) }}
                                    </span>
                                    <div>
                                        <div class="fw-semibold text-dark">{{ $client?->name ?? '—' }}</div>
                                        <div class="text-muted small">{{ $client?->email ?? '' }}</div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="fw-bold font-monospace">{{ $reminder->vehicle?->immatriculation ?? '—' }}</span>
                            </td>
                            <td>
                                <div class="fw-semibold text-dark">
                                    {{ $document?->title ?? ($document?->type ? \Illuminate\Support\Str::of($document->type)->replace('_', ' ')->title()->toString() : '—') }}
                                </div>
                                @if($document?->expiry_date)
                                    <div class="text-muted small">{{ __('Expire le :date', ['date' => $document->expiry_date->timezone('Africa/Porto-Novo')->format('d/m/Y')]) }}</div>
                                @endif
                            </td>
                            <td>
                                <span class="badge {{ $typeBadge[$reminder->type] ?? 'text-bg-secondary' }}">
                                    {{ $typeLabels[$reminder->type] ?? ucfirst(str_replace('_', ' ', $reminder->type)) }}
                                </span>
                            </td>
                            <td>
                                @if($reminder->due_date)
                                    <div class="fw-semibold text-dark">{{ $reminder->due_date->timezone('Africa/Porto-Novo')->format('d/m/Y') }}</div>
                                    <div class="text-muted small">{{ $reminder->due_date->timezone('Africa/Porto-Novo')->format('H:i') }}</div>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td>
                                <span class="badge {{ $statusClass }}">{{ $statusLabel }}</span>
                            </td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-2">
                                    @if($client)
                                        <a href="{{ route('admin.clients.show', $client) }}" class="btn btn-outline-primary btn-sm">
                                            {{ __('Client') }}
                                        </a>
                                    @endif
                                    @if($document)
                                        <a href="{{ route('admin.documents.show', $document) }}" class="btn btn-outline-secondary btn-sm">
                                            {{ __('Document') }}
                                        </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-5 text-center">
                                <x-ui.empty-state
                                    class="py-2"
                                    :title="__('Aucun rappel trouvé')"
                                    :description="__('Ajustez vos filtres pour afficher d\'autres rappels.')"
                                    icon="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"
                                />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($reminders->hasPages())
            <div class="card-footer bg-white">
                {{ $reminders->withQueryString()->links() }}
            </div>
        @endif
    </div>
@endsection
