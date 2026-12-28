@extends('layouts.admin')

@section('title', __('admin_plan_fees.title'))
@section('header', __('admin_plan_fees.title'))
@section('uses-edit-dialog', 'yes')
@section('inline-feedback', 'yes')

@section('breadcrumb')
    <x-breadcrumb :items="[
        ['label' => __('Abonnements'), 'url' => route('admin.subscriptions.index')],
        ['label' => __('admin_plan_fees.title')],
    ]" />
@endsection

@section('page-actions')
    <a class="btn btn-outline-secondary" href="{{ route('admin.service-fees.index') }}">
        <i class="bi bi-list-ul" aria-hidden="true"></i> {{ __('Gérer les coûts des prestations') }}
    </a>
@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/admin-plan-fees.css') }}?v={{ filemtime(public_path('assets/css/admin-plan-fees.css')) }}">
@endpush

@section('content')
    @php
        $modes = [
            'included' => ['active', 'check2-circle', __('Frais de service inclus')],
            'fixed' => ['primary', 'tag', __('Tarif préférentiel')],
            'catalogue' => ['secondary', 'list-ul', __('Tarif catalogue')],
        ];
        $shortcuts = $modes + ['all' => ['secondary', 'grid', __('admin_plan_fees.all')]];
        $amount = static fn (int $value) => __(':amount FCFA', ['amount' => number_format($value, 0, '', ' ')]);
        $filters = array_filter(['billing' => $billing, 'page' => $fees->currentPage() > 1 ? $fees->currentPage() : null]);
    @endphp

    <div class="plan-fees-workspace">
        @if (session('success'))
            <x-ui.flash class="mb-0" type="success" :message="session('success')" />
        @endif

        <nav class="plan-fees-plans" aria-label="{{ __('admin_plan_fees.plans') }}">
            @foreach ($plans as $option)
                <a href="{{ route('admin.subscriptions.service-fees.index', ['plan' => $option->code] + array_filter(['billing' => $billing])) }}"
                   class="btn btn-sm {{ $option->code === $plan->code ? 'btn-primary' : 'btn-outline-secondary' }}"
                   @if ($option->code === $plan->code) aria-current="page" @endif>
                    {{ __($option->label) }}
                </a>
            @endforeach
        </nav>

        <nav class="admin-metrics plan-fees-shortcuts" aria-label="{{ __('admin_plan_fees.filter_modes') }}">
            @foreach ($shortcuts as $key => [$style, $icon, $label])
                <a href="{{ route('admin.subscriptions.service-fees.index', ['plan' => $plan->code] + ($key === 'all' ? [] : ['billing' => $key])) }}"
                   class="admin-card plan-fee-shortcut plan-fee-shortcut-{{ $key }}"
                   @if (($billing ?? 'all') === $key) aria-current="page" @endif>
                    <span class="admin-record-icon"><i class="bi bi-{{ $icon }}" aria-hidden="true"></i></span>
                    <span>{{ $label }}</span>
                    <strong>{{ number_format($modeCounts[$key], 0, '', ' ') }}</strong>
                </a>
            @endforeach
        </nav>

        <x-admin.table-panel :label="__('Prestations de :plan', ['plan' => __($plan->label)])" :paginator="$fees">
            <x-slot:filters>
                <div class="admin-record-summary">
                    <span class="admin-record-icon"><i class="bi bi-layers" aria-hidden="true"></i></span>
                    <div>
                        <h2>{{ __($plan->label) }}</h2>
                        @if ($plan->is_active)
                            <p>{{ __('Les conditions des prestations publiées s’affichent sur la page Tarifs et s’appliquent aux nouveaux devis.') }}</p>
                        @else
                            <x-ui.badge status="secondary" :label="__('admin_plan_fees.inactive')" />
                        @endif
                    </div>
                </div>
            </x-slot:filters>

            @if ($fees->isEmpty())
                <x-ui.empty-state class="admin-record-empty" icon="bi-list-ul"
                    :title="$billing ? __('admin_plan_fees.no_results') : __('Aucun tarif enregistré.')" />
                @if ($billing)
                    <div class="pb-3 text-center">
                        <a href="{{ route('admin.subscriptions.service-fees.index', $plan->code) }}" class="btn btn-sm btn-outline-secondary">
                            {{ __('admin_plan_fees.all') }}
                        </a>
                    </div>
                @endif
            @else
                <table class="table admin-table plan-fees-table align-middle mb-0">
                    <thead>
                        <tr>
                            <th scope="col">{{ __('Prestation') }}</th>
                            <th scope="col">{{ __('Facturation') }}</th>
                            <th scope="col">{{ __('Tarif catalogue') }}</th>
                            <th scope="col">{{ __('admin_plan_fees.applied_fee') }}</th>
                            <th scope="col" class="text-end">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($fees as $fee)
                            @php
                                $discount = $discounts->get($fee->id);
                                $mode = match ($discount) { null => 'catalogue', 0 => 'included', default => 'fixed' };
                                $fallback = $mode === 'catalogue' && $customFees->get($fee->id)?->pivot->mode === 'fixed';
                            @endphp
                            <tr>
                                <th scope="row">
                                    <span class="admin-record-name">{{ __($fee->label) }}</span>
                                    @unless ($fee->is_published)
                                        <x-ui.badge class="ms-1" status="secondary" :label="__('Masqué')" />
                                    @endunless
                                    @if ($fee->request_type === \App\Models\ServiceRequest::TYPE_ASSURANCE)
                                        <span class="admin-record-meta d-block fw-normal">{{ __('admin_plan_fees.insurance') }}</span>
                                    @endif
                                </th>
                                <td class="plan-fees-billing">
                                    <x-ui.badge :status="$modes[$mode][0]" :label="$modes[$mode][2]" />
                                    @if ($fallback)
                                        <span class="admin-record-meta d-block mt-1">{{ __('admin_plan_fees.catalogue_fallback') }}</span>
                                    @endif
                                </td>
                                <td class="plan-fees-price">{{ $amount($fee->fee) }}</td>
                                <td class="plan-fees-price fw-semibold">{{ $amount($discount ?? $fee->fee) }}</td>
                                <td class="text-end">
                                    <a href="{{ route('admin.subscriptions.service-fees.edit', ['plan' => $plan->code, 'serviceFee' => $fee] + $filters) }}"
                                       class="btn btn-sm btn-outline-primary" data-admin-edit aria-haspopup="dialog"
                                       aria-label="{{ __('admin_plan_fees.edit', ['service' => __($fee->label)]) }}">
                                        <i class="bi bi-pencil" aria-hidden="true"></i> {{ __('Modifier') }}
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
