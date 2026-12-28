@extends('layouts.admin')

@section('header', __('commercial.admin_title'))

@section('breadcrumb')
    <x-breadcrumb :items="[['label' => __('commercial.admin_title')]]" />
@endsection

@section('page-actions')
    <a class="btn btn-outline-primary" href="{{ route('admin.commercials.submissions.index') }}">
        <i class="bi bi-clipboard-check" aria-hidden="true"></i> {{ __('commercial.review_submissions') }}
        <span class="admin-record-tab-count" aria-label="{{ trans_choice('commercial.pending_submissions', $pendingSubmissions) }}">{{ $pendingSubmissions }}</span>
    </a>
    <a class="btn btn-outline-secondary" href="{{ route('admin.users.index', ['role' => 'commercial']) }}">
        <i class="bi bi-person-gear" aria-hidden="true"></i> {{ __('commercial.manage_accounts') }}
    </a>
    <a class="btn btn-primary" href="{{ route('admin.commercials.create') }}">
        <i class="bi bi-plus-lg" aria-hidden="true"></i> {{ __('commercial.create') }}
    </a>
@endsection

@section('content')
    <div class="d-grid gap-3">
        @include('commercial.admin-filters', ['filterUrl' => route('admin.commercials.index')])

        <section aria-labelledby="commercial-team-title">
            <h2 class="h6 mb-2" id="commercial-team-title">{{ __('commercial.team_results') }}</h2>
            @include('commercial.admin-metrics')
        </section>

        <x-admin.table-panel :label="__('commercial.performance_by_commercial')" :paginator="$commercials" class="admin-record-activity">
            <x-slot:filters>
                <div class="admin-record-summary">
                    <span class="admin-record-icon" aria-hidden="true"><i class="bi bi-people"></i></span>
                    <h2>{{ __('commercial.performance_by_commercial') }}</h2>
                </div>
            </x-slot:filters>
            @if ($commercials->isEmpty())
                <x-ui.empty-state class="admin-record-empty" icon="bi-people"
                    :title="$search !== '' ? __('commercial.no_search_results') : __('commercial.empty_commercials')" />
            @else
                <table class="table admin-table align-middle mb-0">
                    <thead>
                        <tr>
                            <th scope="col">{{ __('commercial.role') }}</th>
                            <th scope="col">{{ __('commercial.referred_clients') }}</th>
                            <th scope="col">{{ __('commercial.metrics.activated') }}</th>
                            <th scope="col">{{ __('commercial.metrics.paying') }}</th>
                            <th scope="col">{{ __('commercial.metrics.receipts') }}</th>
                            <th scope="col" class="text-end">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($commercials as $commercial)
                            @php
                                $active = $commercial->isActive() && $commercial->isCommercialUser() && !$commercial->trashed();
                                $url = route('admin.commercials.show', ['commercial' => $commercial, ...$period]);
                            @endphp
                            <tr>
                                <th scope="row">
                                    <a class="admin-record-name d-inline-block" href="{{ $url }}">{{ $commercial->name }}</a>
                                    <div class="d-flex flex-wrap align-items-center gap-2 mt-1">
                                        <span class="admin-record-meta fw-normal font-monospace">{{ $commercial->commercial_code }}</span>
                                        <x-ui.badge :status="$active ? 'active' : 'secondary'" :label="__($active ? 'commercial.active' : 'commercial.inactive')" />
                                    </div>
                                </th>
                                <td class="fw-semibold">{{ number_format($commercial->registered_count, 0, ',', ' ') }}</td>
                                <td>{{ number_format($commercial->activated_count, 0, ',', ' ') }}</td>
                                <td>{{ number_format($commercial->paying_count, 0, ',', ' ') }}</td>
                                <td class="fw-semibold">{{ number_format($commercial->receipts, 0, ',', ' ') }} FCFA</td>
                                <td class="text-end">
                                    <a class="btn btn-sm btn-outline-primary" href="{{ $url }}"
                                       aria-label="{{ __('commercial.view_clients_for', ['name' => $commercial->name]) }}">
                                        {{ __('commercial.view_clients') }} <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i>
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </x-admin.table-panel>

        @include('commercial.admin-attributions')
    </div>
@endsection
