@extends('layouts.client')

@section('header', __('client_payments.record'))

@section('breadcrumb')
    <x-breadcrumb :items="[
        ['label' => __('client_payments.title'), 'url' => route('client.payments.index')],
        ['label' => __('client_payments.details')],
    ]" />
@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/client-payments.css') }}?v={{ filemtime(public_path('assets/css/client-payments.css')) }}">
@endpush

@section('content')
    @php
        $reference = $payment->transaction_ref ?: ($payment->reference ?: 'PAY-'.$payment->id);
        $amount = (float) $payment->amount;
        $currency = $payment->currency === 'XOF' ? 'FCFA' : $payment->currency;
        $provider = $payment->gateway ?: $payment->provider;
        $method = $payment->isPaid() || $payment->status === 'refunded' ? $payment->paymentMethodLabel() : null;
        $dates = [
            'initiated_at' => $payment->created_at,
            'confirmed_at' => $payment->paid_at,
            'refunded_at' => $payment->refunded_at,
        ];
    @endphp

    <article class="client-payment-page client-payment-panel client-payment-record" aria-labelledby="payment-record-title">
        <header class="client-payment-record-summary">
            <div class="client-payment-record-purpose">
                <span class="client-payment-icon" aria-hidden="true"><i class="bi bi-receipt"></i></span>
                <div>
                    <h2 id="payment-record-title">{{ $payment->description ?: __('Paiement') }}</h2>
                    <p class="client-payment-meta client-payment-record-reference">
                        <span class="visually-hidden">{{ __('client_payments.auto_reference') }}</span>
                        {{ $reference }}
                    </p>
                </div>
            </div>
            <div class="client-payment-record-total">
                <div class="client-payment-record-figure">
                    <span class="visually-hidden">{{ __('client_payments.amount') }}</span>
                    <strong>{{ number_format($amount, floor($amount) === $amount ? 0 : 2, ',', ' ') }} <small>{{ $currency }}</small></strong>
                </div>
                <x-ui.badge :status="$payment->status" :label="__('client_payments.status')[$payment->status] ?? null" />
                @if ($method)
                    <p class="client-payment-record-method">
                        <span class="visually-hidden">{{ __('client_payments.method') }}</span>
                        {{ $method }}
                    </p>
                @endif
            </div>
        </header>

        <div @class(['client-payment-record-sections', 'client-payment-record-sections--related' => $linkedQuote || $linkedReminder])>
            <section class="client-payment-record-main" aria-labelledby="payment-transaction-heading">
                <h3 id="payment-transaction-heading">{{ __('client_payments.transaction') }}</h3>
                <dl class="client-payment-facts">
                    @foreach ($dates as $label => $date)
                        @if ($date)
                            <div>
                                <dt>{{ __('client_payments.' . $label) }}</dt>
                                <dd>
                                    <time datetime="{{ $date->toAtomString() }}">{{ $date->timezone('Africa/Porto-Novo')->format('d/m/Y H:i') }}</time>
                                </dd>
                            </div>
                        @endif
                    @endforeach
                    @if ($provider)
                        <div>
                            <dt>{{ __('client_payments.provider') }}</dt>
                            <dd>{{ strtolower($provider) === 'fedapay' ? 'FedaPay' : \Illuminate\Support\Str::headline($provider) }}</dd>
                        </div>
                    @endif
                    @if ($payment->gateway_transaction_id)
                        <div>
                            <dt>{{ __('client_payments.provider_reference') }}</dt>
                            <dd>{{ $payment->gateway_transaction_id }}</dd>
                        </div>
                    @endif
                </dl>
            </section>

            @if ($linkedQuote || $linkedReminder)
                <div class="client-payment-record-related">
                    @if ($linkedQuote)
                        <section aria-labelledby="payment-quote-heading">
                            <h3 id="payment-quote-heading">{{ __('client_payments.linked_quote') }}</h3>
                            <p>{{ $linkedQuote->referenceNumber() }}</p>
                            <a href="{{ route('client.requests.show', $linkedQuote) }}" class="client-payment-record-link">
                                {{ __('client_payments.view_quote') }} <i class="bi bi-arrow-right" aria-hidden="true"></i>
                            </a>
                        </section>
                    @endif
                    @if ($linkedReminder)
                        <section aria-labelledby="payment-reminder-heading">
                            <h3 id="payment-reminder-heading">{{ __('client_payments.reminder') }}</h3>
                            <dl class="client-payment-facts">
                                <div>
                                    <dt>{{ $linkedReminder->document?->title ? __('Document') : __('Type') }}</dt>
                                    <dd>{{ $linkedReminder->document?->title ?: __(\Illuminate\Support\Str::headline($linkedReminder->document?->type ?? $linkedReminder->type)) }}</dd>
                                </div>
                                <div>
                                    <dt>{{ __('Véhicule') }}</dt>
                                    <dd>{{ $linkedReminder->vehicle->immatriculation }}</dd>
                                </div>
                                @if ($linkedReminder->due_date)
                                    <div>
                                        <dt>{{ __('Échéance') }}</dt>
                                        <dd>
                                            <time datetime="{{ $linkedReminder->due_date->toDateString() }}">{{ $linkedReminder->due_date->format('d/m/Y') }}</time>
                                        </dd>
                                    </div>
                                @endif
                            </dl>
                        </section>
                    @endif
                </div>
            @endif
        </div>

        <footer class="client-payment-record-actions">
            <a href="{{ route('client.payments.index') }}" class="client-payment-record-link">
                <i class="bi bi-arrow-left" aria-hidden="true"></i> {{ __('client_payments.back') }}
            </a>
            <a href="{{ route('client.payments.create') }}" class="btn btn-outline-primary client-payment-action">
                <i class="bi bi-plus-lg" aria-hidden="true"></i> {{ __('client_payments.new') }}
            </a>
        </footer>
    </article>
@endsection
