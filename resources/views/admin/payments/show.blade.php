@extends('layouts.admin')

@php
    $reference = $payment->transaction_ref ?: ($payment->reference ?: 'PAY-'.$payment->id);
    $fullyRefunded = $payment->status === 'refunded' || $payment->isRefunded();
    $status = $fullyRefunded ? 'refunded' : ($payment->status === 'completed' ? 'approved' : $payment->status);
    $canReconcile = auth()->user()->can('reconcileRefund', $payment);
    $canRecordRefund = $canReconcile && $payment->canReconcilePartialRefund();
    $latestRefund = $refundHistory->first();
    $showBalances = $fullyRefunded || $canRecordRefund || $latestRefund !== null;
    $showReconciliation = $canReconcile && ($canRecordRefund || $latestRefund
        || $errors->hasAny(['refunded_amount', 'refund_evidence', 'refund_revision']));
    $refundedTotal = $fullyRefunded ? $payment->amount : ($latestRefund?->refunded_amount ?? 0);
    $netAmount = $fullyRefunded ? 0 : (int) $payment->amount - $refundedTotal;

    $currency = $payment->currency === 'XOF' ? 'FCFA' : $payment->currency;
    $formatAmount = static function (int|float|string $amount) use ($currency): string {
        $value = (float) $amount;

        return number_format($value, $value === floor($value) ? 0 : 2, ',', ' ').' '.$currency;
    };
    $gateway = $payment->gateway === 'fedapay'
        ? 'FedaPay'
        : \Illuminate\Support\Str::headline($payment->gateway ?? '');
    $environment = match ($payment->gateway_environment) {
        'live' => __('Production'),
        'sandbox' => __('Mode test'),
        default => null,
    };
    $method = $payment->paymentMethodLabel();
    $client = $payment->user;
    $reminder = $payment->reminder;
    $timezone = config('libertas.timezone_display');
    $createdAt = $payment->created_at?->timezone($timezone);
    $paidAt = $payment->paid_at?->timezone($timezone);
    $refundedAt = $payment->refunded_at?->timezone($timezone);
@endphp

@section('header', __('Paiement :reference', ['reference' => $reference]))

@section('breadcrumb')
    <x-breadcrumb :items="[
        ['label' => __('Paiements'), 'url' => route('admin.payments.index')],
        ['label' => __('Détails du paiement')],
    ]" />
@endsection

@section('page-actions')
    <x-ui.badge :status="$status" />
    @if($canRefund && $payment->isPaid() && !$fullyRefunded)
        @can('update', $payment)
            <form method="POST" action="{{ route('admin.payments.refund', $payment) }}">
                @csrf
                <button type="submit" class="btn btn-outline-danger">{{ __('Rembourser') }}</button>
            </form>
        @endcan
    @endif
@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/admin-payment-record.css') }}?v={{ filemtime(public_path('assets/css/admin-payment-record.css')) }}">
@endpush

@push('scripts')
    <script src="{{ asset('assets/js/admin-payment-record.js') }}?v={{ filemtime(public_path('assets/js/admin-payment-record.js')) }}" defer></script>
@endpush

@section('content')
    <div class="payment-record">
        @if(session('success'))
            <x-ui.flash class="mb-3" type="success" :message="session('success')" />
        @endif
        @if(session('error'))
            <x-ui.flash class="mb-3" type="error" :message="session('error')" />
        @endif

        <section class="admin-card payment-summary" aria-label="{{ __('Résumé de la transaction') }}">
            <dl @class(['payment-totals', 'payment-totals-with-refunds' => $showBalances])>
                <div>
                    <dt>{{ __('Montant du paiement') }}</dt>
                    <dd>{{ $formatAmount($payment->amount) }}</dd>
                </div>
                @if($showBalances)
                    <div>
                        <dt>{{ __('payment_refunds.recorded') }}</dt>
                        <dd>{{ $formatAmount($refundedTotal) }}</dd>
                    </div>
                    <div class="payment-net">
                        <dt>{{ __('payment_refunds.net') }}</dt>
                        <dd>{{ $formatAmount($netAmount) }}</dd>
                    </div>
                @endif
            </dl>

            @if($gateway || $environment || $payment->gateway_transaction_id)
                <div class="payment-reference-bar">
                    @if($gateway || $environment)
                        <div class="payment-provider">
                            <span class="admin-record-icon"><i class="bi bi-credit-card" aria-hidden="true"></i></span>
                            <div>
                                @if($gateway)<strong>{{ $gateway }}</strong>@endif
                                @if($environment)<small>{{ $environment }}</small>@endif
                            </div>
                        </div>
                    @endif
                    @if($payment->gateway_transaction_id)
                        <div class="payment-reference" data-payment-reference>
                            <span>{{ __('Identifiant de transaction') }}</span>
                            <div>
                                <code data-payment-reference-value>{{ $payment->gateway_transaction_id }}</code>
                                <button type="button" class="btn btn-sm btn-outline-secondary" hidden data-payment-copy
                                        aria-label="{{ __('Copier l’identifiant de transaction') }}"
                                        data-copied="{{ __('Copié') }}"
                                        data-copy-error="{{ __('Copie impossible. Sélectionnez l’identifiant.') }}">
                                    <i class="bi bi-copy" aria-hidden="true"></i> {{ __('Copier') }}
                                </button>
                            </div>
                            <small class="payment-copy-status" role="status" data-payment-copy-status></small>
                        </div>
                    @endif
                </div>
            @endif
        </section>

        @if($showReconciliation)
            @include('admin.payments.refund-reconciliation')
        @endif

        <section class="admin-card payment-record-panel" aria-labelledby="payment-details-title">
            <h2 id="payment-details-title" class="payment-record-heading">
                <span class="admin-record-icon"><i class="bi bi-receipt" aria-hidden="true"></i></span>
                {{ __('Détails de la transaction') }}
            </h2>
            <dl class="payment-facts">
                <div>
                    <dt>{{ __('Client') }}</dt>
                    <dd>
                        @if($client && auth()->user()->can('viewClient', $client))
                            <a href="{{ route('admin.clients.show', $client) }}">{{ $client->name }}</a>
                        @else
                            {{ $client?->name ?? __('Indisponible') }}
                        @endif
                    </dd>
                    @if($client?->email)
                        <dd class="payment-fact-note"><a href="mailto:{{ $client->email }}">{{ $client->email }}</a></dd>
                    @endif
                </div>
                @if($method)
                    <div>
                        <dt>{{ __('Moyen de paiement') }}</dt>
                        <dd>{{ $method }}</dd>
                    </div>
                @endif
                @if($serviceRequest && auth()->user()->can('view', $serviceRequest))
                    <div>
                        <dt>{{ __('Prestation') }}</dt>
                        <dd>
                            <a href="{{ route('admin.requests.show', $serviceRequest) }}">{{ $serviceRequest->referenceNumber() }}</a>
                        </dd>
                        <dd class="payment-fact-note"><x-request.type-label :type="$serviceRequest->type_prestation" /></dd>
                    </div>
                @endif
                @foreach([
                    [__('Créé le'), $createdAt],
                    [__('Payé le'), $paidAt],
                    [__('Remboursé le'), $refundedAt],
                ] as [$label, $date])
                    @if($date)
                        <div>
                            <dt>{{ $label }}</dt>
                            <dd><time datetime="{{ $date->toIso8601String() }}">{{ $date->format('d/m/Y H:i') }}</time></dd>
                        </div>
                    @endif
                @endforeach
                @if($payment->description)
                    <div class="payment-fact-full">
                        <dt>{{ __('Description') }}</dt>
                        <dd>{{ $payment->description }}</dd>
                    </div>
                @endif
            </dl>

            @if($reminder)
                <details class="payment-disclosure">
                    <summary>{{ __('Rappel associé') }}</summary>
                    <dl class="payment-facts">
                        @php
                            $reminderType = match ($reminder->type) {
                                'expiry_warning_30d' => __('J-30'),
                                'expiry_warning_7d' => __('J-7'),
                                'expiry_warning_1d' => __('J-1'),
                                'expiry_today' => __('Jour J'),
                                'expiry_overdue_3d' => __('Relance J+3'),
                                default => \Illuminate\Support\Str::headline($reminder->type),
                            };
                        @endphp
                        <div>
                            <dt>{{ __('Type de rappel') }}</dt>
                            <dd>{{ $reminderType }}</dd>
                        </div>
                        @if($reminder->due_date)
                            <div>
                                <dt>{{ __('Date du rappel') }}</dt>
                                <dd><time datetime="{{ $reminder->due_date->toDateString() }}">{{ $reminder->due_date->format('d/m/Y') }}</time></dd>
                            </div>
                        @endif
                        @if($reminder->vehicle)
                            <div>
                                <dt>{{ __('Véhicule') }}</dt>
                                <dd><a href="{{ route('admin.vehicles.show', $reminder->vehicle) }}">{{ $reminder->vehicle->immatriculation }}</a></dd>
                            </div>
                        @endif
                        @if($reminder->document)
                            <div>
                                <dt>{{ __('Document') }}</dt>
                                <dd>
                                    <a href="{{ route('admin.documents.show', $reminder->document) }}" target="_blank" rel="noopener">
                                        {{ $reminder->document->title ?: $reminder->document->vehicleDocumentLabel() }}
                                    </a>
                                </dd>
                            </div>
                        @endif
                    </dl>
                </details>
            @endif
        </section>
    </div>
@endsection
