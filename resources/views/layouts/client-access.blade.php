@extends('layouts.public')

@section('title', trim($__env->yieldContent('access-title')).' | AutoSûr')

@push('styles')
    <meta name="robots" content="noindex">
    <link rel="stylesheet" href="{{ asset('assets/css/client-access.css') }}?v={{ filemtime(public_path('assets/css/client-access.css')) }}">
@endpush

@section('content')
    @php($singleColumn = trim($__env->yieldContent('access-layout')) === 'single')
    <div @class(['container client-access', 'client-access--single' => $singleColumn])>
        <section class="client-access-panel" aria-labelledby="client-access-title">
            <h1 id="client-access-title">@yield('access-title')</h1>
            <p class="client-access-intro">@yield('access-intro')</p>
            @if (session('status') === 'verification-link-sent')
                <x-auth-session-status class="mb-3" :status="__('Un nouveau lien de vérification a été envoyé.')" />
            @else
                <x-auth-session-status class="mb-3" :status="session('status')" />
            @endif
            @yield('access-form')
        </section>

        @unless ($singleColumn)
            <aside class="client-access-visual">
                <picture>
                    <source media="(min-width: 992px)" srcset="{{ asset('assets/images/autosur-vehicules-cotonou-640.webp') }} 640w, {{ asset('assets/images/autosur-vehicules-cotonou.webp') }} 1200w" sizes="(min-width: 1400px) 680px, 53vw">
                    <img src="{{ asset('assets/images/autosur-vehicules-cotonou-640.webp') }}" alt="" loading="lazy" decoding="async">
                </picture>
                <div class="client-access-caption">
                    <h2>{{ __('client_portal.photo_heading') }}</h2>
                    <p>{{ __('client_portal.photo_caption') }}</p>
                </div>
            </aside>
        @endunless
    </div>
@endsection
