@extends('layouts.admin')

@section('header', __('provider_dashboard.workspace'))
@section('body-class', 'admin-dashboard-page')

@section('page-actions')
    @can('createClient', \App\Models\User::class)
        <a class="btn btn-outline-secondary" href="{{ route('admin.clients.create') }}">
            <i class="bi bi-person-plus" aria-hidden="true"></i> {{ __('Nouveau client') }}
        </a>
    @endcan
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
@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/admin-dashboard.css') }}?v={{ filemtime(public_path('assets/css/admin-dashboard.css')) }}">
@endpush

@section('content')
    @php
        $icons = ['public' => 'inbox', 'quotes' => 'file-earmark-text', 'internal' => 'tools', 'tickets' => 'life-preserver'];
        [$listRoute, $listLabel] = match ($queue) {
            'public' => ['admin.public-service-requests.index', __('provider_dashboard.public.all')],
            'tickets' => ['admin.tickets.index', __('provider_dashboard.tickets.all')],
            default => ['admin.requests.index', __('provider_dashboard.all_services')],
        };
        $heading = __("provider_dashboard.$queue.heading");
    @endphp

    <div class="admin-dashboard">
        <nav class="dashboard-metrics provider-queues" aria-label="{{ __('provider_dashboard.work') }}">
            @foreach ($counts as $key => $count)
                <a class="dashboard-card provider-queue" href="{{ route('admin.dashboard', ['queue' => $key]) }}"
                   @if ($queue === $key) aria-current="page" @endif>
                    <span class="dashboard-metric-icon dashboard-tone-brand">
                        <i class="bi bi-{{ $icons[$key] }}" aria-hidden="true"></i>
                    </span>
                    <span class="dashboard-metric-value">{{ $count }}</span>
                    <span class="provider-queue-label">{{ __("provider_dashboard.$key.label") }}</span>
                </a>
            @endforeach
        </nav>

        <x-admin.table-panel :label="$heading" :paginator="$records">
            <x-slot:filters>
                <header class="dashboard-card-header">
                    <h2>{{ $heading }}</h2>
                    <a class="dashboard-button" href="{{ route($listRoute) }}">
                        {{ $listLabel }} <i class="bi bi-arrow-right" aria-hidden="true"></i>
                    </a>
                </header>
            </x-slot:filters>

            @if ($records->isEmpty())
                <div class="dashboard-empty">
                    <i class="bi bi-{{ $icons[$queue] }}" aria-hidden="true"></i>
                    <p>{{ __('provider_dashboard.empty') }}</p>
                </div>
            @else
                <table class="table admin-table align-middle mb-0">
                    <thead>
                        <tr>
                            <th scope="col">{{ __('provider_dashboard.record') }}</th>
                            <th scope="col">{{ __('Statut') }}</th>
                            <th scope="col">{{ __('provider_dashboard.received_on') }}</th>
                            <th scope="col" class="text-end">{{ __('Action') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($records as $record)
                            @php
                                $qualified = $queue === 'public' && $record->status === \App\Models\PublicServiceRequest::STATUS_QUALIFIED;
                                [$url, $ability, $anchor, $action] = match ($queue) {
                                    'public' => [
                                        route('admin.public-service-requests.show', $record),
                                        $qualified ? 'convert' : 'update',
                                        $qualified ? '#public-request-action' : '#public-request-followup',
                                        __($qualified ? 'provider_dashboard.public.convert' : 'provider_dashboard.public.qualify'),
                                    ],
                                    'quotes' => [route('admin.requests.show', $record), 'quote', '#request-next-title', __('provider_dashboard.quotes.action')],
                                    'internal' => [route('admin.requests.show', $record), 'complete', '#request-next-title', __('provider_dashboard.internal.action')],
                                    'tickets' => [route('admin.tickets.show', $record), 'reply', '#ticket-reply', __('provider_dashboard.tickets.action')],
                                };
                                $canAct = auth()->user()->can($ability, $record);
                                $reference = $queue === 'tickets' ? '#'.$record->id : $record->referenceNumber();
                                $contact = match ($queue) {
                                    'public' => $record->full_name,
                                    'tickets' => $record->user?->name,
                                    default => $record->publicContactName(),
                                };
                                $plate = match ($queue) {
                                    'public' => $record->immatriculation,
                                    'tickets' => null,
                                    default => $record->vehicle?->immatriculation ?? $record->publicServiceRequest?->immatriculation,
                                };
                                $vehicleType = match ($queue) {
                                    'public' => \App\Models\Vehicle::typeLabel($record->type_vehicule),
                                    'tickets' => null,
                                    default => $record->vehicleTypeLabel(),
                                };
                                $receivedAt = $record->created_at?->tz(config('libertas.timezone_display'));
                            @endphp
                            <tr>
                                <td>
                                    <div class="dashboard-list-main">
                                        <a class="dashboard-list-title dashboard-document-link" href="{{ $url }}">
                                            @if ($queue === 'tickets')
                                                {{ $record->subject }}
                                            @else
                                                <x-request.type-label :type="$queue === 'public' ? $record->service_type : $record->type_prestation" />
                                            @endif
                                        </a>
                                        <span class="dashboard-meta">{{ implode(' · ', array_filter([$reference, $contact, $vehicleType, $plate])) }}</span>
                                    </div>
                                </td>
                                <td>
                                    @if ($queue === 'public')
                                        @php
                                            $tone = match ($record->status) {
                                                \App\Models\PublicServiceRequest::STATUS_NEW => 'primary',
                                                \App\Models\PublicServiceRequest::STATUS_CONTACTED => 'info',
                                                \App\Models\PublicServiceRequest::STATUS_QUALIFIED => 'success',
                                            };
                                        @endphp
                                        <x-ui.badge :status="$tone" :label="__('provider_dashboard.public.status.'.$record->status)" />
                                    @elseif ($queue === 'tickets')
                                        <x-ui.badge :status="$record->status" />
                                    @else
                                        <x-request.status-badge :status="$record->status" />
                                    @endif
                                </td>
                                <td>
                                    @if ($receivedAt)
                                        <time datetime="{{ $receivedAt->toDateString() }}">{{ $receivedAt->format('d/m/Y') }}</time>
                                    @else
                                        —
                                    @endif
                                </td>
                                <td class="text-end">
                                    <a class="btn btn-sm btn-outline-primary" href="{{ $url.($canAct ? $anchor : '') }}">
                                        {{ $canAct ? $action : __('provider_dashboard.open_record') }}
                                        <i class="bi bi-arrow-right" aria-hidden="true"></i>
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </x-admin.table-panel>
    </div>
@endsection
