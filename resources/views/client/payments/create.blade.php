@extends('layouts.client')

@section('header', __($serviceRequest ? 'client_payments.pay_quote' : 'client_payments.new'))

@section('breadcrumb')
    <x-breadcrumb :items="[
        ['label' => __('client_payments.title'), 'url' => route('client.payments.index')],
        ['label' => __($serviceRequest ? 'client_payments.pay_quote' : 'client_payments.new')],
    ]" />
@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/client-payments.css') }}?v={{ filemtime(public_path('assets/css/client-payments.css')) }}">
@endpush

@section('content')
    <form method="POST" action="{{ route('client.payments.store') }}" class="client-payment-page client-payment-form">
        @csrf
        @if ($serviceRequest)
            <input type="hidden" name="service_request_id" value="{{ $serviceRequest->id }}">
        @endif

        @unless ($fedapayAvailable)
            <p class="alert alert-warning client-payment-notice" role="status">{{ __('Le paiement en ligne est momentanément indisponible.') }}</p>
        @endunless
        @foreach (['payment', 'service_request_id', 'gateway', 'currency', 'callback_url', 'cancel_url'] as $field)
            @error($field)
                <p class="alert alert-danger client-payment-notice" role="alert">{{ $message }}</p>
            @enderror
        @endforeach

        <section class="client-payment-panel client-payment-fields" aria-labelledby="payment-information-heading">
            @if ($serviceRequest)
                <h2 id="payment-information-heading">{{ __('Paiement du devis :reference', ['reference' => $serviceRequest->referenceNumber()]) }}</h2>
                <div class="client-payment-quote">
                    <x-request.quote-breakdown :service-request="$serviceRequest" />
                </div>
            @else
                <h2 id="payment-information-heading">{{ __('client_payments.payment_details') }}</h2>
                <div class="client-payment-amount-field">
                    <label for="amount" class="form-label">{{ __('client_payments.amount') }}</label>
                    <div class="client-payment-amount-input">
                        <input id="amount" name="amount" type="number" inputmode="numeric" min="1" max="99999999" step="1"
                            value="{{ old('amount') }}" placeholder="0" required
                            @class(['form-control', 'is-invalid' => $errors->has('amount')])
                            aria-describedby="payment-currency{{ $errors->has('amount') ? ' payment-amount-error' : '' }}"
                            @error('amount') aria-invalid="true" @enderror>
                        <span id="payment-currency">FCFA</span>
                    </div>
                    @error('amount')
                        <p class="invalid-feedback d-block" id="payment-amount-error">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="description" class="form-label">{{ __('client_payments.description') }}</label>
                    <input id="description" name="description" type="text" value="{{ old('description') }}" maxlength="255" required
                        placeholder="{{ __('client_payments.description_example') }}"
                        @class(['form-control', 'is-invalid' => $errors->has('description')])
                        @error('description') aria-invalid="true" aria-describedby="payment-description-error" @enderror>
                    @error('description')
                        <p class="invalid-feedback d-block" id="payment-description-error">{{ $message }}</p>
                    @enderror
                </div>

                @if ($reminders->isNotEmpty() || $errors->has('reminder_id'))
                    <div>
                        <label for="reminder_id" class="form-label">{{ __('client_payments.reminder') }}</label>
                        <select id="reminder_id" name="reminder_id" @class(['form-select', 'is-invalid' => $errors->has('reminder_id')])
                            @error('reminder_id') aria-invalid="true" aria-describedby="payment-reminder-error" @enderror>
                            <option value="">{{ __('client_payments.no_reminder') }}</option>
                            @foreach ($reminders as $reminder)
                                <option value="{{ $reminder->id }}" @selected((int) old('reminder_id', $selectedReminderId) === $reminder->id)>
                                    {{ $reminder->document?->title ?: __(\Illuminate\Support\Str::headline($reminder->document?->type ?? $reminder->type)) }}
                                    @if ($reminder->vehicle) · {{ $reminder->vehicle->immatriculation }} @endif
                                    · {{ $reminder->due_date->format('d/m/y') }}
                                </option>
                            @endforeach
                        </select>
                        @error('reminder_id')
                            <p class="invalid-feedback d-block" id="payment-reminder-error">{{ $message }}</p>
                        @enderror
                    </div>
                @endif
            @endif
        </section>

        <section class="client-payment-panel client-payment-checkout" aria-labelledby="payment-checkout-heading">
            <span class="client-payment-icon" aria-hidden="true"><i class="bi bi-shield-lock"></i></span>
            <div>
                <h2 id="payment-checkout-heading">{{ __('client_payments.checkout') }}</h2>
                <p>{{ __('client_payments.checkout_description') }}</p>
            </div>
            <div class="client-payment-checkout-actions">
                <button type="submit" class="btn btn-primary client-payment-action" @disabled(!$fedapayAvailable)>
                    {{ __('Continuer vers FedaPay') }}
                    <i class="bi bi-arrow-right" aria-hidden="true"></i>
                </button>
                <a href="{{ $serviceRequest ? route('client.requests.show', $serviceRequest) : route('client.payments.index') }}">
                    {{ $serviceRequest ? __('Retour au devis') : __('Annuler') }}
                </a>
            </div>
        </section>
    </form>
@endsection
