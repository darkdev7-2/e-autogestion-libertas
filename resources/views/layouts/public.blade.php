<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @php
        $seo = app(\App\Services\PublicSeoSettings::class)->forRoute(request()->route()?->getName(), app()->getLocale());
    @endphp
    @if ($seo)
        <meta name="description" content="{{ $seo['description'] }}">
        <title>{{ $seo['title'] }}</title>
    @else
        <meta name="description" content="@yield('meta_description', __('Autosûr — Plateforme de gestion de documents automobiles au Bénin.'))">
        <title>@yield('title', 'AutoSûr')</title>
    @endif
    <x-brand.favicons />

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Source+Sans+3:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap-icons/font/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/play/css/lineicons.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/play/css/animate.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/play/css/ud-styles.css') }}">

    <style>
        :root {
            --autosur-blue: #2f55d4;
            --autosur-blue-deep: #2446b7;
            --autosur-coral: #f26d4a;
            --autosur-coral-deep: #d95a3c;
            --autosur-ink: #111827;
            --autosur-ink-soft: #1d2436;
            --autosur-surface: #f6f7fb;
            --autosur-line: #dce4f3;
            --autosur-muted: #667089;
        }

        body {
            background:
                radial-gradient(circle at top, rgba(47, 85, 212, 0.08), transparent 30%),
                linear-gradient(180deg, #ffffff 0%, var(--autosur-surface) 100%);
            color: var(--autosur-ink-soft);
            font-family: 'Source Sans 3', system-ui, sans-serif;
        }
        /* Classes manquantes dans Play Bootstrap */
        .ud-banner-buttons { list-style: none; padding: 0; display: flex; flex-wrap: wrap; gap: 12px; justify-content: center; margin-top: 2rem; }
        .ud-banner-buttons li { display: inline-block; }
        .ud-banner-content p {
            color: var(--autosur-muted);
            font-size: 1rem;
            margin-top: 1rem;
        }
        .ud-main-btn.ud-base-btn,
        .ud-base-btn {
            background: linear-gradient(135deg, var(--autosur-blue) 0%, var(--autosur-blue-deep) 100%);
            border: 0;
            border-radius: 999px;
            box-shadow: 0 18px 30px rgba(47, 85, 212, 0.18);
            color: #fff;
        }
        .ud-main-btn.ud-base-btn:hover,
        .ud-base-btn:hover {
            background: linear-gradient(135deg, var(--autosur-blue-deep) 0%, #1d3a97 100%);
            color: #fff;
            transform: translateY(-1px);
        }
        /* ud-page-banner background override — couleur par défaut si non spécifiée */
        .ud-page-banner {
            background:
                radial-gradient(circle at top right, rgba(242, 109, 74, 0.14), transparent 24%),
                radial-gradient(circle at top left, rgba(47, 85, 212, 0.12), transparent 28%),
                linear-gradient(180deg, rgba(255, 255, 255, 1) 0%, rgba(246, 247, 251, 1) 100%);
        }
        .ud-page-banner .ud-banner-content {
            text-align: left;
            max-width: 100%;
            margin: 0;
        }
        .ud-page-banner .ud-banner-content h1 {
            color: var(--autosur-ink);
            font-size: clamp(2.3rem, 4vw, 4.2rem);
            font-weight: 800;
            line-height: 1.05;
            letter-spacing: -0.04em;
            max-width: 12ch;
        }
        .ud-page-banner .public-kicker {
            background: rgba(47, 85, 212, 0.09);
        }
        .ud-page-banner .public-anchor-link {
            background: rgba(255, 255, 255, 0.88);
        }
        .public-kicker {
            display: inline-flex;
            align-items: center;
            gap: .55rem;
            padding: .55rem .9rem;
            border-radius: 999px;
            background: rgba(47, 85, 212, 0.10);
            color: var(--autosur-blue);
            font-size: .85rem;
            font-weight: 700;
            letter-spacing: .04em;
            text-transform: uppercase;
        }
        .public-kicker::before {
            content: none;
        }
        .public-lead {
            font-size: 1.125rem;
            line-height: 1.75rem;
            color: var(--autosur-muted);
        }
        .public-proof-list {
            list-style: none;
            padding: 0;
            margin: 0;
            display: grid;
            gap: .9rem;
        }
        .public-proof-list li {
            display: flex;
            gap: .85rem;
            align-items: flex-start;
            color: var(--autosur-ink-soft);
        }
        .public-proof-dot {
            width: 1.75rem;
            height: 1.75rem;
            flex-shrink: 0;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 999px;
            background: rgba(47, 85, 212, 0.12);
            color: var(--autosur-blue);
            font-size: .85rem;
        }
        .public-pill-row {
            display: flex;
            flex-wrap: wrap;
            gap: .75rem;
        }
        .public-pill {
            display: inline-flex;
            align-items: center;
            gap: .5rem;
            padding: .7rem 1rem;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.14);
            border: 1px solid rgba(255, 255, 255, 0.22);
            color: #fff;
            font-size: .95rem;
            font-weight: 600;
        }
        .public-pill--light {
            background: #fff;
            border-color: rgba(47, 85, 212, 0.12);
            color: var(--autosur-ink-soft);
        }
        .public-metric-strip {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 1rem;
        }
        .public-metric-card {
            padding: 1.15rem 1.1rem;
            border-radius: 1.25rem;
            background: rgba(255, 255, 255, 0.12);
            border: 1px solid rgba(255, 255, 255, 0.12);
            backdrop-filter: blur(8px);
        }
        .public-metric-card--light {
            background: #fff;
            border-color: rgba(220, 228, 243, 0.9);
            box-shadow: 0 18px 40px rgba(17, 24, 39, 0.06);
        }
        .public-metric-label {
            font-size: .8rem;
            font-weight: 700;
            letter-spacing: .04em;
            text-transform: uppercase;
            color: rgba(255, 255, 255, 0.72);
        }
        .public-metric-card--light .public-metric-label {
            color: var(--autosur-muted);
        }
        .public-metric-value {
            display: block;
            margin-top: .45rem;
            font-size: 1.8rem;
            font-weight: 800;
            line-height: 1;
            color: #fff;
        }
        .public-metric-card--light .public-metric-value {
            color: var(--autosur-ink);
        }
        .public-metric-note {
            display: block;
            margin-top: .55rem;
            font-size: .92rem;
            color: rgba(255, 255, 255, 0.72);
        }
        .public-metric-card--light .public-metric-note {
            color: var(--autosur-muted);
        }
        .public-section-shell {
            padding: 2rem 0;
            background: transparent;
            border: 0;
            border-top: 1px solid rgba(220, 228, 243, 0.85);
            border-bottom: 1px solid rgba(220, 228, 243, 0.85);
            box-shadow: none;
            border-radius: 0;
        }
        .public-story-card {
            height: 100%;
            border: 0;
            border-top: 1px solid rgba(220, 228, 243, 0.92);
            background: transparent;
            padding: 1.15rem 0 0;
            box-shadow: none;
            border-radius: 0;
        }
        .public-story-card h3,
        .public-story-card h4 {
            color: var(--autosur-ink);
        }
        .public-story-card p {
            color: var(--autosur-muted);
            margin-bottom: 0;
        }
        .public-story-card--tinted {
            background: linear-gradient(90deg, rgba(47, 85, 212, 0.08) 0%, rgba(47, 85, 212, 0) 100%);
            border-top: 0;
            border-left: 3px solid rgba(47, 85, 212, 0.18);
            border-radius: 1rem;
            padding: 1rem 1.1rem 1rem 1.25rem;
        }
        .public-anchor-rail {
            position: sticky;
            top: 88px;
            z-index: 20;
            padding: 1rem 0;
            border-radius: 0;
            background: rgba(255, 255, 255, 0.88);
            border-top: 1px solid rgba(220, 228, 243, 0.92);
            border-bottom: 1px solid rgba(220, 228, 243, 0.92);
            box-shadow: none;
            backdrop-filter: blur(6px);
        }
        .public-anchor-link {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: .8rem 1rem;
            border-radius: 999px;
            border: 1px solid rgba(220, 228, 243, 0.92);
            color: var(--autosur-ink-soft);
            font-weight: 600;
            text-decoration: none;
            transition: all .2s ease;
        }
        .public-anchor-link:hover {
            border-color: rgba(47, 85, 212, 0.28);
            color: var(--autosur-blue);
            transform: translateY(-1px);
        }
        .public-callout {
            border-radius: 1.5rem;
            padding: 1.35rem 1.4rem;
            background: linear-gradient(135deg, rgba(47, 85, 212, 0.08) 0%, rgba(242, 109, 74, 0.08) 100%);
            border: 1px solid rgba(220, 228, 243, 0.9);
        }
        .public-callout strong {
            color: var(--autosur-ink);
        }
        .public-line-list {
            list-style: none;
            padding: 0;
            margin: 0;
            display: grid;
            gap: 1rem;
        }
        .public-line-list li {
            padding-bottom: 1rem;
            border-bottom: 1px solid rgba(220, 228, 243, 0.88);
        }
        .public-line-list li:last-child {
            padding-bottom: 0;
            border-bottom: 0;
        }
        .public-line-list strong {
            display: block;
            margin-bottom: .3rem;
            color: var(--autosur-ink);
            font-size: 1rem;
        }
        .public-editorial-note {
            padding-left: 1.1rem;
            border-left: 3px solid rgba(47, 85, 212, 0.18);
        }
        .public-editorial-note p:last-child {
            margin-bottom: 0;
        }
        .public-contact-stack {
            display: grid;
            gap: 1.25rem;
        }
        .public-contact-row {
            display: flex;
            gap: 1rem;
            align-items: flex-start;
            padding-bottom: 1.25rem;
            border-bottom: 1px solid rgba(220, 228, 243, 0.88);
        }
        .public-contact-row:last-child {
            padding-bottom: 0;
            border-bottom: 0;
        }
        .public-contact-row h6 {
            font-size: 1rem;
            color: var(--autosur-ink);
            margin-bottom: .2rem;
        }
        .public-form-shell {
            border-radius: 1.5rem;
            padding: 2rem;
            background: #fff;
            box-shadow: 0 18px 40px rgba(17, 24, 39, 0.05);
        }
        .wow {
            visibility: visible !important;
        }
        @media (max-width: 991px) {
            .public-anchor-rail {
                position: static;
            }
        }
        @media (max-width: 767px) {
            .public-metric-strip {
                grid-template-columns: 1fr;
            }
            .public-section-shell {
                padding: 1.5rem 0;
            }
            .public-kicker {
                font-size: .78rem;
            }
            .public-lead {
                font-size: 1rem;
                line-height: 1.6rem;
            }
            .public-form-shell {
                padding: 1.5rem;
            }
        }
    </style>

    <link rel="stylesheet" href="{{ asset('assets/css/public-layout.css') }}">

    @stack('styles')
</head>

<body id="page-top" tabindex="-1">
    @php
        $publicViewer = auth()->user();
        $publicPortalRoute = null;
        $publicPortalLabel = null;

        if ($publicViewer?->hasAppRole('client')) {
            $publicPortalRoute = route('client.dashboard');
            $publicPortalLabel = __('client_portal.home');
        } elseif ($publicViewer?->isBackofficeUser()) {
            $publicPortalRoute = route('admin.dashboard');
            $publicPortalLabel = __('Administration');
        } elseif ($publicViewer?->isPartnerUser()) {
            $publicPortalRoute = route('partner.dashboard');
            $publicPortalLabel = __('Espace partenaire');
        }
    @endphp

    @include('public.partials.header')

    <main id="public-main" tabindex="-1">
        @yield('content')
    </main>

    @include('public.partials.footer')

    <a href="#page-top" class="site-back-to-top" aria-label="{{ __('Retour en haut') }}" hidden>
        <i class="bi bi-arrow-up" aria-hidden="true"></i>
    </a>

    @include('partials.cookie-consent')

    <script src="{{ asset('vendor/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('vendor/play/js/wow.min.js') }}"></script>
    <script src="{{ asset('vendor/play/js/public.js') }}"></script>

    @stack('scripts')
</body>

</html>
