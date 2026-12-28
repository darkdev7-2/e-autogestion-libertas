@extends('layouts.client')

@section('header', __('client_payments.title'))

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/client-payments.css') }}?v={{ filemtime(public_path('assets/css/client-payments.css')) }}">
@endpush

@section('content')
    <section class="client-payment-page client-payment-panel" aria-labelledby="payment-history-heading">
        <header class="client-payment-history-header">
            <div>
                <h2 id="payment-history-heading">{{ __('client_payments.history') }}</h2>
                <p class="client-payment-meta">{{ trans_choice('client_payments.count', $payments->total()) }}</p>
            </div>
            <a href="{{ route('client.payments.create') }}" class="btn btn-primary client-payment-action">
                <i class="bi bi-plus-lg" aria-hidden="true"></i>
                {{ __('client_payments.new') }}
            </a>
        </header>

        <nav class="client-payment-filters" aria-label="{{ __('client_payments.filter_label') }}">
            <a href="{{ route('client.payments.index') }}" @if ($status === null) aria-current="true" @endif>
                {{ __('client_payments.all') }}
            </a>
            @foreach ($statuses as $value)
                <a href="{{ route('client.payments.index', ['status' => $value]) }}" @if ($status === $value) aria-current="true" @endif>
                    {{ __("client_payments.filters.$value") }}
                </a>
            @endforeach
        </nav>

        @if ($payments->isEmpty())
            <div class="client-payment-empty">
                <i class="bi bi-receipt" aria-hidden="true"></i>
                <h3>{{ __($status === null ? 'client_payments.empty' : 'client_payments.empty_filter') }}</h3>
                @if ($status === null)
                    <p class="client-payment-meta">{{ __('client_payments.empty_description') }}</p>
                @else
                    <a href="{{ route('client.payments.index') }}">{{ __('client_payments.clear_filter') }}</a>
                @endif
            </div>
        @else
            <ul class="client-payment-ledger" id="payment-history-items">
                @foreach ($payments as $payment)
                    @php
                        $reference = $payment->transaction_ref ?: ($payment->reference ?: 'PAY-'.$payment->id);
                        $date = $payment->created_at?->timezone('Africa/Porto-Novo');
                        $amount = (float) $payment->amount;
                        $currency = $payment->currency === 'XOF' ? 'FCFA' : $payment->currency;
                        $method = $payment->isPaid() || $payment->status === 'refunded' ? $payment->paymentMethodLabel() : null;
                    @endphp
                    <li class="client-payment-row">
                        <span class="client-payment-icon" aria-hidden="true">
                            <i class="bi bi-receipt"></i>
                        </span>
                        <div class="client-payment-transaction">
                            <h3>{{ $payment->description ?: __('Paiement') }}</h3>
                            <div class="client-payment-meta client-payment-reference">
                                <span>{{ $reference }}</span>
                                @if ($date)
                                    <time datetime="{{ $date->toAtomString() }}">{{ $date->format('d/m/Y H:i') }}</time>
                                @endif
                            </div>
                        </div>
                        <div class="client-payment-amount">
                            <strong>{{ number_format($amount, floor($amount) === $amount ? 0 : 2, ',', ' ') }} <small>{{ $currency }}</small></strong>
                            @if ($method)
                                <span class="client-payment-meta">{{ $method }}</span>
                            @endif
                        </div>
                        <div class="client-payment-status">
                            <x-ui.badge :status="$payment->status"
                                :label="in_array($payment->status, $statuses, true) ? __('client_payments.status.' . $payment->status) : null" />
                        </div>
                        <a href="{{ route('client.payments.show', $payment) }}" class="client-payment-details"
                            aria-label="{{ __('client_payments.details_for', ['reference' => $reference]) }}">
                            <span>{{ __('client_payments.details') }}</span> <i class="bi bi-arrow-right" aria-hidden="true"></i>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif

        @if ($payments->hasPages())
            <div class="client-payment-pagination">{{ $payments->links() }}</div>
        @endif
    </section>
@endsection
