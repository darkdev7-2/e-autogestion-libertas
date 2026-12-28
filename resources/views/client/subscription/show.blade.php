@extends('layouts.client')

@section('header', __('client_subscription.title'))

@section('breadcrumb')
    <x-breadcrumb :items="[['label' => __('client_subscription.title')]]" />
@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/client-subscription.css') }}?v={{ filemtime(public_path('assets/css/client-subscription.css')) }}">
@endpush

@section('content')
@php
    $bonus = $subscriptionCard['active_plan_bonus'];
    $baseOffer = collect($planOffers)->firstWhere('is_base_current', true);
    $effectiveOffer = collect($planOffers)->firstWhere('is_effective_current', true);
    $hasUpgradeBonus = $bonus && $baseOffer && $baseOffer['code'] !== $subscriptionCard['plan'];
    $earnedRewards = $subscriptionCard['earned_rewards'];
    $emailVerified = auth()->user()->hasVerifiedContact();
    $checkoutError = $errors->first('subscription') ?: $errors->first('plan');
    $salesEnabled = $subscriptionCard['sales_enabled'];
@endphp

<div class="subscription-page">
    @include('client.partials.activation-banner', ['message' => __('client_subscription.activation_help')])

    @if ($paymentReturnState === 'success' || $paymentReturnState === 'cancelled')
        <div class="subscription-notice" role="status">
            <i class="bi {{ $paymentReturnState === 'cancelled' ? 'bi-info-circle' : 'bi-clock-history' }}" aria-hidden="true"></i>
            <div>
                <strong>{{ __("client_subscription.payment_return.$paymentReturnState.title") }}</strong>
                <p>{{ __("client_subscription.payment_return.$paymentReturnState.body") }}</p>
            </div>
        </div>
    @endif

    @if ($checkoutError)
        <div class="subscription-notice subscription-notice--error" role="alert">
            <i class="bi bi-exclamation-circle" aria-hidden="true"></i>
            <p>{{ $checkoutError }}</p>
        </div>
    @endif

    <section id="current-subscription" class="subscription-current" aria-labelledby="current-subscription-title">
        <div class="subscription-membership">
            <div class="subscription-membership-label">
                <i class="bi bi-person-vcard" aria-hidden="true"></i>
                {{ __('client_subscription.membership') }}
            </div>
            <div class="subscription-membership-title">
                <h2 id="current-subscription-title">{{ __($subscriptionCard['plan_label']) }}</h2>
                @unless ($hasUpgradeBonus)
                    <span class="badge text-wrap {{ $subscriptionCard['status_tone'] }}">{{ $subscriptionCard['status_label'] }}</span>
                @endunless
            </div>

            <dl class="subscription-facts">
                <div>
                    <dt>{{ __('client_subscription.member_number') }}</dt>
                    <dd>{{ $subscriptionCard['member_code'] }}</dd>
                </div>
                @if ($subscriptionCard['period_label'])
                    <div>
                        <dt>{{ __('client_subscription.period') }}</dt>
                        <dd>{{ $subscriptionCard['period_label'] }}</dd>
                    </div>
                @endif
                @if ($hasUpgradeBonus)
                    <div>
                        <dt>{{ __('client_subscription.base_plan') }}</dt>
                        <dd>{{ __($baseOffer['label']) }}</dd>
                    </div>
                @endif
            </dl>

            @if ($bonus)
                <div class="subscription-bonus">
                    <i class="bi bi-gift" aria-hidden="true"></i>
                    <div>
                        <strong>{{ $bonus['label'] }}</strong>
                        @if ($bonus['expires_at'])
                            @php
                                $bonusEnd = \Carbon\Carbon::parse($bonus['expires_at'])->timezone(config('libertas.timezone_display'));
                            @endphp
                            <p>{{ __('client_subscription.bonus_until') }} <time datetime="{{ $bonusEnd->toDateString() }}">{{ $bonusEnd->translatedFormat('d M Y') }}</time></p>
                        @endif
                    </div>
                </div>
            @endif

            @if ($salesEnabled)
                <a href="#plan-offers" class="btn btn-light subscription-action">
                    {{ __('client_subscription.compare') }}
                    <i class="bi bi-arrow-down" aria-hidden="true"></i>
                </a>
            @endif
        </div>

        <div class="subscription-included">
            <h3>{{ __('client_subscription.included') }}</h3>
            <ul class="subscription-benefits">
                @if ($effectiveOffer)
                    <li>
                        <i class="bi bi-car-front" aria-hidden="true"></i>
                        <strong>{{ $effectiveOffer['vehicle_limit'] === null ? __('client_subscription.unlimited') : trans_choice('client_subscription.vehicles', $effectiveOffer['vehicle_limit']) }}</strong>
                    </li>
                @endif
                @foreach ($subscriptionCard['benefits'] as $benefit)
                    <li><i class="bi bi-check-lg" aria-hidden="true"></i><span>{{ $benefit }}</span></li>
                @endforeach
            </ul>
        </div>
    </section>

    @if ($salesEnabled)
    <section id="plan-offers" class="subscription-offers" aria-labelledby="plan-offers-title">
        <h2 id="plan-offers-title">{{ __('client_subscription.offers') }}</h2>
        <div class="subscription-offer-grid">
            @foreach ($planOffers as $offer)
                <article @class(['subscription-offer', 'subscription-offer--current' => $offer['is_base_current']])
                         aria-labelledby="offer-{{ $offer['code'] }}">
                    <header class="subscription-offer-head">
                        <h3 id="offer-{{ $offer['code'] }}">{{ __($offer['label']) }}</h3>
                        @if ($offer['is_base_current'] || $offer['has_temporary_access'])
                            <span class="subscription-offer-indicator">
                                @if ($offer['has_temporary_access'])
                                    {{ __('client_subscription.temporary') }}
                                @else
                                    {{ $hasUpgradeBonus ? __('client_subscription.base_plan') : __('client_subscription.current') }}
                                @endif
                            </span>
                        @endif
                        <p class="subscription-price">{{ $offer['price_label'] }}</p>
                        @if ($offer['checkout_mode'] === 'pay')
                            <p class="subscription-muted">{{ $offer['billing_note'] }}</p>
                        @endif
                    </header>

                    <ul class="subscription-benefits subscription-offer-benefits">
                        <li>
                            <i class="bi bi-car-front" aria-hidden="true"></i>
                            <strong>{{ $offer['vehicle_limit'] === null ? __('client_subscription.unlimited') : trans_choice('client_subscription.vehicles', $offer['vehicle_limit']) }}</strong>
                        </li>
                        @foreach ($offer['benefits'] as $benefit)
                            <li><i class="bi bi-check-lg" aria-hidden="true"></i><span>{{ $benefit }}</span></li>
                        @endforeach
                    </ul>

                    @if ($offer['checkout_mode'] === 'contact')
                        <div class="subscription-offer-action">
                            <a class="btn btn-outline-primary subscription-action" href="{{ $offer['contact_route'] }}">
                                {{ __('client_subscription.contact') }}
                                <i class="bi bi-arrow-right" aria-hidden="true"></i>
                            </a>
                        </div>
                    @elseif (! $offer['is_base_current'])
                        <div class="subscription-offer-action">
                            @if ($offer['checkout_mode'] === 'pay' && ! $fedapayAvailable)
                                <p class="subscription-muted">{{ __('Le paiement en ligne est momentanément indisponible.') }}</p>
                            @elseif (! $emailVerified)
                                <a href="{{ route('verification.notice') }}" class="btn btn-outline-primary subscription-action">
                                    {{ $offer['checkout_mode'] === 'pay' ? __('client_subscription.verify_to_pay') : __('client_subscription.verify_to_change') }}
                                </a>
                            @else
                                <form action="{{ route('client.subscription.checkout') }}" method="POST">
                                    @csrf
                                    <input type="hidden" name="plan" value="{{ $offer['code'] }}">

                                    @if ($offer['checkout_mode'] === 'pay')
                                        <p class="subscription-muted">{{ __('client_subscription.fedapay') }}</p>
                                    @endif

                                    <button type="submit" @class(['btn subscription-action', 'btn-primary' => $offer['checkout_mode'] === 'pay', 'btn-outline-primary' => $offer['checkout_mode'] === 'free'])>
                                        {{ $offer['action_label'] }}
                                    </button>
                                </form>
                            @endif
                        </div>
                    @endif
                </article>
            @endforeach
        </div>
    </section>
    @else
        <div class="subscription-notice">
            <i class="bi bi-info-circle" aria-hidden="true"></i>
            <div>
                <strong>{{ __('subscription_sales.paused') }}</strong>
                <p>{{ __('subscription_sales.client_help') }}</p>
            </div>
        </div>
    @endif

    <section class="subscription-referrals" aria-labelledby="subscription-referrals-title">
        <div class="subscription-referrals-head">
            <div>
                <h2 id="subscription-referrals-title">{{ __('client_subscription.referrals') }}</h2>
                @if ($earnedRewards === [] && ! $bonus)
                    <p class="subscription-muted">{{ __('client_subscription.no_rewards') }}</p>
                @endif
            </div>
            <a href="{{ $subscriptionCard['secondary_route'] }}" class="btn btn-outline-primary subscription-action">
                <i class="bi bi-gift" aria-hidden="true"></i>
                {{ __('client_subscription.share') }}
            </a>
        </div>
        @if ($earnedRewards !== [])
            <ul class="subscription-rewards">
                @foreach ($earnedRewards as $reward)
                    <li>
                        <strong>{{ $reward['label'] }}</strong>
                        @if (!empty($reward['granted_at']))
                            <span>{{ __('Attribué le :date', ['date' => \Carbon\Carbon::parse($reward['granted_at'])->timezone(config('libertas.timezone_display'))->translatedFormat('d M Y')]) }}</span>
                        @endif
                        @if (!empty($reward['expires_at']))
                            <span>{{ __('Actif jusqu’au :date', ['date' => \Carbon\Carbon::parse($reward['expires_at'])->timezone(config('libertas.timezone_display'))->translatedFormat('d M Y')]) }}</span>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</div>
@endsection
