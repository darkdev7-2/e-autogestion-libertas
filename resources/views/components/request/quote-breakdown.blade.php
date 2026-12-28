@props(['serviceRequest'])

@if ($serviceRequest->amount !== null)
    @if ($serviceRequest->quote_tariff_label)
        <p class="mb-2 fw-semibold">{{ __($serviceRequest->quote_tariff_label) }}</p>
    @endif
    <dl {{ $attributes->class(['mb-0']) }}>
        @if ($serviceRequest->quote_service_fee !== null)
            <div class="d-flex flex-wrap justify-content-between gap-2 mb-2">
                <dt class="fw-normal">
                    {{ __('Frais de service') }}
                    @if ($serviceRequest->quote_plan_label)
                        <small class="d-block text-muted">{{ __('Tarif :plan', ['plan' => __($serviceRequest->quote_plan_label)]) }}</small>
                    @endif
                </dt>
                <dd class="mb-0 text-nowrap">{{ number_format($serviceRequest->quote_service_fee, 0, '', ' ') }} FCFA</dd>
            </div>
            @if ($serviceRequest->quote_external_amount !== null)
                <div class="d-flex flex-wrap justify-content-between gap-2 mb-2">
                    <dt class="fw-normal">{{ __('Prime d’assurance') }}</dt>
                    <dd class="mb-0 text-nowrap">{{ number_format($serviceRequest->quote_external_amount, 0, '', ' ') }} FCFA</dd>
                </div>
            @endif
        @endif
        <div @class(['d-flex flex-wrap justify-content-between gap-2', 'border-top pt-2' => $serviceRequest->quote_service_fee !== null])>
            <dt>{{ $serviceRequest->quote_service_fee !== null ? __('Total du devis') : __('Montant du devis') }}</dt>
            <dd class="mb-0 fw-bold text-nowrap">{{ number_format((float) $serviceRequest->amount, 0, '', ' ') }} FCFA</dd>
        </div>
    </dl>
    @if ($serviceRequest->quote_tariff && $serviceRequest->type_prestation === \App\Models\ServiceRequest::TYPE_TVM)
        <p class="small text-muted mb-0 mt-2">{{ __('Taxe TVM à régler séparément.') }}</p>
    @endif
@endif
