@extends('layouts.public')

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/pricing.css') }}">
@endpush

@section('content')
<div class="pricing-page">
    <section class="pricing-hero" aria-labelledby="pricing-title">
        <div class="container">
            <div class="pricing-intro">
                <h1 id="pricing-title">{{ __('subscription_sales.catalog_title') }}</h1>
                <p>{{ __('subscription_sales.catalog_intro') }}</p>
                <div class="pricing-jumps">
                    <a href="{{ route('client.requests.create') }}">
                        {{ __('subscription_sales.request') }} <i class="bi bi-arrow-right" aria-hidden="true"></i>
                    </a>
                </div>
            </div>
        </div>
    </section>

    <x-service-fees :fees="$serviceFees" />
</div>
@endsection
