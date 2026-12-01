@extends('layouts.client')

@section('header', __('Mon abonnement'))

@push('styles')
    <style>
        .autosur-membership-card__fact-grid {
            display: grid;
            gap: 0.9rem;
            grid-template-columns: repeat(auto-fit, minmax(16rem, 1fr));
        }

        .autosur-membership-card__fact {
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.14);
            border-radius: 1rem;
            padding: 0.95rem 1rem;
        }

        .autosur-membership-card__fact-label {
            color: rgba(255, 255, 255, 0.7);
            display: block;
            font-size: 0.72rem;
            font-weight: 800;
            letter-spacing: 0.08em;
            margin-bottom: 0.35rem;
            text-transform: uppercase;
        }

        .autosur-membership-card__fact-value {
            color: #fff;
            display: block;
            font-size: 1rem;
            font-weight: 700;
            line-height: 1.45;
        }

        .autosur-membership-rewards__head {
            align-items: end;
            display: flex;
            flex-wrap: wrap;
            gap: 0.8rem;
            justify-content: space-between;
        }

        .autosur-membership-reward-list {
            display: grid;
            gap: 0.85rem;
        }

        .autosur-membership-reward-item {
            background: linear-gradient(180deg, rgba(238, 242, 255, 0.68), rgba(255, 255, 255, 0.98));
            border: 1px solid rgba(47, 85, 212, 0.08);
            border-radius: 1rem;
            padding: 0.95rem 1rem;
        }

        .autosur-membership-reward-item__meta {
            display: flex;
            flex-wrap: wrap;
            gap: 0.85rem;
            margin-top: 0.55rem;
        }

        .autosur-membership-reward-item__meta span {
            color: var(--autosur-muted);
            font-size: 0.85rem;
        }

        .autosur-subscription-offer {
            border: 1px solid rgba(47, 85, 212, 0.1);
            border-radius: 1.25rem;
            height: 100%;
            transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease;
        }

        .autosur-subscription-offer:hover {
            border-color: rgba(47, 85, 212, 0.22);
            box-shadow: 0 20px 45px -32px rgba(15, 23, 42, 0.4);
            transform: translateY(-2px);
        }

        .autosur-subscription-offer--current {
            border-color: rgba(47, 85, 212, 0.26);
            box-shadow: 0 18px 40px -34px rgba(47, 85, 212, 0.45);
        }

        .autosur-subscription-offer__price {
            color: #14213d;
            font-size: 1.4rem;
            font-weight: 800;
            letter-spacing: -0.02em;
        }

        .autosur-subscription-offer__meta {
            color: var(--autosur-muted);
            font-size: 0.92rem;
            line-height: 1.6;
        }

        .autosur-subscription-offer__list {
            display: grid;
            gap: 0.55rem;
            list-style: none;
            margin: 0;
            padding: 0;
        }

        .autosur-subscription-offer__list li {
            color: #24324b;
            display: flex;
            gap: 0.65rem;
            line-height: 1.55;
        }

        .autosur-subscription-offer__list li::before {
            color: var(--autosur-primary);
            content: "•";
            flex: 0 0 auto;
            font-weight: 900;
        }

        .autosur-subscription-checkout-note {
            background: linear-gradient(180deg, rgba(238, 242, 255, 0.78), rgba(255, 255, 255, 0.98));
            border: 1px solid rgba(47, 85, 212, 0.1);
            border-radius: 1rem;
            color: #344256;
            padding: 0.95rem 1rem;
        }

    </style>
@endpush

@section('breadcrumb')
    <x-breadcrumb :items="[['label' => __('Mon abonnement')]]" />
@endsection

@section('content')
    @php
        $earnedRewards = $subscriptionCard['earned_rewards'] ?? [];
        $benefitCount = count($subscriptionCard['benefits'] ?? []);
        $paymentReturnState = $paymentReturnState ?? '';
    @endphp

    @include('client.partials.activation-banner', [
        'message' => __('La formule Pro et les paiements restent visibles, mais l’activation de votre email est encore nécessaire avant de lancer un règlement ou d’ouvrir de nouveaux droits.'),
    ])

    <div class="card autosur-toolbar-card border-0 shadow-sm autosur-client-path-toolbar mb-4">
        <div class="card-body d-flex flex-column flex-xl-row gap-3 align-items-xl-center justify-content-between">
            <div class="flex-grow-1">
                <p class="text-uppercase small fw-bold text-primary mb-1">{{ __('Abonnement') }}</p>
                <h2 class="h4 fw-bold text-dark mb-2">{{ __('Retrouvez votre formule, vos avantages et les bonus gagnés depuis un seul espace') }}</h2>
                <p class="text-muted mb-0">{{ __('Cette page rassemble votre carte d’abonné, ce que votre formule ouvre réellement et les récompenses déjà activées grâce au parrainage.') }}</p>
            </div>

            <div class="autosur-client-path-toolbar__meta">
                <span class="badge text-bg-light border text-dark">{{ $subscriptionCard['status_label'] }}</span>
                @if(!empty($subscriptionCard['active_plan_bonus']))
                    <span class="badge text-bg-primary">{{ __('Bonus actif') }}</span>
                @endif
                <a href="{{ $subscriptionCard['secondary_route'] }}" class="btn btn-outline-primary fw-semibold">
                    <i class="bi bi-gift me-1"></i>{{ __('Voir mon parrainage') }}
                </a>
            </div>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-xl-8">
            <div class="card autosur-membership-card autosur-membership-card--page border-0 shadow-sm overflow-hidden h-100">
                <div class="card-body p-4 p-lg-5">
                    <p class="autosur-membership-card__eyebrow mb-2">{{ __('Carte d’abonné virtuelle') }}</p>
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
                        <h2 class="h3 fw-bold text-white mb-0">{{ $subscriptionCard['plan_label'] }}</h2>
                        <span class="badge {{ $subscriptionCard['status_tone'] }}">{{ $subscriptionCard['status_label'] }}</span>
                    </div>
                    <p class="autosur-membership-card__summary mb-4">{{ $subscriptionCard['summary'] }}</p>

                    <div class="autosur-membership-card__fact-grid mb-4">
                        <div class="autosur-membership-card__fact">
                            <span class="autosur-membership-card__fact-label">{{ __('N° abonné') }}</span>
                            <strong class="autosur-membership-card__fact-value">{{ $subscriptionCard['member_code'] }}</strong>
                        </div>

                        @if($subscriptionCard['period_label'])
                            <div class="autosur-membership-card__fact">
                                <span class="autosur-membership-card__fact-label">{{ __('Période') }}</span>
                                <span class="autosur-membership-card__fact-value">{{ $subscriptionCard['period_label'] }}</span>
                            </div>
                        @endif

                        @if(!empty($subscriptionCard['active_plan_bonus']))
                            <div class="autosur-membership-card__fact">
                                <span class="autosur-membership-card__fact-label">{{ __('Bonus actif') }}</span>
                                <span class="autosur-membership-card__fact-value">{{ $subscriptionCard['active_plan_bonus']['label'] }}</span>
                            </div>
                        @endif
                    </div>

                    <div class="d-flex flex-wrap gap-2">
                        <a href="#plan-offers" class="btn btn-light fw-bold">
                            {{ __('Changer de formule') }}
                        </a>
                        <a href="{{ $subscriptionCard['secondary_route'] }}" class="btn btn-outline-light fw-semibold">
                            {{ $subscriptionCard['secondary_label'] }}
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-4">
            <div class="d-grid gap-4 h-100">
                <div class="card content-card autosur-membership-side-card">
                    <div class="card-body p-4">
                        <p class="autosur-client-path-eyebrow mb-2">{{ __('Ce que votre formule inclut') }}</p>
                        <div class="d-flex align-items-end justify-content-between gap-3 mb-3">
                            <h3 class="h5 fw-bold text-dark mb-0">{{ __('Accès ouvert') }}</h3>
                            <span class="badge text-bg-light border text-dark">{{ trans_choice(':count avantage|:count avantages', $benefitCount, ['count' => $benefitCount]) }}</span>
                        </div>

                        <ul class="list-unstyled autosur-membership-page-benefits mb-0">
                            @foreach($subscriptionCard['benefits'] as $benefit)
                                <li>{{ $benefit }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>

                <div class="card content-card autosur-membership-side-card">
                    <div class="card-body p-4">
                        <p class="autosur-client-path-eyebrow mb-2">{{ __('Votre formule actuelle') }}</p>
                        <h3 class="h5 fw-bold text-dark mb-2">{{ $subscriptionCard['plan_focus_title'] }}</h3>
                        <p class="autosur-client-path-copy mb-0">{{ $subscriptionCard['plan_focus_body'] }}</p>

                        @if(!empty($subscriptionCard['active_plan_bonus']))
                            <div class="autosur-client-path-meta">
                                <strong class="text-dark d-block mb-1">{{ __('Accès temporaire en cours') }}</strong>
                                <span>{{ $subscriptionCard['active_plan_bonus']['label'] }}</span>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card content-card autosur-membership-side-card mb-4" id="plan-offers">
        <div class="card-body p-4">
            <div class="autosur-membership-rewards__head mb-4">
                <div>
                    <p class="text-uppercase small fw-bold text-primary mb-1">{{ __('Choisir ou changer de formule') }}</p>
                    <h3 class="h4 fw-bold text-dark mb-2">{{ __('Activez la formule qui correspond à votre usage réel') }}</h3>
                    <p class="text-muted mb-0">{{ __('Starter reste gratuit, Pro s’active en ligne, et Entreprise passe par un contact dédié quand le besoin devient plus structuré.') }}</p>
                </div>
                <span class="badge text-bg-light border text-dark autosur-client-path-count">
                    {{ trans_choice(':count formule disponible|:count formules disponibles', count($planOffers), ['count' => count($planOffers)]) }}
                </span>
            </div>

            @if($paymentReturnState === 'success')
                <div class="autosur-subscription-checkout-note mb-4">
                    <strong class="d-block text-dark mb-1">{{ __('Paiement transmis à la passerelle') }}</strong>
                    <span>{{ __('Si la confirmation est déjà revenue, votre formule vient d’être activée. Sinon, elle apparaîtra ici dès validation du paiement.') }}</span>
                </div>
            @elseif($paymentReturnState === 'cancelled')
                <div class="autosur-subscription-checkout-note mb-4">
                    <strong class="d-block text-dark mb-1">{{ __('Paiement interrompu') }}</strong>
                    <span>{{ __('Aucune modification n’a été appliquée à votre formule. Vous pouvez relancer le paiement quand vous êtes prêt.') }}</span>
                </div>
            @endif

            <div class="row g-4">
                @foreach($planOffers as $offer)
                    <div class="col-xl-4">
                        <div class="card autosur-subscription-offer {{ $offer['is_base_current'] ? 'autosur-subscription-offer--current' : '' }}">
                            <div class="card-body p-4 d-flex flex-column h-100">
                                <div class="d-flex align-items-start justify-content-between gap-3 mb-3">
                                    <div>
                                        <p class="autosur-client-path-eyebrow mb-2">{{ $offer['badge'] }}</p>
                                        <h4 class="h4 fw-bold text-dark mb-2">{{ $offer['label'] }}</h4>
                                    </div>
                                    <span class="autosur-subscription-offer__price">{{ $offer['price_label'] }}</span>
                                </div>

                                <p class="autosur-client-path-copy mb-2">{{ $offer['summary'] }}</p>
                                <p class="autosur-subscription-offer__meta mb-3">{{ $offer['billing_note'] }}</p>
                                <p class="small text-muted mb-4">{{ $offer['helper'] }}</p>

                                <ul class="autosur-subscription-offer__list mb-4">
                                    @foreach($offer['benefits'] as $benefit)
                                        <li>{{ $benefit }}</li>
                                    @endforeach
                                </ul>

                                <div class="mt-auto">
                                    @if($offer['checkout_mode'] === 'contact')
                                        <a href="{{ $offer['contact_route'] }}" class="btn btn-outline-primary fw-semibold w-100">
                                            {{ $offer['action_label'] }}
                                        </a>
                                    @elseif($offer['is_base_current'])
                                        <button type="button" class="btn btn-light border fw-semibold w-100" disabled>
                                            {{ $offer['action_label'] }}
                                        </button>
                                    @else
                                        <form action="{{ route('client.subscription.checkout') }}" method="POST" class="d-grid gap-3">
                                            @csrf
                                            <input type="hidden" name="plan" value="{{ $offer['code'] }}">

                                            @if($offer['checkout_mode'] === 'pay')
                                                <div>
                                                    <label class="form-label fw-semibold small text-uppercase text-muted" for="payment-method-{{ $offer['code'] }}">{{ __('Moyen de paiement') }}</label>
                                                    <select
                                                        id="payment-method-{{ $offer['code'] }}"
                                                        name="payment_method"
                                                        class="form-select @error('payment_method') is-invalid @enderror"
                                                    >
                                                        @foreach($paymentMethods as $method)
                                                            <option value="{{ $method['value'] }}" @selected(old('payment_method', 'card') === $method['value'])>{{ $method['label'] }}</option>
                                                        @endforeach
                                                    </select>
                                                    <small class="text-muted d-block mt-2">{{ __('Le paiement Pro passe uniquement par FedaPay, avec MTN, Moov ou carte bancaire.') }}</small>
                                                </div>
                                            @endif

                                            <button type="submit" class="btn btn-primary fw-semibold w-100">
                                                {{ $offer['action_label'] }}
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card content-card autosur-membership-side-card h-100">
                <div class="card-body p-4">
                    <div class="autosur-membership-rewards__head mb-3">
                        <div>
                            <p class="text-uppercase small fw-bold text-primary mb-1">{{ __('Avantages gagnés via parrainage') }}</p>
                            <p class="text-muted small mb-0">{{ __('Les récompenses validées apparaissent ici avec leur période d’effet, pour que vous sachiez ce qui est encore actif.') }}</p>
                        </div>
                        <span class="badge text-bg-light border text-dark autosur-client-path-count">
                            {{ trans_choice(':count avantage gagné|:count avantages gagnés', count($earnedRewards), ['count' => count($earnedRewards)]) }}
                        </span>
                    </div>

                    @if($earnedRewards === [])
                        <div class="autosur-client-path-empty">
                            <span class="autosur-client-path-empty__icon">
                                <i class="bi bi-stars"></i>
                            </span>
                            <h3 class="h5 fw-bold text-dark mb-2">{{ __('Aucun avantage complémentaire pour le moment') }}</h3>
                            <p class="autosur-client-path-empty__copy mb-0">{{ __('Dès qu’un parrainage est validé, son bonus apparaît ici avec sa durée et son effet sur votre espace.') }}</p>
                        </div>
                    @else
                        <div class="autosur-membership-reward-list">
                            @foreach($earnedRewards as $reward)
                                <div class="autosur-membership-reward-item">
                                    <div class="fw-semibold text-dark">{{ $reward['label'] }}</div>
                                    <div class="autosur-membership-reward-item__meta">
                                        @if(!empty($reward['granted_at']))
                                            <span>{{ __('Attribué le :date', ['date' => \Carbon\Carbon::parse($reward['granted_at'])->timezone(config('libertas.timezone_display'))->translatedFormat('d M Y')]) }}</span>
                                        @endif
                                        @if(!empty($reward['expires_at']))
                                            <span>{{ __('Actif jusqu’au :date', ['date' => \Carbon\Carbon::parse($reward['expires_at'])->timezone(config('libertas.timezone_display'))->translatedFormat('d M Y')]) }}</span>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card content-card h-100 autosur-membership-side-card">
                <div class="card-body p-4">
                    <p class="autosur-client-path-eyebrow mb-2">{{ __('Parrainage') }}</p>
                    <h3 class="h5 fw-bold text-dark mb-2">{{ __('Partagez votre espace quand vous le souhaitez') }}</h3>
                    <p class="autosur-client-path-copy mb-3">{{ $subscriptionCard['sharing_body'] }}</p>
                    <a href="{{ $subscriptionCard['secondary_route'] }}" class="btn btn-outline-primary fw-semibold">
                        {{ $subscriptionCard['secondary_label'] }}
                    </a>

                    @if(!empty($subscriptionCard['active_plan_bonus']))
                        <div class="autosur-client-path-meta">
                            <strong class="text-dark d-block mb-1">{{ __('Bonus déjà visible sur votre compte') }}</strong>
                            <span>{{ __('Votre espace tient déjà compte du bonus actif avant son expiration.') }}</span>
                        </div>
                    @else
                        <div class="autosur-client-path-meta">
                            <strong class="text-dark d-block mb-1">{{ __('Pourquoi partager votre code ?') }}</strong>
                            <span>{{ __('Un parrainage validé peut débloquer un accès temporaire plus riche ou un traitement prioritaire selon votre formule.') }}</span>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
