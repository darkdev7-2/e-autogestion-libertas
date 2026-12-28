@extends('layouts.admin')

@php
    $title = __('admin_plan_fees.edit', ['service' => __($fee->label)]);
    $backUrl = route('admin.subscriptions.service-fees.index', ['plan' => $plan->code] + $filters);
    $modes = [
        'catalogue' => __('Tarif catalogue'),
        'fixed' => __('Tarif préférentiel'),
        'included' => __('Frais de service inclus'),
    ];
    $mode = old('mode', $terms?->mode ?? 'catalogue');
    $mode = is_string($mode) && isset($modes[$mode]) ? $mode : 'catalogue';
    $price = old('fee', $terms?->fee);
@endphp

@section('title', $title)
@section('header', $title)

@section('breadcrumb')
    <x-breadcrumb :items="[
        ['label' => __('Abonnements'), 'url' => route('admin.subscriptions.index')],
        ['label' => __($plan->label), 'url' => $backUrl],
        ['label' => __('Modifier')],
    ]" />
@endsection

@section('content')
    <div class="row">
        <div class="col-lg-8 col-xl-6">
            <form method="POST" data-admin-edit-form class="card"
                  action="{{ route('admin.subscriptions.service-fees.update', ['plan' => $plan->code, 'serviceFee' => $fee, 'from_list' => 1] + $filters) }}"
                  x-data="{ mode: @js($mode) }">
                @csrf
                @method('PATCH')

                <div class="card-body d-grid gap-3">
                    <p class="admin-record-meta mb-0">
                        {{ __($plan->label) }} · {{ __('Tarif catalogue') }} ·
                        {{ __(':amount FCFA', ['amount' => number_format($fee->fee, 0, '', ' ')]) }}
                    </p>
                    @if ($catalogueFallback)
                        <p class="alert alert-warning mb-0">{{ __('admin_plan_fees.fallback_help') }}</p>
                    @endif
                    @if ($fee->request_type === \App\Models\ServiceRequest::TYPE_ASSURANCE)
                        <p class="form-text mb-0">{{ __('admin_plan_fees.insurance') }}</p>
                    @endif
                    <div>
                        <label class="form-label fw-medium" for="billing-mode">{{ __('Facturation') }}</label>
                        <select id="billing-mode" name="mode" required x-model="mode"
                                class="form-select @error('mode') is-invalid @enderror"
                                @error('mode') aria-invalid="true" aria-describedby="billing-mode-error" @enderror>
                            @foreach ($modes as $key => $label)
                                <option value="{{ $key }}" @selected($mode === $key)
                                        @disabled($key === 'fixed' && $fee->fee <= 1 && $mode !== 'fixed')>{{ $label }}</option>
                            @endforeach
                        </select>
                        <x-input-error id="billing-mode-error" :messages="$errors->get('mode')" />
                    </div>
                    <div x-show="mode === 'fixed'">
                        <label class="form-label fw-medium" for="discount-fee">{{ __('Prix de la prestation (FCFA)') }}</label>
                        <input id="discount-fee" name="fee" type="number" step="1" value="{{ is_scalar($price) ? $price : '' }}"
                               class="form-control @error('fee') is-invalid @enderror"
                               :required="mode === 'fixed'" :disabled="mode !== 'fixed'"
                               :min="mode === 'fixed' ? 1 : null" :max="mode === 'fixed' ? @js($fee->fee - 1) : null"
                               aria-describedby="discount-help{{ $errors->has('fee') ? ' discount-error' : '' }}"
                               @error('fee') aria-invalid="true" @enderror>
                        <div class="form-text" id="discount-help">{{ __('admin_plan_fees.fee_help') }}</div>
                        <x-input-error id="discount-error" :messages="$errors->get('fee')" />
                    </div>
                </div>

                <div class="card-footer d-flex flex-wrap justify-content-end gap-2">
                    <a class="btn btn-outline-secondary" href="{{ $backUrl }}">{{ __('Annuler') }}</a>
                    <button type="submit" class="btn btn-primary">{{ __('Enregistrer les modifications') }}</button>
                </div>
            </form>
        </div>
    </div>
@endsection
