@extends('layouts.admin')

@section('title', __('Parrainages'))
@section('header', __('Parrainages'))

@section('breadcrumb')
    <x-breadcrumb :items="[['label' => __('Parrainages')]]" />
@endsection

@section('page-actions')
    @can('viewSettings', \App\Models\User::class)
        <a href="{{ route('admin.subscriptions.index') }}" class="btn btn-outline-secondary">
            <i class="bi bi-gear" aria-hidden="true"></i> {{ __('admin_referrals.configure_bonuses') }}
        </a>
    @endcan
@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/admin-referrals.css') }}?v={{ filemtime(public_path('assets/css/admin-referrals.css')) }}">
@endpush

@section('content')
    @php
        $status = $filters['status'] ?? null;
        $baseFilters = \Illuminate\Support\Arr::except($filters, ['status']);
        $states = [
            'pending' => ['pending', __('En attente')],
            'validated' => ['success', __('Validé')],
            'rejected' => ['rejected', __('Rejeté')],
        ];
        $shortcuts = [
            ['pending', 'hourglass-split', 'pending'],
            ['validated', 'check2-circle', 'validated'],
            ['rejected', 'x-circle', 'rejected'],
            [null, 'people', 'all'],
        ];
        $timezone = config('libertas.timezone_display');
    @endphp

    <div class="referral-workspace">
        <nav class="admin-metrics referral-shortcuts" aria-label="{{ __('admin_referrals.status_filters') }}">
            @foreach ($shortcuts as [$key, $icon, $label])
                <a href="{{ route('admin.referrals.index', $baseFilters + ($key ? ['status' => $key] : [])) }}"
                   @class(['admin-card', 'referral-shortcut', 'referral-shortcut-pending' => $key === 'pending'])
                   @if ($status === $key) aria-current="page" @endif>
                    <span class="admin-record-icon"><i class="bi bi-{{ $icon }}" aria-hidden="true"></i></span>
                    <span>{{ __('admin_referrals.'.$label) }}</span>
                    <strong>{{ number_format($statusCounts[$key ?? 'total'], 0, '', ' ') }}</strong>
                </a>
            @endforeach
        </nav>

        <x-admin.table-panel :label="__('Parrainages')" :paginator="$sponsorships">
            <x-slot:filters>
                <form action="{{ route('admin.referrals.index') }}" method="GET" class="admin-list-filters"
                      role="search" aria-label="{{ __('Rechercher des parrainages') }}">
                    @if ($status)
                        <input type="hidden" name="status" value="{{ $status }}">
                    @endif
                    <div class="admin-list-field admin-list-search">
                        <label for="referral-search" class="form-label">{{ __('Recherche') }}</label>
                        <input type="search" id="referral-search" name="search" class="form-control" maxlength="255"
                               placeholder="{{ __('Parrain, filleul ou code de parrainage') }}" value="{{ $filters['search'] ?? '' }}">
                        <x-input-error :messages="$errors->get('search')" />
                    </div>
                    <div class="admin-list-field">
                        <label for="referral-from" class="form-label">{{ __('Du') }}</label>
                        <input type="date" id="referral-from" name="date_from" class="form-control" value="{{ $filters['date_from'] ?? '' }}">
                        <x-input-error :messages="$errors->get('date_from')" />
                    </div>
                    <div class="admin-list-field">
                        <label for="referral-to" class="form-label">{{ __('Au') }}</label>
                        <input type="date" id="referral-to" name="date_to" class="form-control" value="{{ $filters['date_to'] ?? '' }}">
                        <x-input-error :messages="$errors->get('date_to')" />
                    </div>
                    <div class="admin-filter-actions">
                        <button type="submit" class="btn btn-primary">{{ __('Filtrer') }}</button>
                        @if ($filters)
                            <a href="{{ route('admin.referrals.index') }}" class="btn btn-outline-secondary">{{ __('Réinitialiser') }}</a>
                        @endif
                    </div>
                </form>
                @if ($errors->has('parrainage'))
                    <x-ui.flash class="m-3" type="error" :message="$errors->first('parrainage')" />
                @endif
            </x-slot:filters>

            @if ($sponsorships->isEmpty())
                <x-ui.empty-state class="admin-record-empty" icon="bi-people"
                    :title="__($status === 'pending' ? 'admin_referrals.no_pending' : ($filters ? 'admin_referrals.no_results' : 'admin_referrals.empty'))" />
            @else
                <div class="referral-result-count">{{ trans_choice('admin_referrals.results', $sponsorships->total()) }}</div>
                <table class="table admin-table referral-table align-middle mb-0">
                    <thead>
                        <tr>
                            <th scope="col">{{ __('admin_referrals.referral') }}</th>
                            <th scope="col">{{ __('admin_referrals.registration') }}</th>
                            <th scope="col">{{ __('Statut') }}</th>
                            <th scope="col">{{ __('admin_referrals.bonuses') }}</th>
                            <th scope="col" class="text-end">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($sponsorships as $sponsorship)
                            @php
                                $isPending = $sponsorship->statut === 'pending';
                                $registered = $sponsorship->created_at->timezone($timezone);
                                [$badge, $statusLabel] = $states[$sponsorship->statut] ?? ['secondary', __('Statut inconnu')];
                            @endphp
                            <tr @class(['referral-pending' => $isPending])>
                                <th scope="row">
                                    <div class="referral-people">
                                        <div>
                                            <span class="admin-record-meta d-block fw-normal">{{ __('Parrain') }}</span>
                                            <span class="admin-record-name">{{ $sponsorship->parrain?->name ?? __('admin_referrals.sponsor_unavailable') }}</span>
                                            @if ($sponsorship->parrain?->email)
                                                <span class="admin-record-meta d-block fw-normal">{{ $sponsorship->parrain->email }}</span>
                                            @endif
                                        </div>
                                        <div>
                                            <span class="admin-record-meta d-block fw-normal">{{ __('Filleul') }}</span>
                                            <span class="admin-record-name">{{ $sponsorship->filleul?->name ?? __('Compte indisponible') }}</span>
                                            @if ($sponsorship->filleul?->email)
                                                <span class="admin-record-meta d-block fw-normal">{{ $sponsorship->filleul->email }}</span>
                                            @endif
                                        </div>
                                    </div>
                                </th>
                                <td>
                                    <time class="d-block" datetime="{{ $registered->toIso8601String() }}">{{ $registered->format('d/m/Y · H:i') }}</time>
                                    <code class="referral-code">{{ $sponsorship->code_parrainage }}</code>
                                </td>
                                <td><x-ui.badge :status="$badge" :label="$statusLabel" /></td>
                                <td class="referral-bonus-cell">@include('admin.referrals.bonuses', ['preview' => $rewardPreviews[$sponsorship->id] ?? null])</td>
                                <td class="text-end">
                                    <div class="admin-cell-actions referral-actions">
                                        @if ($isPending && $sponsorship->parrain)
                                            <x-admin.list-action :action="route('admin.referrals.validate', $sponsorship)"
                                                method="PATCH" variant="primary" :label="__('Valider')" icon="bi-check2"
                                                :confirmation="__('admin_referrals.confirm_validation')" />
                                        @endif
                                        @if ($isPending)
                                            <x-admin.list-action :action="route('admin.referrals.reject', $sponsorship)"
                                                method="PATCH" variant="outline-secondary" :label="__('Rejeter')"
                                                :confirmation="__('admin_referrals.confirm_rejection')" />
                                        @endif
                                        <details class="referral-more">
                                            <summary class="btn btn-sm btn-outline-secondary">
                                                {{ __('Plus') }} <i class="bi bi-chevron-down" aria-hidden="true"></i>
                                            </summary>
                                            <x-admin.list-action :action="route('admin.referrals.destroy', $sponsorship)"
                                                :label="__('Supprimer')" icon="bi-trash" :confirmation="__('admin_referrals.confirm_deletion')" />
                                        </details>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </x-admin.table-panel>
    </div>
@endsection
