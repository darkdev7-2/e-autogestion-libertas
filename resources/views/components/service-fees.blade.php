@props(['fees', 'planOffers' => []])

<section id="frais-de-service" aria-labelledby="frais-de-service-titre" class="pricing-fees">
    <div class="container">
        <div class="pricing-fees-grid">
            <div class="pricing-fees-intro">
                <h2 id="frais-de-service-titre">{{ __('Frais de service par démarche') }}</h2>
                @if ($fees->isNotEmpty())
                    <p>{{ __('Ces montants couvrent les frais de service d’AutoSûr pour chaque démarche.') }}</p>
                @endif
            </div>

            <div class="pricing-fees-catalog">
                @if ($fees->isEmpty())
                    <p class="pricing-fees-empty">{{ __('Aucun frais de démarche n’est publié pour le moment.') }}</p>
                @else
                    <dl class="pricing-fees-list">
                        @foreach ($fees as $service)
                            <div>
                                <dt>{{ __($service->label) }}</dt>
                                <dd>
                                    <strong>{{ __(':amount FCFA', ['amount' => number_format($service->fee, 0, '', ' ')]) }}</strong>
                                </dd>
                            </div>
                        @endforeach
                    </dl>
                    @if ($fees->contains('request_type', \App\Models\ServiceRequest::TYPE_TVM))
                        <p class="pricing-fees-note">{{ __('Le montant de la taxe TVM est distinct des frais de formalités.') }}</p>
                    @endif
                @endif
            </div>
        </div>

        @if ($planOffers !== [])
            <div class="pricing-fees-offers">
                <h3>{{ __('Avantages sur les prestations par formule') }}</h3>
                <div class="pricing-fees-offer-grid">
                    @foreach ($planOffers as $plan)
                        <article class="pricing-fee-offer">
                            <h4>{{ __($plan['label']) }}</h4>
                            <dl>
                                @foreach ($plan['services'] as $offer)
                                    <div>
                                        <dt>{{ __($offer['service']->label) }}</dt>
                                        <dd>
                                            <strong>{{ $offer['fee'] === 0 ? __('Frais de service inclus') : __(':amount FCFA', ['amount' => number_format($offer['fee'], 0, '', ' ')]) }}</strong>
                                        </dd>
                                    </div>
                                @endforeach
                            </dl>
                        </article>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</section>
