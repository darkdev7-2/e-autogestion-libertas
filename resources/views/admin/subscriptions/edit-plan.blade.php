@extends('layouts.admin')

@php
    $title = __('admin_subscriptions.edit_plan', ['plan' => $plan['label']]);
    $context = array_filter($filters, fn ($value) => filled($value));
    $backUrl = route('admin.subscriptions.index', $context);
    $value = static function (string $field) use ($plan): string {
        $input = old($field, $plan[$field]);

        return is_scalar($input) ? (string) $input : '';
    };
@endphp

@section('title', $title)
@section('header', $title)

@section('breadcrumb')
    <x-breadcrumb :items="[
        ['label' => __('Abonnements'), 'url' => $backUrl],
        ['label' => $plan['label']],
    ]" />
@endsection

@section('content')
    <div class="row">
        <div class="col-xl-9">
            <form method="POST" class="card" data-admin-edit-form
                  action="{{ route('admin.subscriptions.plans.update', ['plan' => $plan['code'], 'from_list' => 1] + $context) }}">
                @csrf
                @method('PATCH')

                <div class="card-body d-grid gap-4">
                    <fieldset>
                        <legend class="h6 mb-3">{{ __('admin_subscriptions.plan') }}</legend>
                        <div class="row g-3">
                            <div class="col-sm-8">
                                <label class="form-label fw-medium" for="label">{{ __('admin_subscriptions.label') }}</label>
                                <input id="label" name="label" type="text" required maxlength="120" value="{{ $value('label') }}"
                                       class="form-control @error('label') is-invalid @enderror"
                                       @error('label') aria-invalid="true" aria-describedby="label-error" @enderror>
                                <x-input-error id="label-error" :messages="$errors->get('label')" />
                            </div>
                            <div class="col-sm-4">
                                <label class="form-label fw-medium" for="trial_days">{{ __('admin_subscriptions.trial_days') }}</label>
                                <input id="trial_days" name="trial_days" type="number" min="0" max="365" required value="{{ $value('trial_days') }}"
                                       class="form-control @error('trial_days') is-invalid @enderror"
                                       @error('trial_days') aria-invalid="true" aria-describedby="trial-error" @enderror>
                                <x-input-error id="trial-error" :messages="$errors->get('trial_days')" />
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-medium" for="summary">{{ __('admin_subscriptions.summary') }}</label>
                                <textarea id="summary" name="summary" rows="2" maxlength="500" required
                                          class="form-control @error('summary') is-invalid @enderror"
                                          @error('summary') aria-invalid="true" aria-describedby="summary-error" @enderror>{{ $value('summary') }}</textarea>
                                <x-input-error id="summary-error" :messages="$errors->get('summary')" />
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-medium" for="included_benefits_text">{{ __('admin_subscriptions.benefits') }}</label>
                                <textarea id="included_benefits_text" name="included_benefits_text" rows="4" maxlength="3000" required
                                          class="form-control @error('included_benefits_text') is-invalid @enderror"
                                          aria-describedby="benefits-help{{ $errors->has('included_benefits_text') ? ' benefits-error' : '' }}"
                                          @error('included_benefits_text') aria-invalid="true" @enderror>{{ $value('included_benefits_text') }}</textarea>
                                <div class="form-text" id="benefits-help">{{ __('admin_subscriptions.benefits_help') }}</div>
                                <x-input-error id="benefits-error" :messages="$errors->get('included_benefits_text')" />
                            </div>
                        </div>
                    </fieldset>

                    <fieldset class="border-top pt-3">
                        <legend class="h6 float-none mb-1">{{ __('admin_subscriptions.referral') }}</legend>
                        <p class="form-text mt-0 mb-3">{{ __('admin_subscriptions.referral_help') }}</p>
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label fw-medium" for="referral_plan_code">{{ __('admin_subscriptions.referral_plan') }}</label>
                                <select id="referral_plan_code" name="referral_plan_code" class="form-select @error('referral_plan_code') is-invalid @enderror"
                                        @error('referral_plan_code') aria-invalid="true" aria-describedby="referral-plan-error" @enderror>
                                    <option value="">{{ __('Aucune') }}</option>
                                    @foreach ($planOptions as $code => $label)
                                        <option value="{{ $code }}" @selected($value('referral_plan_code') === $code)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                <x-input-error id="referral-plan-error" :messages="$errors->get('referral_plan_code')" />
                            </div>
                            @foreach (['referral_plan_days' => 'referral_days', 'referral_support_priority_days' => 'priority_days'] as $field => $label)
                                <div class="col-sm-6">
                                    <label class="form-label fw-medium" for="{{ $field }}">{{ __('admin_subscriptions.'.$label) }}</label>
                                    <input id="{{ $field }}" name="{{ $field }}" type="number" min="0" max="365" required value="{{ $value($field) }}"
                                           class="form-control @error($field) is-invalid @enderror"
                                           @error($field) aria-invalid="true" aria-describedby="{{ $field }}-error" @enderror>
                                    <x-input-error :id="$field.'-error'" :messages="$errors->get($field)" />
                                </div>
                            @endforeach
                        </div>
                    </fieldset>
                </div>

                <div class="card-footer d-flex flex-wrap justify-content-end gap-2">
                    <a class="btn btn-outline-secondary" href="{{ $backUrl }}">{{ __('Annuler') }}</a>
                    <button type="submit" class="btn btn-primary">{{ __('Enregistrer la formule') }}</button>
                </div>
            </form>
        </div>
    </div>
@endsection
