@extends('layouts.admin')

@section('title', __('Abonnements'))
@section('header', __('Abonnements'))
@section('uses-edit-dialog', 'yes')

@section('breadcrumb')
    <x-breadcrumb :items="[['label' => __('Abonnements')]]" />
@endsection

@section('page-actions')
    <a class="btn btn-outline-secondary" href="#abonnements-clients">
        <i class="bi bi-arrow-down" aria-hidden="true"></i> {{ __('admin_subscriptions.jump_to_clients') }}
    </a>
@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/admin-subscriptions.css') }}?v={{ filemtime(public_path('assets/css/admin-subscriptions.css')) }}">
@endpush

@section('content')
    @php
        $listContext = array_filter($filters, fn ($value) => filled($value));
        $hasFilters = filled($filters['search'] ?? null) || filled($filters['formule'] ?? null);
        $timezone = config('libertas.timezone_display');
    @endphp

    <div class="d-grid gap-4">
        <section aria-labelledby="subscription-catalog-title">
            <h2 class="subscription-section-title" id="subscription-catalog-title">{{ __('admin_subscriptions.catalog') }}</h2>
            <div class="subscription-catalog">
                @foreach ($catalog as $plan)
                    <article class="admin-card subscription-plan">
                        <div class="subscription-plan-heading">
                            <span class="admin-record-icon" aria-hidden="true"><i class="bi bi-layers"></i></span>
                            <h3>{{ $plan['label'] }}</h3>
                        </div>
                        <p class="subscription-plan-summary">{{ $plan['summary'] }}</p>
                        <div class="subscription-plan-trial">
                            <i class="bi bi-clock" aria-hidden="true"></i>
                            {{ $plan['trial_days'] > 0
                                ? trans_choice('admin_subscriptions.plan_trial', $plan['trial_days'])
                                : __('admin_subscriptions.no_trial') }}
                        </div>
                        <div class="subscription-plan-actions">
                            <a class="btn btn-sm btn-outline-primary" data-admin-edit aria-haspopup="dialog"
                               href="{{ route('admin.subscriptions.plans.edit', ['plan' => $plan['code']] + $listContext) }}"
                               aria-label="{{ __('admin_subscriptions.edit_plan', ['plan' => $plan['label']]) }}">
                                <i class="bi bi-pencil" aria-hidden="true"></i> {{ __('Modifier') }}
                            </a>
                            @can('manage', \App\Models\ServiceFee::class)
                                <a class="btn btn-sm btn-outline-secondary" href="{{ route('admin.subscriptions.service-fees.index', $plan['code']) }}"
                                   aria-label="{{ __('Prestations de :plan', ['plan' => $plan['label']]) }}">
                                    {{ __('admin_subscriptions.services') }} <i class="bi bi-arrow-up-right" aria-hidden="true"></i>
                                </a>
                            @endcan
                        </div>
                    </article>
                @endforeach
            </div>
        </section>

        <section id="abonnements-clients" aria-labelledby="subscription-clients-title" tabindex="-1">
            <x-admin.table-panel :label="__('admin_subscriptions.clients')" :paginator="$clients">
                <x-slot:filters>
                    <div class="admin-record-summary subscription-list-heading">
                        <span class="admin-record-icon" aria-hidden="true"><i class="bi bi-people"></i></span>
                        <div>
                            <h2 id="subscription-clients-title">{{ __('admin_subscriptions.clients') }}</h2>
                            <p>{{ trans_choice('admin_subscriptions.results', $clients->total()) }}</p>
                        </div>
                    </div>
                    <form action="{{ route('admin.subscriptions.index') }}" method="GET" class="admin-list-filters"
                          role="search" aria-labelledby="subscription-clients-title">
                        <div class="admin-list-field admin-list-search">
                            <label for="subscription-search" class="form-label">{{ __('Client') }}</label>
                            <input id="subscription-search" type="search" name="search" maxlength="120" class="form-control"
                                   value="{{ $filters['search'] ?? '' }}" placeholder="{{ __('admin_subscriptions.search') }}">
                            <x-input-error :messages="$errors->get('search')" />
                        </div>
                        <div class="admin-list-field">
                            <label for="subscription-plan-filter" class="form-label">{{ __('admin_subscriptions.plan') }}</label>
                            <select id="subscription-plan-filter" name="formule" class="form-select">
                                <option value="">{{ __('admin_subscriptions.all_plans') }}</option>
                                @foreach ($planOptions as $code => $label)
                                    <option value="{{ $code }}" @selected(($filters['formule'] ?? null) === $code)>{{ $label }}</option>
                                @endforeach
                                <option value="unassigned" @selected(($filters['formule'] ?? null) === 'unassigned')>{{ __('admin_subscriptions.unassigned') }}</option>
                            </select>
                            <x-input-error :messages="$errors->get('formule')" />
                        </div>
                        <div class="admin-filter-actions">
                            <button type="submit" class="btn btn-primary">{{ __('Filtrer') }}</button>
                            @if ($hasFilters)
                                <a class="btn btn-outline-secondary" href="{{ route('admin.subscriptions.index') }}">{{ __('Réinitialiser') }}</a>
                            @endif
                        </div>
                    </form>
                </x-slot:filters>

                @if ($clients->isEmpty())
                    <x-ui.empty-state class="admin-record-empty" icon="bi-person-vcard"
                        :title="__($hasFilters ? 'admin_subscriptions.filtered_empty' : 'admin_subscriptions.empty')" />
                @else
                    <table class="table admin-table subscription-client-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th scope="col">{{ __('Client') }}</th>
                                <th scope="col">{{ __('admin_subscriptions.current_plan') }}</th>
                                <th scope="col">{{ __('Statut') }}</th>
                                <th scope="col">{{ __('admin_subscriptions.rewards') }}</th>
                                <th scope="col" class="text-end">{{ __('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($clients as $client)
                                @php
                                    $subscription = $client->activeSubscription;
                                    $rewards = $subscription?->metadata['earned_rewards'] ?? [];
                                    $state = match (true) {
                                        !$subscription => null,
                                        !$subscription->isActive() => 'expired',
                                        $subscription->isTrialing() => 'trialing',
                                        default => 'active',
                                    };
                                    $trialEnd = $subscription?->status === 'trialing' ? $subscription->trial_ends_at : null;
                                    $end = $subscription?->ends_at;
                                    $endsWithTrial = $trialEnd && (!$end || $trialEnd->lte($end));
                                    $date = $endsWithTrial ? $trialEnd : $end;
                                @endphp
                                <tr>
                                    <th scope="row">
                                        <a class="admin-record-name" href="{{ route('admin.clients.show', $client) }}">{{ $client->name }}</a>
                                        <span class="admin-record-meta d-block fw-normal">{{ $client->email }}</span>
                                    </th>
                                    <td class="fw-semibold">
                                        {{ $subscription ? ($planOptions[$subscription->plan] ?? strtoupper($subscription->plan)) : __('admin_subscriptions.unassigned') }}
                                    </td>
                                    <td>
                                        @if ($state)
                                            <x-ui.badge :status="['active' => 'active', 'trialing' => 'info', 'expired' => 'expired'][$state]"
                                                :label="__('admin_subscriptions.states.'.$state)" />
                                            @if ($date)
                                                <span class="admin-record-meta d-block mt-1">
                                                    {{ __($endsWithTrial ? 'admin_subscriptions.trial_until' : 'admin_subscriptions.ends_on', [
                                                        'date' => $date->timezone($timezone)->format('d/m/Y'),
                                                    ]) }}
                                                </span>
                                            @endif
                                        @else
                                            <span aria-hidden="true">—</span>
                                        @endif
                                    </td>
                                    <td>{{ is_array($rewards) ? count($rewards) : 0 }}</td>
                                    <td class="text-end">
                                        <a class="btn btn-outline-primary btn-sm" data-admin-edit aria-haspopup="dialog"
                                           href="{{ route('admin.subscriptions.clients.edit', ['client' => $client] + $listContext) }}"
                                           aria-label="{{ __('admin_subscriptions.edit_client', ['name' => $client->name]) }}">
                                            <i class="bi bi-pencil" aria-hidden="true"></i> {{ __('Modifier') }}
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </x-admin.table-panel>
        </section>
    </div>
@endsection
