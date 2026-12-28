@php
    $staleRefundForm = $errors->has('refund_revision');
    $amountInput = $staleRefundForm ? $latestRefund?->refunded_amount : old('refunded_amount', $latestRefund?->refunded_amount);
    $evidenceInput = $staleRefundForm ? '' : old('refund_evidence');
@endphp

<section class="admin-card payment-record-panel payment-reconciliation" aria-labelledby="payment-refunds-title">
    <div class="payment-panel-head">
        <h2 id="payment-refunds-title" class="payment-record-heading">
            <span class="admin-record-icon"><i class="bi bi-arrow-left-right" aria-hidden="true"></i></span>
            {{ __('payment_refunds.title') }}
        </h2>
        @if($canRecordRefund)
            <form method="POST" action="{{ route('admin.payments.refund-status', $payment) }}">
                @csrf
                <button class="btn btn-outline-secondary" type="submit">
                    <i class="bi bi-arrow-clockwise" aria-hidden="true"></i> {{ __('payment_refunds.check') }}
                </button>
            </form>
        @endif
    </div>

    @error('refund_revision')
        <p class="alert alert-danger mb-3" role="alert">{{ $message }}</p>
    @enderror
    @if(!$canRecordRefund && $errors->has('refunded_amount'))
        <p class="alert alert-danger mb-3" role="alert">{{ $errors->first('refunded_amount') }}</p>
    @endif

    @if($canRecordRefund)
        <p class="payment-form-help" id="payment-refunds-help">{{ __('payment_refunds.help') }}</p>
        @if($payment->hasFedapayPartialRefund())
            <p class="alert alert-warning mb-3" role="status">{{ __('payment_refunds.provider_partial') }}</p>
        @endif

        <form method="POST" action="{{ route('admin.payments.refund-reconciliation', $payment) }}"
              data-payment-reconciliation data-amount="{{ (int) $payment->amount }}">
            @csrf
            <input type="hidden" name="refund_revision" value="{{ $latestRefund?->id ?? 0 }}">

            <div class="payment-reconciliation-fields">
                <div>
                    <label class="form-label" for="refunded-amount">{{ __('payment_refunds.amount') }}</label>
                    <input class="form-control @error('refunded_amount') is-invalid @enderror" name="refunded_amount" id="refunded-amount"
                           type="number" inputmode="numeric" min="0" max="{{ (int) $payment->amount }}" step="1" required
                           value="{{ is_scalar($amountInput) ? $amountInput : '' }}"
                           aria-describedby="payment-refunds-help{{ $errors->has('refunded_amount') ? ' refunded-amount-error' : '' }}"
                           @error('refunded_amount') aria-invalid="true" @enderror>
                    @error('refunded_amount')<p class="invalid-feedback" id="refunded-amount-error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="form-label" for="refund-evidence">{{ __('payment_refunds.evidence') }}</label>
                    <input class="form-control @error('refund_evidence') is-invalid @enderror" type="text" id="refund-evidence"
                           name="refund_evidence" value="{{ is_scalar($evidenceInput) ? $evidenceInput : '' }}" maxlength="160" required
                           @error('refund_evidence') aria-invalid="true" aria-describedby="refund-evidence-error" @enderror>
                    @error('refund_evidence')<p class="invalid-feedback" id="refund-evidence-error">{{ $message }}</p>@enderror
                </div>
            </div>
            <div class="payment-reconciliation-actions">
                <div class="payment-net-preview" data-refund-preview hidden>
                    <span id="refund-net-label">{{ __('payment_refunds.net_preview') }}</span>
                    <output for="refunded-amount" aria-labelledby="refund-net-label" aria-live="polite" data-refund-net>—</output>
                </div>
                <button class="btn btn-primary" type="submit">{{ __('payment_refunds.save') }}</button>
            </div>
        </form>
    @endif

    @if($refundHistory->isNotEmpty())
        <details class="payment-disclosure" @if($staleRefundForm) open @endif>
            <summary>
                {{ __('payment_refunds.history') }}
                <span class="payment-history-count">{{ $refundHistory->count() }}</span>
            </summary>
            <ul class="payment-history" role="list">
                @foreach($refundHistory as $entry)
                    <li>
                        <strong>{{ $formatAmount($entry->refunded_amount) }}</strong>
                        <p class="payment-fact-note">
                            {{ $entry->recorder?->name ?? __('payment_refunds.unknown_recorder') }}
                            · <time datetime="{{ $entry->created_at->toIso8601String() }}">{{ $entry->created_at->timezone($timezone)->format('d/m/Y H:i') }}</time>
                        </p>
                        <p>{{ $entry->evidence }}</p>
                    </li>
                @endforeach
            </ul>
        </details>
    @endif
</section>
