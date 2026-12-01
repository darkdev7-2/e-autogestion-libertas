@extends('layouts.public')

@section('title', __('Payer votre devis AutoSûr'))
@section('meta_description', __("Réglez en ligne votre devis de visite technique AutoSûr avec FedaPay, sans créer de compte client."))

@push('styles')
<style>
    .technical-visit-payment-shell {
        padding: 5rem 0;
        background: linear-gradient(180deg, #f7f9ff 0%, #ffffff 100%);
    }

    .technical-visit-payment-wrap {
        max-width: 60rem;
        margin: 0 auto;
        display: grid;
        gap: 1.5rem;
    }

    .technical-visit-payment-card {
        border-radius: 1.5rem;
        border: 1px solid rgba(203, 213, 225, 0.75);
        background: rgba(255, 255, 255, 0.96);
        box-shadow: 0 20px 48px rgba(15, 23, 42, 0.06);
        padding: 1.9rem;
    }

    .technical-visit-payment-kicker {
        margin: 0 0 .6rem;
        color: var(--autosur-blue);
        font-size: .82rem;
        font-weight: 800;
        letter-spacing: .09em;
        text-transform: uppercase;
    }

    .technical-visit-payment-card h1 {
        margin: 0 0 .65rem;
        color: var(--autosur-ink);
        font-size: clamp(2rem, 4vw, 3rem);
        line-height: 1;
        letter-spacing: -0.05em;
        text-wrap: balance;
    }

    .technical-visit-payment-copy {
        margin: 0;
        color: var(--autosur-muted);
        line-height: 1.72;
    }

    .technical-visit-payment-amount {
        margin-top: 1rem;
        font-size: clamp(2.2rem, 4vw, 3rem);
        line-height: 1;
        letter-spacing: -0.05em;
        font-weight: 800;
        color: var(--autosur-ink);
    }

    .technical-visit-payment-methods {
        display: grid;
        gap: .9rem;
        margin-top: 1rem;
    }

    .technical-visit-payment-method {
        position: relative;
        border-radius: 1rem;
        border: 1px solid rgba(203, 213, 225, 0.85);
        background: rgba(248, 250, 252, 0.95);
        transition: border-color .2s ease, background .2s ease, transform .2s ease;
    }

    .technical-visit-payment-method:hover {
        border-color: rgba(59, 130, 246, 0.32);
        transform: translateY(-1px);
    }

    .technical-visit-payment-method input {
        position: absolute;
        inset: 0;
        opacity: 0;
        cursor: pointer;
    }

    .technical-visit-payment-method__body {
        display: grid;
        gap: .25rem;
        padding: 1rem 1.05rem 1rem 3rem;
    }

    .technical-visit-payment-method__label {
        color: var(--autosur-ink);
        font-size: 1rem;
        font-weight: 800;
    }

    .technical-visit-payment-method__hint {
        color: var(--autosur-muted);
        line-height: 1.55;
        font-size: .94rem;
    }

    .technical-visit-payment-method__dot {
        position: absolute;
        left: 1rem;
        top: 1.15rem;
        width: 1rem;
        height: 1rem;
        border-radius: 999px;
        border: 2px solid rgba(59, 130, 246, 0.4);
        background: #fff;
    }

    .technical-visit-payment-method input:checked + .technical-visit-payment-method__body {
        background: rgba(59, 130, 246, 0.05);
        border-radius: 1rem;
    }

    .technical-visit-payment-method input:checked + .technical-visit-payment-method__body .technical-visit-payment-method__dot {
        background: var(--autosur-blue);
        box-shadow: inset 0 0 0 2px #fff;
    }

    .technical-visit-payment-actions {
        display: flex;
        flex-wrap: wrap;
        gap: .9rem;
        justify-content: space-between;
        align-items: center;
        margin-top: 1.5rem;
    }

    .technical-visit-payment-back {
        color: var(--autosur-blue);
        font-weight: 700;
    }

    @media (max-width: 767px) {
        .technical-visit-payment-shell {
            padding: 4rem 0;
        }

        .technical-visit-payment-card {
            padding: 1.35rem;
            border-radius: 1.25rem;
        }

        .technical-visit-payment-actions .ud-main-btn {
            width: 100%;
            justify-content: center;
        }
    }
</style>
@endpush

@section('content')
<section class="technical-visit-payment-shell">
    <div class="container">
        <div class="technical-visit-payment-wrap">
            <div class="technical-visit-payment-card">
                <p class="technical-visit-payment-kicker">{{ __('Paiement FedaPay') }}</p>
                <h1>{{ __('Réglez votre devis sans créer de compte') }}</h1>
                <p class="technical-visit-payment-copy">{{ __('Choisissez simplement le moyen de paiement qui vous convient. Dès que le règlement est validé, le dossier passe automatiquement en traitement chez AutoSûr.') }}</p>
                <p class="technical-visit-payment-copy"><strong>{{ __('Dossier :number', ['number' => $serviceRequest->referenceNumber()]) }}</strong></p>
                <div class="technical-visit-payment-amount">{{ number_format((float) $serviceRequest->amount, 0, ',', ' ') }} FCFA</div>
            </div>

            <div class="technical-visit-payment-card">
                @if($errors->has('payment'))
                    <div class="alert alert-danger rounded-4 border-0 shadow-sm mb-4">{{ $errors->first('payment') }}</div>
                @endif

                <form method="POST" action="{{ route('public.technical-visit.dossier.payment.store', $serviceRequest->public_access_token) }}">
                    @csrf

                    <div>
                        <label class="form-label fw-bold mb-3">{{ __('Moyen de paiement') }}</label>
                        <div class="technical-visit-payment-methods">
                            @foreach($paymentMethods as $method)
                                <label class="technical-visit-payment-method">
                                    <input
                                        type="radio"
                                        name="payment_method"
                                        value="{{ $method['value'] }}"
                                        @checked(old('payment_method', 'card') === $method['value'])
                                    >
                                    <div class="technical-visit-payment-method__body">
                                        <span class="technical-visit-payment-method__dot"></span>
                                        <span class="technical-visit-payment-method__label">{{ $method['label'] }}</span>
                                        <span class="technical-visit-payment-method__hint">{{ $method['hint'] }}</span>
                                    </div>
                                </label>
                            @endforeach
                        </div>
                        @error('payment_method')
                            <div class="text-danger small mt-3">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="technical-visit-payment-actions">
                        <a href="{{ route('public.technical-visit.dossier.show', $serviceRequest->public_access_token) }}" class="technical-visit-payment-back">
                            {{ __('Revenir au dossier') }}
                        </a>

                        <button type="submit" class="ud-main-btn">
                            {{ __('Continuer vers FedaPay') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</section>
@endsection
