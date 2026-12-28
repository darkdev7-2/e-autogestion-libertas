@extends('layouts.public')

@section('title', __('seo.solutions.title'))
@section('meta_description', __('seo.solutions.description'))

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/solutions.css') }}?v={{ filemtime(public_path('assets/css/solutions.css')) }}">
@endpush

@section('content')
@php
    $accountUrl = auth()->check() ? route('dashboard') : route('client.register');
    $accountLabel = auth()->check() ? __('Accéder à mon espace') : __('Créer mon espace');
    $documentTypes = [
        ['shield-check', __('Assurance'), __('solutions.insurance')],
        ['card-text', __('Carte grise'), __('solutions.registration')],
        ['clipboard2-check', __('Visite technique'), __('solutions.inspection')],
        ['receipt', __('TVM'), __('solutions.tax')],
    ];
@endphp

<div class="solutions-page">
    <section class="solutions-hero" aria-labelledby="solutions-title">
        <div class="container solutions-split">
            <div class="solutions-copy">
                <h1 id="solutions-title">{{ __('solutions.title') }}</h1>
                <p>{{ __('solutions.intro') }}</p>
                <div class="solutions-actions">
                    <a class="solutions-button" href="{{ $accountUrl }}">
                        {{ $accountLabel }} <i class="bi bi-arrow-right" aria-hidden="true"></i>
                    </a>
                    <a class="solutions-link" href="#documents">
                        {{ __('Documents') }} <i class="bi bi-arrow-down" aria-hidden="true"></i>
                    </a>
                </div>
            </div>
            <img
                class="solutions-photo"
                src="{{ asset('assets/images/autosur-vehicules-cotonou.webp') }}"
                srcset="{{ asset('assets/images/autosur-vehicules-cotonou-640.webp') }} 640w, {{ asset('assets/images/autosur-vehicules-cotonou.webp') }} 1024w"
                sizes="(min-width: 992px) 45vw, 94vw"
                width="1024"
                height="1024"
                alt=""
                fetchpriority="high"
                decoding="async"
            >
        </div>
    </section>

    <section id="documents" class="solutions-section" aria-labelledby="solutions-documents-title">
        <div class="container solutions-split">
            <div class="solutions-copy">
                <h2 id="solutions-documents-title">{{ __('solutions.documents_title') }}</h2>
                <p>{{ __('solutions.documents_intro') }}</p>
                <a class="solutions-link" href="#rappels">
                    {{ __('solutions.reminders_link') }} <i class="bi bi-arrow-down" aria-hidden="true"></i>
                </a>
            </div>
            <ul class="solutions-documents">
                @foreach ($documentTypes as [$icon, $label, $description])
                    <li>
                        <i class="bi bi-{{ $icon }} solutions-icon" aria-hidden="true"></i>
                        <div>
                            <h3>{{ $label }}</h3>
                            <p>{{ $description }}</p>
                        </div>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>

    <section id="rappels" class="solutions-section solutions-reminders" aria-labelledby="solutions-reminders-title">
        <div class="container">
            <div class="solutions-panel solutions-split">
                <div class="solutions-copy">
                    <h2 id="solutions-reminders-title">{{ __('solutions.reminders_title') }}</h2>
                    <p>{{ __('solutions.reminders_intro') }}</p>
                    <a class="solutions-button" href="{{ route('public.tarifs') }}">
                        {{ $subscriptionSalesEnabled ? __('Voir les formules') : __('subscription_sales.catalog_link') }}
                        <i class="bi bi-arrow-right" aria-hidden="true"></i>
                    </a>
                </div>
                <ol class="solutions-steps">
                    @foreach (['dates', 'channels', 'renewal'] as $step)
                        <li>
                            <span class="solutions-step-number" aria-hidden="true">{{ $loop->iteration }}</span>
                            <div>
                                <h3>{{ __("solutions.steps.$step.title") }}</h3>
                                <p>{{ __("solutions.steps.$step.description") }}</p>
                            </div>
                        </li>
                    @endforeach
                </ol>
            </div>
        </div>
    </section>

    <section class="solutions-section solutions-paths" aria-labelledby="solutions-paths-title">
        <div class="container">
            <div class="solutions-copy">
                <h2 id="solutions-paths-title">{{ __('Choisissez votre parcours') }}</h2>
            </div>
            <div class="solutions-path-grid">
                <article id="particuliers" class="solutions-path">
                    <i class="bi bi-car-front solutions-icon" aria-hidden="true"></i>
                    <h3>{{ __('Particuliers') }}</h3>
                    <p>{{ __('solutions.individuals') }}</p>
                    <a class="solutions-link" href="{{ $accountUrl }}">
                        {{ $accountLabel }} <i class="bi bi-arrow-right" aria-hidden="true"></i>
                    </a>
                </article>
                <article id="fleet" class="solutions-path">
                    <i class="bi bi-buildings solutions-icon" aria-hidden="true"></i>
                    <h3>{{ __('Entreprises & flottes') }}</h3>
                    <p>{{ __('solutions.businesses') }}</p>
                    <a class="solutions-link" href="{{ route('public.solutions.fleet') }}">
                        {{ __('solutions.fleet_link') }} <i class="bi bi-arrow-right" aria-hidden="true"></i>
                    </a>
                </article>
            </div>
        </div>
    </section>
</div>
@endsection
