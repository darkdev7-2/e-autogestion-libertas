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
                <p class="technical-visit-payment-copy">{{ __('Dès que FedaPay confirme le paiement, AutoSûr commence le traitement de votre dossier.') }}</p>
                <p class="technical-visit-payment-copy"><strong>{{ __('Dossier :number', ['number' => $serviceRequest->referenceNumber()]) }}</strong></p>
                <x-request.quote-breakdown :service-request="$serviceRequest" />
            </div>

            <div class="technical-visit-payment-card">
                @unless ($fedapayAvailable)
                    <p class="alert alert-warning">{{ __('Le paiement en ligne est momentanément indisponible.') }}</p>
                @endunless
                @if($errors->has('payment'))
                    <div class="alert alert-danger rounded-4 border-0 shadow-sm mb-4">{{ $errors->first('payment') }}</div>
                @endif

                <form method="POST" action="{{ route('public.technical-visit.dossier.payment.store', $serviceRequest->public_access_token) }}">
                    @csrf

                    @if ($fedapayAvailable)
                        <p class="technical-visit-payment-copy">{{ __('Vous choisirez votre moyen de paiement sur la page sécurisée de FedaPay.') }}</p>
                    @endif

                    <div class="technical-visit-payment-actions">
                        <a href="{{ route('public.technical-visit.dossier.show', $serviceRequest->public_access_token) }}" class="technical-visit-payment-back">
                            {{ __('Revenir au dossier') }}
                        </a>

                        <button type="submit" class="ud-main-btn" @disabled(!$fedapayAvailable)>
                            {{ __('Continuer vers FedaPay') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</section>
@endsection
