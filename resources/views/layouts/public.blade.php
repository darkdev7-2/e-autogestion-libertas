<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="@yield('meta_description', __('Autosûr — Plateforme de gestion de documents automobiles au Bénin.'))">
    <title>@yield('title', 'Autosûr') — {{ __('Gestion Automobile') }}</title>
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
        /* Surcharges de brand */
        .ud-header {
            position: sticky;
            top: 0;
            left: auto;
            z-index: 99;
            background: rgba(255, 255, 255, 0.96);
            border-bottom: 1px solid rgba(220, 228, 243, 0.88);
            -webkit-backdrop-filter: none;
            backdrop-filter: none;
            transition: background-color 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease;
        }
        /* Fix hamburger invisible sur fond blanc */
        @media (max-width: 991px) {
          .navbar-toggler .toggler-icon {
            background-color: var(--autosur-ink-soft); /* gris foncé, visible sur fond blanc */
          }
        }
        .ud-header.sticky {
            position: sticky;
            top: 0;
            background: rgba(255, 255, 255, 0.98);
            box-shadow: 0 8px 28px rgba(17, 24, 39, .08);
            -webkit-backdrop-filter: none;
            backdrop-filter: none;
        }
        .navbar-brand img, .navbar-brand svg { height: 44px; width: auto; }
        .ud-header .navbar-nav .nav-item a { color: var(--autosur-ink-soft); font-weight: 500; }
        .ud-header.sticky .navbar-nav .nav-item a { color: var(--autosur-ink-soft); }
        .ud-header .navbar-nav .nav-item a:hover,
        .ud-header .navbar-nav .nav-item a.active { color: var(--autosur-blue); }
        .ud-header .btn-login { color: var(--autosur-ink-soft); font-weight: 600; background: transparent; border: none; }
        .ud-header .btn-login:hover { color: var(--autosur-coral); }
        .topbar {
            background: linear-gradient(90deg, var(--autosur-ink) 0%, var(--autosur-ink-soft) 100%);
            color: rgba(255,255,255,.7);
            font-size: 0.8rem;
        }
        .topbar a { color: rgba(255,255,255,.7); text-decoration: none; }
        .topbar a:hover { color: var(--autosur-coral); }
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
        .ud-footer {
            background:
                radial-gradient(circle at bottom left, rgba(242, 109, 74, 0.14), transparent 24%),
                linear-gradient(180deg, var(--autosur-ink) 0%, var(--autosur-ink-soft) 100%);
        }
        .ud-widget-desc,
        .ud-widget-links li,
        .ud-widget-links li a,
        .ud-footer-bottom,
        .ud-footer-bottom a {
            color: rgba(255, 255, 255, 0.72);
        }
        .ud-widget-title {
            color: #fff;
        }
        .ud-widget-links li a:hover,
        .ud-footer-bottom a:hover,
        .ud-widget-socials a:hover {
            color: var(--autosur-coral);
        }
        .ud-widget-socials a {
            border-color: rgba(255, 255, 255, 0.18);
            color: rgba(255, 255, 255, 0.82);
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
        .public-step-flow {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 2.25rem;
            align-items: start;
        }
        .public-step-item {
            position: relative;
            padding-top: 1.1rem;
            border-top: 1px solid rgba(220, 228, 243, 0.9);
        }
        .public-step-index {
            display: inline-block;
            margin-bottom: .85rem;
            font-size: .74rem;
            font-weight: 800;
            letter-spacing: .08em;
            text-transform: uppercase;
            color: var(--autosur-blue);
        }
        .public-step-item h3 {
            font-size: 1.15rem;
            line-height: 1.25;
            margin-bottom: .55rem;
            color: var(--autosur-ink);
        }
        .public-step-item p {
            margin: 0;
            color: var(--autosur-muted);
        }
        .public-pathways-shell {
            padding-top: 1rem;
        }
        .public-pathways-stage {
            display: grid;
            gap: 0;
            border-top: 1px solid rgba(220, 228, 243, 0.88);
        }
        .public-pathway {
            display: grid;
            grid-template-columns: 68px minmax(0, 1fr) auto;
            gap: 1.4rem 2rem;
            align-items: end;
            padding: 2rem 0;
            border-bottom: 1px solid rgba(220, 228, 243, 0.9);
            text-decoration: none;
        }
        .public-pathway--primary {
            grid-template-columns: 68px minmax(0, 1fr);
            align-items: start;
        }
        .public-pathway:last-child {
            padding-bottom: 0;
            border-bottom: 0;
        }
        .public-pathway-rank {
            color: rgba(47, 85, 212, 0.42);
            font-size: clamp(2rem, 3vw, 2.7rem);
            font-weight: 800;
            line-height: 1;
            letter-spacing: -0.05em;
        }
        .public-pathway-label {
            display: block;
            margin-bottom: .85rem;
            color: var(--autosur-blue);
            font-size: .74rem;
            font-weight: 800;
            letter-spacing: .08em;
            text-transform: uppercase;
        }
        .public-pathway-copy h3 {
            max-width: none;
            margin-bottom: .95rem;
            color: var(--autosur-ink);
            font-size: clamp(1.45rem, 1.95vw, 1.95rem);
            line-height: 1.08;
            letter-spacing: -0.05em;
            white-space: nowrap;
        }
        .public-pathway-copy p {
            margin-bottom: 0;
            color: var(--autosur-muted);
            max-width: 34rem;
            font-size: 1.05rem;
            line-height: 1.7rem;
        }
        .public-pathway-side {
            display: grid;
            justify-items: start;
            gap: 1rem;
        }
        .public-pathway--primary .public-pathway-side {
            grid-column: 2;
            margin-top: 1.4rem;
        }
        .public-pathway-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 1rem;
        }
        .public-pathway-benefits {
            color: var(--autosur-ink-soft);
            font-size: .95rem;
            font-weight: 600;
            letter-spacing: -0.01em;
        }
        .public-pathway-benefits span {
            color: rgba(47, 85, 212, 0.4);
            margin: 0 .35rem;
        }
        .public-pathway--secondary {
            align-items: center;
        }
        .public-pathway--secondary .public-pathway-copy p {
            max-width: 32rem;
        }
        .public-pathway-arrow {
            display: inline-flex;
            margin-top: .9rem;
            color: var(--autosur-blue);
            font-size: 1.5rem;
            font-weight: 500;
            transform: translateX(0);
            transition: transform 0.2s ease, color 0.2s ease;
        }
        .public-pathway--secondary:hover .public-pathway-arrow,
        .public-pathway--secondary:focus-visible .public-pathway-arrow {
            transform: translateX(4px);
            color: var(--autosur-blue-deep);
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
        .public-hero-stage {
            position: relative;
            padding: 1.25rem 0 4.5rem 1.5rem;
        }
        .public-hero-shot {
            position: relative;
            border-radius: 1.6rem;
            overflow: hidden;
            border: 1px solid rgba(220, 228, 243, 0.92);
            box-shadow: 0 24px 54px rgba(17, 24, 39, 0.12);
            background: linear-gradient(180deg, #ffffff 0%, #f8faff 100%);
        }
        .public-hero-shot--main {
            margin-left: 2.5rem;
        }
        .public-hero-shot--detail {
            position: absolute;
            left: 0;
            bottom: 0;
            width: 52%;
            background: #fff;
            box-shadow: 0 22px 48px rgba(17, 24, 39, 0.14);
        }
        .public-hero-shot-bar {
            display: flex;
            justify-content: space-between;
            gap: 1rem;
            align-items: center;
            padding: .95rem 1.15rem;
            background: rgba(17, 24, 39, 0.97);
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
        }
        .public-hero-shot-title {
            color: #fff;
            font-size: .92rem;
            font-weight: 700;
        }
        .public-hero-shot-status {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: .42rem .72rem;
            border-radius: 999px;
            background: rgba(242, 109, 74, 0.18);
            color: #fff;
            font-size: .74rem;
            font-weight: 800;
            letter-spacing: .04em;
            text-transform: uppercase;
        }
        .public-hero-shot-body {
            padding: 1.2rem;
        }
        .public-hero-statline {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: .8rem;
            margin-bottom: 1rem;
        }
        .public-hero-stat {
            padding: .95rem 1rem;
            border-radius: 1rem;
            background: #fff;
            border: 1px solid rgba(220, 228, 243, 0.96);
        }
        .public-hero-stat span {
            display: block;
            color: var(--autosur-muted);
            font-size: .74rem;
            font-weight: 700;
            letter-spacing: .05em;
            text-transform: uppercase;
        }
        .public-hero-stat strong {
            display: block;
            margin-top: .45rem;
            color: var(--autosur-ink);
            font-size: 1.65rem;
            line-height: 1;
        }
        .public-hero-shot-section {
            padding: 1rem;
            border-radius: 1.2rem;
            background: rgba(255, 255, 255, 0.84);
            border: 1px solid rgba(220, 228, 243, 0.92);
        }
        .public-hero-shot-head {
            display: flex;
            justify-content: space-between;
            gap: 1rem;
            align-items: center;
            margin-bottom: .85rem;
        }
        .public-hero-shot-head em {
            font-style: normal;
            color: var(--autosur-blue);
            font-size: .8rem;
            font-weight: 700;
        }
        .public-hero-section-label {
            display: inline-block;
            color: var(--autosur-blue);
            font-size: .72rem;
            font-weight: 800;
            letter-spacing: .08em;
            text-transform: uppercase;
        }
        .public-hero-deadline-list {
            display: grid;
            gap: .7rem;
        }
        .public-hero-deadline {
            display: flex;
            justify-content: space-between;
            gap: 1rem;
            align-items: center;
            padding: .9rem 1rem;
            border-radius: 1rem;
            background: #fff;
            border: 1px solid rgba(220, 228, 243, 0.9);
        }
        .public-hero-deadline strong {
            display: block;
            color: var(--autosur-ink);
            font-size: .95rem;
            margin-bottom: .15rem;
        }
        .public-hero-deadline span {
            color: var(--autosur-muted);
            font-size: .82rem;
        }
        .public-hero-deadline em {
            font-style: normal;
            font-size: .78rem;
            font-weight: 800;
            letter-spacing: .04em;
            text-transform: uppercase;
        }
        .public-hero-deadline--danger {
            border-color: rgba(242, 109, 74, 0.22);
        }
        .public-hero-deadline--danger em {
            color: var(--autosur-coral-deep);
        }
        .public-hero-deadline--warning {
            border-color: rgba(245, 158, 11, 0.2);
        }
        .public-hero-deadline--warning em {
            color: #b7791f;
        }
        .public-hero-document-card {
            display: flex;
            gap: .95rem;
            align-items: center;
            padding: 1rem;
            border-radius: 1.1rem;
            background: #fff;
            border: 1px solid rgba(220, 228, 243, 0.92);
        }
        .public-hero-document-icon {
            width: 2.75rem;
            height: 2.75rem;
            border-radius: .9rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: rgba(47, 85, 212, 0.1);
            color: var(--autosur-blue);
            font-size: 1.2rem;
            flex-shrink: 0;
        }
        .public-hero-document-card strong {
            display: block;
            color: var(--autosur-ink);
            font-size: .96rem;
            margin-bottom: .2rem;
        }
        .public-hero-document-card span {
            color: var(--autosur-muted);
            font-size: .82rem;
        }
        .public-hero-document-meta {
            display: grid;
            gap: .65rem;
            margin-top: .95rem;
        }
        .public-hero-document-meta span {
            position: relative;
            padding-left: .95rem;
            color: var(--autosur-ink-soft);
            font-size: .88rem;
            font-weight: 600;
        }
        .public-hero-document-meta span::before {
            content: '';
            position: absolute;
            left: 0;
            top: .45rem;
            width: .38rem;
            height: .38rem;
            border-radius: 999px;
            background: rgba(47, 85, 212, 0.42);
        }
        .public-hero-callout {
            position: absolute;
            right: 0;
            top: 0;
            max-width: 230px;
            padding: 1rem 1.05rem;
            border-radius: 1.1rem;
            background: #fff;
            border: 1px solid rgba(220, 228, 243, 0.94);
            box-shadow: 0 16px 36px rgba(17, 24, 39, 0.12);
        }
        .public-hero-callout strong {
            display: block;
            color: var(--autosur-ink);
            font-size: .92rem;
            margin-bottom: .25rem;
        }
        .public-hero-callout span {
            color: var(--autosur-muted);
            font-size: .85rem;
            display: block;
        }
        .wow {
            visibility: visible !important;
        }
        @media (max-width: 991px) {
            .public-anchor-rail {
                position: static;
            }
            .public-step-flow {
                grid-template-columns: 1fr;
            }
            .public-hero-stage {
                padding: .5rem 0 0;
            }
            .public-hero-shot--main {
                margin-left: 0;
            }
            .public-hero-shot--detail {
                position: static;
                width: auto;
                margin-top: 1rem;
            }
            .public-pathway {
                grid-template-columns: 48px minmax(0, 1fr);
                gap: 1rem 1.5rem;
                align-items: start;
            }
            .public-pathway-side {
                grid-column: 2;
            }
            .public-pathway-copy h3 {
                white-space: normal;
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
            .public-hero-statline {
                grid-template-columns: 1fr;
            }
            .public-hero-callout {
                position: static;
                max-width: none;
                margin-top: 1rem;
            }
            .public-hero-deadline {
                align-items: start;
                flex-direction: column;
            }
            .public-pathway {
                padding-bottom: 1.5rem;
            }
            .public-pathway-copy h3,
            .public-pathway--secondary .public-pathway-copy h3 {
                max-width: none;
                font-size: clamp(1.65rem, 9vw, 2.35rem);
                white-space: normal;
            }
            .public-pathway-copy p {
                font-size: 1rem;
                line-height: 1.6rem;
            }
            .public-pathway-side {
                gap: .85rem;
            }
            .public-pathway-benefits {
                font-size: .9rem;
            }
        }
    </style>

    @stack('styles')
</head>

<body>
    @php
        $publicViewer = auth()->user();
        $publicPortalRoute = null;
        $publicPortalLabel = null;

        if ($publicViewer?->hasAppRole('client')) {
            $publicPortalRoute = route('client.dashboard');
            $publicPortalLabel = __('Mon Espace');
        } elseif ($publicViewer?->isBackofficeUser()) {
            $publicPortalRoute = route('admin.dashboard');
            $publicPortalLabel = __('Administration');
        } elseif ($publicViewer?->isPartnerUser()) {
            $publicPortalRoute = route('partner.dashboard');
            $publicPortalLabel = __('Espace partenaire');
        }
    @endphp

    {{-- Barre supérieure --}}
    <div class="topbar py-2 px-3">
        <div class="container">
            <div class="d-flex justify-content-end align-items-center gap-4">
                <a href="{{ route('public.contact') }}">{{ __('Contact') }}</a>
                <a href="{{ route('home') }}#how-it-works">{{ __('Comment ça marche') }}</a>
                <span class="text-white text-opacity-25">|</span>
                <div class="d-flex gap-2">
                    <a href="{{ route('locale.switch', 'fr') }}"
                       class="{{ app()->getLocale() === 'fr' ? 'text-white fw-semibold' : '' }}">FR</a>
                    <span class="text-white text-opacity-25">/</span>
                    <a href="{{ route('locale.switch', 'en') }}"
                       class="{{ app()->getLocale() === 'en' ? 'text-white fw-semibold' : '' }}">EN</a>
                </div>
            </div>
        </div>
    </div>

    {{-- Navigation --}}
    <header class="ud-header">
        <div class="container">
            <div class="row">
                <div class="col-lg-12">
                    <nav class="navbar navbar-expand-lg">

                        {{-- Logo --}}
                        <a class="navbar-brand" href="{{ route('home') }}">
                            <x-brand.logo variant="horizontal" alt="{{ __('Autosûr') }}" />
                        </a>

                        {{-- Toggler mobile --}}
                        <button class="navbar-toggler" aria-label="{{ __('Menu') }}">
                            <span class="toggler-icon"></span>
                            <span class="toggler-icon"></span>
                            <span class="toggler-icon"></span>
                        </button>

                        {{-- Menu --}}
                        <div class="navbar-collapse">
                            <ul id="nav" class="navbar-nav mx-auto">
                                <li class="nav-item">
                                    <a href="{{ route('home') }}#how-it-works"
                                       class="{{ request()->routeIs('home') ? 'active' : '' }}">
                                        {{ __('Accueil') }}
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="{{ route('public.solutions.fleet') }}"
                                       class="{{ request()->routeIs('public.solutions*') ? 'active' : '' }}">
                                        {{ __('Entreprises') }}
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="{{ route('public.technical-visit') }}"
                                       class="{{ request()->routeIs('public.technical-visit*') ? 'active' : '' }}">
                                        {{ __('Visite technique') }}
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="{{ route('public.tarifs') }}"
                                       class="{{ request()->routeIs('public.tarifs') ? 'active' : '' }}">
                                        {{ __('Tarifs') }}
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="{{ route('public.contact') }}"
                                       class="{{ request()->routeIs('public.contact') ? 'active' : '' }}">
                                        {{ __('Contact') }}
                                    </a>
                                </li>
                            </ul>

                            {{-- CTA --}}
                            <div class="navbar-btn d-flex align-items-center gap-2">
                                @auth
                                    @if ($publicPortalRoute && $publicPortalLabel)
                                        <a href="{{ $publicPortalRoute }}" class="ud-main-btn ud-base-btn">
                                            <i class="bi bi-grid-1x2-fill me-1"></i>{{ $publicPortalLabel }}
                                        </a>
                                    @endif
                                @else
                                    <a href="{{ route('client.login') }}" class="btn-login px-3">
                                        {{ __('Connexion') }}
                                    </a>
                                    <a href="{{ route('client.register') }}" class="ud-main-btn ud-base-btn">
                                        {{ __('Créer un compte') }}
                                    </a>
                                @endauth
                            </div>
                        </div>

                    </nav>
                </div>
            </div>
        </div>
    </header>

    {{-- Contenu --}}
    <main>
        @yield('content')
    </main>

    {{-- Footer --}}
    <footer class="ud-footer wow fadeInUp" data-wow-delay=".15s">
        <div class="ud-footer-widgets">
            <div class="container">
                <div class="row">

                    {{-- Marque --}}
                    <div class="col-xl-3 col-lg-4 col-md-6">
                        <div class="ud-widget">
                            <a href="{{ route('home') }}" class="ud-footer-logo">
                                <x-brand.logo variant="horizontal" alt="{{ __('Autosûr') }}" style="filter: brightness(0) invert(1); height:40px; width:auto;" />
                            </a>
                            <p class="ud-widget-desc">
                                {{ __("L'expertise au service de votre mobilité. Une solution technologique pour simplifier la gestion de vos documents automobiles au Bénin.") }}
                            </p>
                            <ul class="ud-widget-socials">
                                <li>
                                    <a href="#" aria-label="Facebook"><i class="lni lni-facebook-filled"></i></a>
                                </li>
                                <li>
                                    <a href="#" aria-label="WhatsApp"><i class="lni lni-whatsapp"></i></a>
                                </li>
                                <li>
                                    <a href="#" aria-label="LinkedIn"><i class="lni lni-linkedin-original"></i></a>
                                </li>
                            </ul>
                        </div>
                    </div>

                    {{-- Solutions --}}
                    <div class="col-xl-2 col-lg-2 col-md-6 col-sm-6">
                        <div class="ud-widget">
                            <h5 class="ud-widget-title">{{ __('Solutions') }}</h5>
                            <ul class="ud-widget-links">
                                <li><a href="{{ route('public.solutions') }}#particuliers">{{ __('Particuliers') }}</a></li>
                                <li><a href="{{ route('public.solutions.fleet') }}">{{ __('Gestion de flotte') }}</a></li>
                                <li><a href="{{ route('public.solutions') }}#documents">{{ __('Assurances & documents') }}</a></li>
                                <li><a href="{{ route('public.solutions') }}#rappels">{{ __('Rappels automatiques') }}</a></li>
                            </ul>
                        </div>
                    </div>

                    {{-- Entreprise --}}
                    <div class="col-xl-2 col-lg-2 col-md-6 col-sm-6">
                        <div class="ud-widget">
                            <h5 class="ud-widget-title">{{ __('Ressources') }}</h5>
                            <ul class="ud-widget-links">
                                <li><a href="{{ route('home') }}#why-autosur">{{ __('Pourquoi AutoSûr') }}</a></li>
                                <li><a href="{{ route('public.tarifs') }}">{{ __('Tarifs') }}</a></li>
                                <li><a href="{{ route('public.contact') }}">{{ __('Nous contacter') }}</a></li>
                                <li><a href="{{ route('public.contact') }}#faq">{{ __('FAQ') }}</a></li>
                                <li><a href="{{ route('public.legal') }}">{{ __('Mentions légales') }}</a></li>
                                <li><a href="{{ route('public.privacy') }}">{{ __('Confidentialité') }}</a></li>
                            </ul>
                        </div>
                    </div>

                    {{-- Contact --}}
                    <div class="col-xl-3 col-lg-4 col-md-6">
                        <div class="ud-widget">
                            <h5 class="ud-widget-title">{{ __('Contact') }}</h5>
                            <ul class="ud-widget-links">
                                <li>
                                    <i class="lni lni-map-marker me-2"></i>{{ __('Cotonou, Bénin') }}
                                </li>
                                <li>
                                    <i class="lni lni-phone me-2"></i>+229 00 00 00 00
                                </li>
                                <li>
                                    <i class="lni lni-envelope me-2"></i>contact@myautosur.bj
                                </li>
                                <li>
                                    <i class="lni lni-globe me-2"></i>myautosur.bj
                                </li>
                            </ul>
                        </div>
                    </div>

                    {{-- Compte --}}
                    <div class="col-xl-2 col-lg-2 col-md-6 col-sm-6">
                        <div class="ud-widget">
                            <h5 class="ud-widget-title">{{ __('Mon Compte') }}</h5>
                            <ul class="ud-widget-links">
                                @auth
                                    @if ($publicPortalRoute && $publicPortalLabel)
                                        <li><a href="{{ $publicPortalRoute }}">{{ $publicPortalLabel }}</a></li>
                                    @endif
                                @else
                                    <li><a href="{{ route('client.login') }}">{{ __('Connexion') }}</a></li>
                                    <li><a href="{{ route('client.register') }}">{{ __('Créer un compte') }}</a></li>
                                @endauth
                            </ul>
                        </div>
                    </div>

                </div>
            </div>
        </div>

        <div class="ud-footer-bottom">
            <div class="container">
                <div class="row">
                    <div class="col-md-8">
                        <ul class="ud-footer-bottom-left">
                            <li><a href="{{ route('public.privacy') }}">{{ __('Confidentialité') }}</a></li>
                            <li><a href="{{ route('public.legal') }}">{{ __('Mentions légales') }}</a></li>
                            <li><a href="{{ route('public.contact') }}#faq">{{ __('FAQ') }}</a></li>
                        </ul>
                    </div>
                    <div class="col-md-4">
                        <p class="ud-footer-bottom-right">
                            &copy; {{ date('Y') }} Autosûr. {{ __('Tous droits réservés.') }}
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </footer>

    {{-- Back to top --}}
    <a href="javascript:void(0)" class="back-to-top">
        <i class="lni lni-chevron-up"></i>
    </a>

    @include('partials.cookie-consent')

    <script src="{{ asset('vendor/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('vendor/play/js/wow.min.js') }}"></script>
    <script src="{{ asset('vendor/play/js/public.js') }}"></script>

    @stack('scripts')
</body>

</html>
