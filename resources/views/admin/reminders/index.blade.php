@extends('layouts.admin')

@section('header', __('Rappels'))

@section('breadcrumb')
    <x-breadcrumb :items="[['label' => __('Rappels')]]" />
@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/admin-reminders.css') }}?v={{ filemtime(public_path('assets/css/admin-reminders.css')) }}">
@endpush

@section('content')
    @php
        $typeLabels = [
            'expiry_warning_30d' => __('J-30'),
            'expiry_warning_7d' => __('J-7'),
            'expiry_warning_1d' => __('J-1'),
            'expiry_today' => __('Jour J'),
            'expiry_overdue_3d' => __('Relance J+3'),
        ];
        $statusLabels = [
            'pending' => __('En attente'),
            'queued' => __('En file'),
            'sent' => __('Envoyé'),
            'failed' => __('Échoué'),
            'cancelled' => __('Annulé'),
        ];
        $windowLabels = [
            'overdue' => __('Dates passées'),
            'today' => __('Aujourd’hui'),
            'upcoming' => __('À venir'),
        ];

        $shortcuts = [
            'overdue' => [__('En retard'), 'clock-history', ['status' => 'pending', 'window' => 'overdue']],
            'due_today' => [__('À envoyer aujourd’hui'), 'calendar-event', ['status' => 'pending', 'window' => 'today']],
            'failed' => [__('Échecs d’envoi'), 'exclamation-circle', ['status' => 'failed']],
            'total' => [__('Tous les rappels'), 'bell', []],
        ];
        $activeFilters = array_filter($filters, fn ($value) => filled($value));
        $baseFilters = array_intersect_key($activeFilters, ['search' => true, 'type' => true]);
        $shortcutFilters = array_intersect_key($activeFilters, ['status' => true, 'window' => true]);
        $today = today(config('libertas.timezone_display'))->toDateString();
    @endphp

    <div class="reminder-queue">
        <nav class="reminder-shortcuts" aria-label="{{ __('Filtres rapides des rappels') }}">
            @foreach($shortcuts as $key => [$label, $icon, $criteria])
                <a href="{{ route('admin.reminders.index', $baseFilters + $criteria) }}"
                   class="admin-card reminder-shortcut reminder-shortcut-{{ $key }}"
                   @if($shortcutFilters == $criteria) aria-current="true" @endif>
                    <span class="reminder-shortcut-icon"><i class="bi bi-{{ $icon }}" aria-hidden="true"></i></span>
                    <span class="reminder-shortcut-label">{{ $label }}</span>
                    <strong>{{ number_format($overview[$key], 0, '', ' ') }}</strong>
                </a>
            @endforeach
        </nav>

        <x-admin.table-panel :label="__('Liste des rappels')" :paginator="$reminders">
            <x-slot:filters>
                <form method="GET" action="{{ route('admin.reminders.index') }}" class="admin-list-filters reminder-filters"
                      role="search" aria-label="{{ __('Rechercher dans les rappels') }}">
                    <div class="admin-list-field admin-list-search">
                        <label for="reminder-search" class="form-label">{{ __('Recherche') }}</label>
                        <input id="reminder-search" name="search" type="search" maxlength="255" class="form-control"
                               value="{{ $filters['search'] ?? '' }}" placeholder="{{ __('Client, véhicule, document...') }}">
                    </div>

                    <div class="admin-list-field">
                        <label for="reminder-status" class="form-label">{{ __('Statut') }}</label>
                        <select id="reminder-status" name="status" class="form-select">
                            <option value="">{{ __('Tous les statuts') }}</option>
                            @foreach($statusOptions as $option)
                                <option value="{{ $option }}" @selected(($filters['status'] ?? null) === $option)>{{ $statusLabels[$option] }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="admin-list-field">
                        <label for="reminder-type" class="form-label">{{ __('Type de rappel') }}</label>
                        <select id="reminder-type" name="type" class="form-select">
                            <option value="">{{ __('Tous les types') }}</option>
                            @foreach($typeOptions as $option)
                                <option value="{{ $option }}" @selected(($filters['type'] ?? null) === $option)>{{ $typeLabels[$option] }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="admin-list-field">
                        <label for="reminder-window" class="form-label">{{ __('Période') }}</label>
                        <select id="reminder-window" name="window" class="form-select">
                            <option value="">{{ __('Toutes les dates') }}</option>
                            @foreach($windowOptions as $option)
                                <option value="{{ $option }}" @selected(($filters['window'] ?? null) === $option)>{{ $windowLabels[$option] }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="admin-filter-actions">
                        <button type="submit" class="btn btn-primary">{{ __('Appliquer') }}</button>
                        @if($activeFilters)
                            <a href="{{ route('admin.reminders.index') }}" class="btn btn-outline-secondary">{{ __('Réinitialiser') }}</a>
                        @endif
                    </div>
                </form>
            </x-slot:filters>

            @if($reminders->isEmpty())
                @if($activeFilters)
                    <x-ui.empty-state class="reminder-empty" icon="bi-search"
                        :title="__('Aucun rappel ne correspond aux filtres')"
                        :description="__('Modifiez la recherche ou réinitialisez les filtres.')" />
                @else
                    <x-ui.empty-state class="reminder-empty" icon="bi-bell"
                        :title="__('Aucun rappel planifié')"
                        :description="__('Les rappels sont planifiés automatiquement pour les documents dont l’échéance est suivie.')">
                        <a href="{{ route('admin.documents.index') }}" class="btn btn-outline-primary">
                            {{ __('Consulter les documents') }}
                        </a>
                    </x-ui.empty-state>
                @endif
            @else
                <p class="reminder-result-count">
                    {{ trans_choice('{1} :count rappel|[2,*] :count rappels', $reminders->total()) }}
                </p>
                <table class="table admin-table reminder-table align-middle mb-0">
                    <thead>
                        <tr>
                            <th scope="col">{{ __('Date du rappel') }}</th>
                            <th scope="col">{{ __('Client et véhicule') }}</th>
                            <th scope="col">{{ __('Document') }}</th>
                            <th scope="col">{{ __('Statut d’envoi') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($reminders as $reminder)
                            @php
                                $vehicle = $reminder->vehicle;
                                $client = $vehicle?->user;
                                $document = $reminder->document;
                                $dueOn = $reminder->due_date?->toDateString();
                                $status = $reminder->status;
                                $isOverdue = $status === 'pending' && $dueOn && $dueOn < $today;
                                $isDueToday = $status === 'pending' && $dueOn === $today;
                            @endphp
                            <tr>
                                <td>
                                    @if($dueOn)
                                        <time datetime="{{ $dueOn }}" class="fw-semibold">{{ $reminder->due_date->format('d/m/Y') }}</time>
                                    @else
                                        —
                                    @endif
                                    <div class="reminder-meta reminder-date-details">
                                        <span>{{ $typeLabels[$reminder->type] ?? \Illuminate\Support\Str::headline($reminder->type) }}</span>
                                        @if($isOverdue)
                                            <span class="reminder-date-overdue">{{ __('En retard') }}</span>
                                        @elseif($isDueToday)
                                            <span class="reminder-date-today">{{ __('Aujourd’hui') }}</span>
                                        @endif
                                    </div>
                                </td>
                                <td>
                                    @if($client && auth()->user()->can('viewClient', $client))
                                        <a class="admin-record-name" href="{{ route('admin.clients.show', $client) }}">{{ $client->name }}</a>
                                    @else
                                        <span>{{ $client?->name ?? '—' }}</span>
                                    @endif
                                    @if($vehicle)
                                        <div class="reminder-meta">
                                            <a href="{{ route('admin.vehicles.show', $vehicle) }}">{{ $vehicle->immatriculation }}</a>
                                        </div>
                                    @endif
                                </td>
                                <td>
                                    @if($document)
                                        <a class="admin-record-name" href="{{ route('admin.documents.show', $document) }}" target="_blank" rel="noopener">
                                            {{ $document->title ?: $document->vehicleDocumentLabel() }}
                                        </a>
                                        @if($document->expiry_date)
                                            <div class="reminder-meta">
                                                {{ __('Expire le :date', ['date' => $document->expiry_date->format('d/m/Y')]) }}
                                            </div>
                                        @endif
                                    @else
                                        —
                                    @endif
                                </td>
                                <td><x-ui.badge :status="$status" :label="$statusLabels[$status] ?? __('Indisponible')" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </x-admin.table-panel>
    </div>
@endsection
