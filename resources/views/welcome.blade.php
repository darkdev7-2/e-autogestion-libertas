@extends('layouts.public')

@section('title', __('seo.home.title'))
@section('meta_description', __('seo.home.description'))

@section('content')
@php
    $primaryCtaHref = auth()->check() ? route('dashboard') : route('client.register');
    $primaryCtaLabel = auth()->check() ? __('Accéder à mon espace') : __('Créer mon espace');
@endphp

<section class="home-hero" id="home" aria-labelledby="home-hero-title">
    <img
        class="home-hero-image"
        src="{{ asset('assets/images/autosur-route-benin.webp') }}"
        srcset="{{ asset('assets/images/autosur-route-benin-768.webp') }} 768w, {{ asset('assets/images/autosur-route-benin.webp') }} 1536w"
        sizes="(min-width: 1440px) 1376px, 95vw"
        width="1536"
        height="1024"
        alt=""
        fetchpriority="high"
        decoding="async"
    >

    <div class="home-hero-copy">
        <h1 id="home-hero-title">{{ __('Vos véhicules, toujours en règle.') }}</h1>
        <p>{{ __('Assurance, TVM et visite technique au Bénin. Retrouvez vos documents et recevez vos rappels au même endroit.') }}</p>
        <a class="home-hero-cta" href="{{ $primaryCtaHref }}">
            {{ $primaryCtaLabel }} <i class="bi bi-arrow-right" aria-hidden="true"></i>
        </a>
    </div>
</section>

@include('public.partials.how-it-works')

@include('public.partials.why-autosur')

@include('public.partials.pathways')

@include('public.partials.technical-help')

@endsection
