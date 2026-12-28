@props(['options', 'requestType'])

@php
    $singleTariff = count($options) === 1 ? array_key_first($options) : null;
    $prices = array_map(fn (array $option) => $option['fee'], $options);
    $requiresPremium = $requestType === \App\Models\ServiceRequest::TYPE_ASSURANCE;
    $oldTariff = old('tariff');
    $selectedTariff = is_string($oldTariff) && isset($options[$oldTariff]) ? $oldTariff : ($singleTariff ?? '');
    $oldPremium = old('external_amount');
    $premium = is_scalar($oldPremium) ? $oldPremium : '';
@endphp

<div class="d-grid gap-3"
     x-data="{
        tariff: @js($selectedTariff),
        prices: @js($prices),
        premium: @js($premium),
        requiresPremium: @js($requiresPremium),
        format(value) { return String(value).replace(/\B(?=(\d{3})+(?!\d))/g, ' ') + ' FCFA'; },
     }">
    @if ($singleTariff)
        <input type="hidden" name="tariff" value="{{ $singleTariff }}">
        <p class="mb-0">
            {{ __($options[$singleTariff]['label']) }} <strong>{{ number_format($prices[$singleTariff], 0, '', ' ') }} FCFA</strong>
            @if ($options[$singleTariff]['plan_label'])
                <span class="d-block small text-muted">{{ __('Tarif :plan', ['plan' => __($options[$singleTariff]['plan_label'])]) }}</span>
            @endif
        </p>
        <x-input-error :messages="$errors->get('tariff')" />
    @else
        <div class="autosur-public-request-field">
            <label for="quote_tariff" class="form-label fw-semibold">{{ __('Prestation à facturer') }}</label>
            <select id="quote_tariff" name="tariff" x-model="tariff" required class="form-select @error('tariff') is-invalid @enderror">
                <option value="">{{ __('Choisissez une prestation') }}</option>
                @foreach ($options as $key => $option)
                    <option value="{{ $key }}" @selected($selectedTariff === $key)>
                        {{ __($option['label']) }} · {{ number_format($option['fee'], 0, '', ' ') }} FCFA
                        @if ($option['plan_label'])
                            · {{ __('Tarif :plan', ['plan' => __($option['plan_label'])]) }}
                        @endif
                    </option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('tariff')" />
        </div>
    @endif

    @if ($requiresPremium)
        <div class="autosur-public-request-field">
            <label for="external_amount" class="form-label fw-semibold">{{ __('Prime d’assurance (FCFA)') }}</label>
            <input id="external_amount" name="external_amount" type="number" min="1" step="1" required
                   value="{{ $premium }}" x-model.number="premium"
                   class="form-control @error('external_amount') is-invalid @enderror">
            <x-input-error :messages="$errors->get('external_amount')" />
        </div>
    @elseif ($requestType === \App\Models\ServiceRequest::TYPE_TVM)
        <p class="small text-muted mb-0">{{ __('Taxe TVM à régler séparément.') }}</p>
    @endif

    <div class="d-flex flex-wrap justify-content-between gap-2 border-top pt-3">
        <strong>{{ __('Total du devis') }}</strong>
        <output aria-live="polite"
                x-text="tariff && (!requiresPremium || premium > 0) ? format(prices[tariff] + (Number(premium) || 0)) : '—'">
            {{ $singleTariff && !$requiresPremium ? number_format($prices[$singleTariff], 0, '', ' ').' FCFA' : '—' }}
        </output>
    </div>
</div>
