@extends('layouts.admin')

@section('header', $commercial->name)

@section('breadcrumb')
    <x-breadcrumb :items="[
        ['label' => __('commercial.admin_title'), 'url' => route('admin.commercials.index', $period)],
        ['label' => $commercial->name],
    ]" />
@endsection

@section('page-actions')
    <a class="btn btn-outline-secondary" href="{{ route('admin.commercials.index', $period) }}">
        <i class="bi bi-arrow-left" aria-hidden="true"></i> {{ __('commercial.back') }}
    </a>
    @if (!$commercial->trashed() && $commercial->isCommercialUser())
        @can('update', $commercial)
            <a class="btn btn-outline-primary" href="{{ route('admin.users.edit', $commercial) }}">
                <i class="bi bi-person-gear" aria-hidden="true"></i> {{ __('commercial.manage_account') }}
            </a>
        @endcan
    @endif
@endsection

@section('content')
    @php
        $active = !$commercial->trashed() && $commercial->isActive() && $commercial->isCommercialUser();
        $timezone = config('libertas.timezone_display');
    @endphp

    <div class="d-grid gap-3">
        <div class="admin-card admin-record-summary">
            <span class="admin-record-icon" aria-hidden="true"><i class="bi bi-person-badge"></i></span>
            <div>
                <h2>{{ __('commercial.role') }}</h2>
                <p><span class="visually-hidden">{{ __('commercial.code') }}</span> <span class="font-monospace">{{ $commercial->commercial_code }}</span></p>
            </div>
            <x-ui.badge :status="$active ? 'active' : 'secondary'" :label="__($active ? 'commercial.active' : 'commercial.inactive')" />
        </div>

        @include('commercial.admin-filters')
        @include('commercial.admin-metrics')

        <x-admin.table-panel :label="__('commercial.referred_clients')" :paginator="$clients">
            <x-slot:filters>
                <div class="admin-record-summary">
                    <span class="admin-record-icon" aria-hidden="true"><i class="bi bi-people"></i></span>
                    <h2>{{ __('commercial.referred_clients') }} <span class="admin-record-tab-count">{{ number_format($clients->total(), 0, ',', ' ') }}</span></h2>
                </div>
            </x-slot:filters>
            @if ($clients->isEmpty())
                <x-ui.empty-state class="admin-record-empty" icon="bi-people" :title="__('commercial.empty_clients')" />
            @else
                <table class="table admin-table align-middle mb-0">
                    <thead>
                        <tr>
                            <th scope="col">{{ __('commercial.client') }}</th>
                            <th scope="col">{{ __('commercial.registered_at') }}</th>
                            <th scope="col">{{ __('commercial.source') }}</th>
                            <th scope="col">{{ __('commercial.progress') }}</th>
                            <th scope="col">{{ __('commercial.metrics.receipts') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($clients as $client)
                            <tr>
                                <th scope="row">
                                    <a class="admin-record-name" href="{{ route('admin.clients.show', $client->client_id) }}">{{ $client->client_name }}</a>
                                </th>
                                <td>{{ $client->registered_at->tz($timezone)->format('d/m/Y') }}</td>
                                <td>{{ __('commercial.sources.'.$client->source) }}</td>
                                <td>
                                    @if ($client->first_paid_at)
                                        <x-ui.badge status="paid" :label="__('commercial.paid')" />
                                        <small class="admin-record-meta d-block mt-1">
                                            {{ __('commercial.first_payment', ['date' => $client->first_paid_at->tz($timezone)->format('d/m/Y')]) }}
                                        </small>
                                    @elseif ($client->activated)
                                        <x-ui.badge status="primary" :label="__('commercial.activated')" />
                                    @else
                                        <x-ui.badge status="secondary" :label="__('commercial.registered')" />
                                    @endif
                                </td>
                                <td class="fw-semibold">{{ number_format($client->receipts, 0, ',', ' ') }} FCFA</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </x-admin.table-panel>
    </div>
@endsection
