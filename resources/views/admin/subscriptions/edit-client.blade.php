@extends('layouts.admin')

@php
    $title = __('admin_subscriptions.edit_client', ['name' => $client->name]);
    $context = array_filter($filters, fn ($value) => filled($value));
    $backUrl = route('admin.subscriptions.index', $context);
    $subscription = $client->activeSubscription;
    $selected = old('plan', $subscription?->plan);
    $applyTrial = old('apply_trial_rules', $subscription?->isActive() && $subscription->isTrialing());
@endphp

@section('title', $title)
@section('header', $title)

@section('breadcrumb')
    <x-breadcrumb :items="[
        ['label' => __('Abonnements'), 'url' => $backUrl],
        ['label' => $client->name],
    ]" />
@endsection

@section('content')
    <div class="row">
        <div class="col-lg-8 col-xl-6">
            <form method="POST" class="card" data-admin-edit-form
                  action="{{ route('admin.subscriptions.clients.update', ['client' => $client, 'from_list' => 1] + $context) }}">
                @csrf
                @method('PATCH')

                <div class="card-body d-grid gap-3">
                    <p class="admin-record-meta text-break mb-0">{{ $client->email }}</p>
                    <div>
                        <label class="form-label fw-medium" for="plan">{{ __('admin_subscriptions.change_plan') }}</label>
                        <select id="plan" name="plan" required class="form-select @error('plan') is-invalid @enderror"
                                @error('plan') aria-invalid="true" aria-describedby="plan-error" @enderror>
                            <option value="">{{ __('admin_subscriptions.select_plan') }}</option>
                            @foreach ($planOptions as $code => $label)
                                <option value="{{ $code }}" @selected($selected === $code)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <x-input-error id="plan-error" :messages="$errors->get('plan')" />
                    </div>
                    <div class="form-check">
                        <input type="hidden" name="apply_trial_rules" value="0">
                        <input type="checkbox" class="form-check-input @error('apply_trial_rules') is-invalid @enderror"
                               id="apply_trial_rules" name="apply_trial_rules" value="1" @checked(in_array($applyTrial, [true, 1, '1'], true))
                               aria-describedby="apply-trial-help{{ $errors->has('apply_trial_rules') ? ' apply-trial-error' : '' }}"
                               @error('apply_trial_rules') aria-invalid="true" @enderror>
                        <label class="form-check-label fw-medium" for="apply_trial_rules">{{ __('admin_subscriptions.apply_trial') }}</label>
                        <div class="form-text" id="apply-trial-help">{{ __('admin_subscriptions.trial_help') }}</div>
                        <x-input-error id="apply-trial-error" :messages="$errors->get('apply_trial_rules')" />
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
