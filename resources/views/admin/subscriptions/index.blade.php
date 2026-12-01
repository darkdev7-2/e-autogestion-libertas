@extends('layouts.admin')

@section('title', __('Abonnements et avantages'))
@section('header', __('Abonnements et avantages'))

@section('content')
    <div class="row g-4 mb-4">
        @foreach($catalog as $plan)
            <div class="col-xl-4">
                <div class="card h-100 shadow-sm">
                    <div class="card-header autosur-section-head d-flex justify-content-between align-items-center">
                        <div>
                            <h3 class="card-title fw-bold mb-1">{{ $plan['label'] }}</h3>
                            <p class="small text-muted mb-0 text-uppercase">{{ strtoupper($plan['code']) }}</p>
                        </div>
                        <span class="badge bg-light text-dark">{{ trans_choice('{1} :count jour d’essai|[2,*] :count jours d’essai', $plan['trial_days'], ['count' => $plan['trial_days']]) }}</span>
                    </div>
                    <form action="{{ route('admin.subscriptions.plans.update', $plan['code']) }}" method="POST">
                        @csrf
                        @method('PATCH')
                        <div class="card-body">
                            <div class="mb-3">
                                <label class="form-label fw-semibold" for="label-{{ $plan['code'] }}">{{ __('Nom affiché') }}</label>
                                <input
                                    id="label-{{ $plan['code'] }}"
                                    type="text"
                                    name="label"
                                    class="form-control @error('label') is-invalid @enderror"
                                    value="{{ old('label', $plan['label']) }}"
                                >
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold" for="summary-{{ $plan['code'] }}">{{ __('Résumé client') }}</label>
                                <textarea
                                    id="summary-{{ $plan['code'] }}"
                                    name="summary"
                                    rows="3"
                                    class="form-control @error('summary') is-invalid @enderror"
                                >{{ old('summary', $plan['summary']) }}</textarea>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold" for="trial-{{ $plan['code'] }}">{{ __('Jours d’essai') }}</label>
                                <input
                                    id="trial-{{ $plan['code'] }}"
                                    type="number"
                                    min="0"
                                    max="365"
                                    name="trial_days"
                                    class="form-control @error('trial_days') is-invalid @enderror"
                                    value="{{ old('trial_days', $plan['trial_days']) }}"
                                >
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold" for="included-{{ $plan['code'] }}">{{ __('Avantages inclus') }}</label>
                                <textarea
                                    id="included-{{ $plan['code'] }}"
                                    name="included_benefits_text"
                                    rows="5"
                                    class="form-control @error('included_benefits_text') is-invalid @enderror"
                                >{{ old('included_benefits_text', $plan['included_benefits_text']) }}</textarea>
                                <p class="small text-muted mt-2 mb-0">{{ __('Une ligne = un avantage visible sur la carte du client.') }}</p>
                            </div>

                            <div class="border rounded-3 p-3 bg-light-subtle">
                                <p class="fw-semibold mb-3">{{ __('Bonus de parrainage mesurables') }}</p>

                                <div class="mb-3">
                                    <label class="form-label fw-semibold" for="reward-plan-{{ $plan['code'] }}">{{ __('Formule bonus temporaire') }}</label>
                                    <select
                                        id="reward-plan-{{ $plan['code'] }}"
                                        name="referral_plan_code"
                                        class="form-select @error('referral_plan_code') is-invalid @enderror"
                                    >
                                        <option value="">{{ __('Aucune') }}</option>
                                        @foreach($planOptions as $code => $label)
                                            <option value="{{ $code }}" @selected(old('referral_plan_code', $plan['referral_plan_code']) === $code)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label fw-semibold" for="reward-plan-days-{{ $plan['code'] }}">{{ __('Jours de formule bonus') }}</label>
                                        <input
                                            id="reward-plan-days-{{ $plan['code'] }}"
                                            type="number"
                                            min="0"
                                            max="365"
                                            name="referral_plan_days"
                                            class="form-control @error('referral_plan_days') is-invalid @enderror"
                                            value="{{ old('referral_plan_days', $plan['referral_plan_days']) }}"
                                        >
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label fw-semibold" for="reward-support-days-{{ $plan['code'] }}">{{ __('Jours de support prioritaire') }}</label>
                                        <input
                                            id="reward-support-days-{{ $plan['code'] }}"
                                            type="number"
                                            min="0"
                                            max="365"
                                            name="referral_support_priority_days"
                                            class="form-control @error('referral_support_priority_days') is-invalid @enderror"
                                            value="{{ old('referral_support_priority_days', $plan['referral_support_priority_days']) }}"
                                        >
                                    </div>
                                </div>

                                <p class="small text-muted mt-3 mb-0">{{ __('Ces bonus sont attribués automatiquement au parrain quand le parrainage est validé par le back-office.') }}</p>
                            </div>
                        </div>
                        <div class="card-footer bg-white">
                            <button type="submit" class="btn btn-primary fw-semibold">{{ __('Enregistrer la formule') }}</button>
                        </div>
                    </form>
                </div>
            </div>
        @endforeach
    </div>

    <div class="card shadow-sm">
        <div class="card-header autosur-section-head d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3">
            <div>
                <h3 class="card-title fw-bold mb-1">{{ __('Clients et formules actives') }}</h3>
                <p class="small text-muted mb-0">{{ __('Affectez une formule, puis décidez si l’essai applicable doit être relancé.') }}</p>
            </div>

            <form action="{{ route('admin.subscriptions.index') }}" method="GET" class="d-flex gap-2">
                <input
                    type="text"
                    name="search"
                    class="form-control"
                    value="{{ request('search') }}"
                    placeholder="{{ __('Rechercher un client') }}"
                >
                <button type="submit" class="btn btn-outline-secondary">{{ __('Filtrer') }}</button>
            </form>
        </div>

        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>{{ __('Client') }}</th>
                            <th>{{ __('Formule actuelle') }}</th>
                            <th>{{ __('Avantages gagnés') }}</th>
                            <th>{{ __('Modifier') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($clients as $client)
                            @php
                                $subscription = $client->activeSubscription;
                                $currentPlan = $subscription?->plan ?? 'starter';
                                $earnedRewards = is_array($subscription?->metadata['earned_rewards'] ?? null)
                                    ? count($subscription->metadata['earned_rewards'])
                                    : 0;
                            @endphp
                            <tr>
                                <td>
                                    <strong>{{ $client->name }}</strong><br>
                                    <small class="text-muted">{{ $client->email }}</small>
                                </td>
                                <td>
                                    <div class="fw-semibold">{{ $planOptions[$currentPlan] ?? strtoupper($currentPlan) }}</div>
                                    <small class="text-muted">
                                        {{ $subscription?->status ? __('Statut : :status', ['status' => $subscription->status]) : __('Aucune formule active') }}
                                    </small>
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark">{{ trans_choice('{1} :count avantage gagné|[2,*] :count avantages gagnés', $earnedRewards, ['count' => $earnedRewards]) }}</span>
                                </td>
                                <td>
                                    <form action="{{ route('admin.subscriptions.clients.update', $client) }}" method="POST" class="row g-2 align-items-center">
                                        @csrf
                                        @method('PATCH')
                                        <div class="col-lg-5">
                                            <select name="plan" class="form-select">
                                                @foreach($planOptions as $code => $label)
                                                    <option value="{{ $code }}" @selected($currentPlan === $code)>{{ $label }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-lg-4">
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" value="1" name="apply_trial_rules" id="trial-{{ $client->id }}">
                                                <label class="form-check-label small" for="trial-{{ $client->id }}">
                                                    {{ __('Relancer l’essai') }}
                                                </label>
                                            </div>
                                        </div>
                                        <div class="col-lg-3">
                                            <button type="submit" class="btn btn-primary btn-sm w-100">{{ __('Appliquer') }}</button>
                                        </div>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center py-5 text-muted">{{ __('Aucun client trouvé.') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        @if($clients->hasPages())
            <div class="card-footer bg-white">
                {{ $clients->links() }}
            </div>
        @endif
    </div>
@endsection
