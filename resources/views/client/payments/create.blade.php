@extends('layouts.client')

@section('header', __('Initier un paiement'))

@section('breadcrumb')
    <x-breadcrumb :items="[
        ['label' => __('Mes paiements'), 'url' => route('client.payments.index')],
        ['label' => __('Initier un paiement')],
    ]" />
@endsection

@section('content')
    @php
        $selectedReminder = $selectedReminderId ? $reminders->firstWhere('id', $selectedReminderId) : null;
    @endphp

    <div class="card autosur-toolbar-card border-0 shadow-sm mb-4">
        <div class="card-body d-flex flex-wrap align-items-center gap-3">
            <div class="flex-grow-1">
                <p class="text-uppercase small fw-bold text-primary mb-1">{{ __('Paiement sécurisé') }}</p>
                <h5 class="fw-bold text-dark mb-1">{{ __('Préparez votre règlement avant redirection vers la passerelle') }}</h5>
                <p class="text-muted mb-0">{{ __('Choisissez le montant, le moyen de paiement FedaPay et, si besoin, le rappel qui motive ce paiement.') }}</p>
            </div>
            <div class="ms-auto flex-shrink-0">
                <a href="{{ route('client.payments.index') }}" class="btn btn-outline-secondary fw-bold">
                    <i class="bi bi-arrow-left me-1"></i>{{ __('Retour aux paiements') }}
                </a>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3">
            <div class="small-box text-bg-primary autosur-small-box h-100">
                <div class="inner">
                    <h3>{{ count($paymentMethods) }}</h3>
                    <p>{{ __('Moyens de paiement disponibles') }}</p>
                </div>
                <div class="small-box-icon"><i class="bi bi-credit-card-2-front"></i></div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="small-box text-bg-warning autosur-small-box h-100">
                <div class="inner">
                    <h3>{{ $reminders->count() }}</h3>
                    <p>{{ __('Rappels payables') }}</p>
                </div>
                <div class="small-box-icon"><i class="bi bi-bell"></i></div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="info-box autosur-info-box h-100">
                <span class="info-box-icon text-bg-dark shadow-sm">
                    <i class="bi bi-cash-coin"></i>
                </span>
                <div class="info-box-content">
                    <span class="info-box-text">{{ __('Devise') }}</span>
                    <span class="info-box-number">XOF</span>
                    <span class="text-muted small">{{ __('Tous les paiements web sont en XOF.') }}</span>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="info-box autosur-info-box h-100">
                <span class="info-box-icon text-bg-success shadow-sm">
                    <i class="bi bi-shield-check"></i>
                </span>
                <div class="info-box-content">
                    <span class="info-box-text">{{ __('Rappel ciblé') }}</span>
                    <span class="info-box-number fs-6">{{ $selectedReminder ? __('Oui') : __('Optionnel') }}</span>
                    <span class="text-muted small">{{ $selectedReminder?->due_date?->format('d/m/Y') ?? __('Sélection à la demande') }}</span>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4 justify-content-center">
        <div class="col-xl-8">
            <div class="card content-card mb-4">
                <div class="card-header autosur-section-head d-flex align-items-center justify-content-between">
                    <h3 class="card-title fw-bold mb-0">
                        <i class="bi bi-credit-card-fill me-2"></i>{{ __('Initier un paiement') }}
                    </h3>
                    <span class="badge text-bg-light text-dark border">{{ __('Étape 1 sur 2') }}</span>
                </div>
                <form method="POST" action="{{ route('client.payments.store') }}">
                    @csrf

                    <div class="card-body">
                        @if($errors->has('payment'))
                            <div class="alert alert-danger d-flex align-items-center gap-2 mb-4">
                                <i class="bi bi-exclamation-triangle-fill flex-shrink-0"></i>
                                <span>{{ $errors->first('payment') }}</span>
                            </div>
                        @endif

                        <div class="mb-3">
                            <label for="description" class="form-label fw-bold">{{ __('Description') }}</label>
                            <input id="description" type="text" name="description" value="{{ old('description') }}"
                                   class="form-control {{ $errors->has('description') ? 'is-invalid' : '' }}"
                                   placeholder="{{ __('Ex : Renouvellement assurance NSIA') }}">
                            @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label for="amount" class="form-label fw-bold">
                                    {{ __('Montant (XOF)') }} <span class="text-danger">*</span>
                                </label>
                                <input id="amount" type="number" min="1" step="1" name="amount"
                                       value="{{ old('amount') }}" required
                                       class="form-control {{ $errors->has('amount') ? 'is-invalid' : '' }}"
                                       placeholder="15000">
                                @error('amount')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-md-6">
                                <label for="gateway" class="form-label fw-bold">
                                    {{ __('Moyen de paiement') }} <span class="text-danger">*</span>
                                </label>
                                <select id="payment_method" name="payment_method" required
                                        class="form-select {{ $errors->has('payment_method') ? 'is-invalid' : '' }}">
                                    @foreach($paymentMethods as $method)
                                        <option value="{{ $method['value'] }}"
                                                @selected(old('payment_method', 'card') === $method['value'])>
                                            {{ $method['label'] }}
                                        </option>
                                    @endforeach
                                </select>
                                <input type="hidden" name="gateway" value="fedapay">
                                <small class="text-muted d-block mt-2">{{ __('FedaPay gère ici uniquement MTN Mobile Money, Moov Money et la carte bancaire.') }}</small>
                                @error('payment_method')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>

                        <div class="mb-0">
                            <label for="reminder_id" class="form-label fw-bold">{{ __('Rappel associé') }}</label>
                            <select id="reminder_id" name="reminder_id"
                                    class="form-select {{ $errors->has('reminder_id') ? 'is-invalid' : '' }}">
                                <option value="">{{ __('Aucun rappel sélectionné') }}</option>
                                @foreach($reminders as $reminder)
                                    <option value="{{ $reminder->id }}"
                                            @selected((int) old('reminder_id', $selectedReminderId) === $reminder->id)>
                                        {{ $reminder->document->title ?? ucfirst(str_replace('_', ' ', $reminder->document->type ?? $reminder->type)) }}
                                        — {{ $reminder->due_date->format('d/m/Y') }}
                                        @if($reminder->vehicle) — {{ $reminder->vehicle->immatriculation }} @endif
                                    </option>
                                @endforeach
                            </select>
                            @error('reminder_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                        </div>
                    </div>

                    <div class="card-footer d-flex justify-content-end gap-2 bg-light">
                        <a href="{{ route('client.payments.index') }}" class="btn btn-secondary">{{ __('Annuler') }}</a>
                        <button type="submit" class="btn btn-primary fw-bold">
                            {{ __('Continuer vers la passerelle') }} <i class="bi bi-arrow-right-short ms-1"></i>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <div class="col-xl-4">
            <div class="card content-card">
                <div class="card-header">
                    <h6 class="card-title fw-bold mb-0">{{ __('Avant de continuer') }}</h6>
                </div>
                <div class="card-body">
                    <div class="info-box autosur-info-box mb-3">
                        <span class="info-box-icon text-bg-primary shadow-sm">
                            <i class="bi bi-lock"></i>
                        </span>
                        <div class="info-box-content">
                            <span class="info-box-text">{{ __('Sécurité') }}</span>
                            <span class="text-muted small">{{ __('Le paiement se termine sur la page sécurisée du prestataire choisi.') }}</span>
                        </div>
                    </div>

                    @if($selectedReminder)
                        <div class="alert alert-warning mb-3">
                            <h6 class="fw-bold mb-2">{{ __('Rappel préselectionné') }}</h6>
                            <p class="small mb-1">{{ $selectedReminder->document->title ?? ucfirst(str_replace('_', ' ', $selectedReminder->document->type ?? $selectedReminder->type)) }}</p>
                            <p class="small text-muted mb-0">
                                {{ __('Échéance') }} : {{ $selectedReminder->due_date->format('d/m/Y') }}
                                @if($selectedReminder->vehicle)
                                    · {{ strtoupper($selectedReminder->vehicle->immatriculation) }}
                                @endif
                            </p>
                        </div>
                    @endif

                    <ul class="list-group list-group-flush autosur-list-stat">
                        <li class="list-group-item px-0 d-flex justify-content-between">
                            <span class="text-muted small">{{ __('Description claire') }}</span>
                            <span class="fw-semibold small">{{ __('Recommandé') }}</span>
                        </li>
                        <li class="list-group-item px-0 d-flex justify-content-between">
                            <span class="text-muted small">{{ __('Montant exact') }}</span>
                            <span class="fw-semibold small">{{ __('Obligatoire') }}</span>
                        </li>
                        <li class="list-group-item px-0 d-flex justify-content-between">
                            <span class="text-muted small">{{ __('Rappel lié') }}</span>
                            <span class="fw-semibold small">{{ __('Optionnel') }}</span>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
@endsection
