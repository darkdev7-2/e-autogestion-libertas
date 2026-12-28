@props(['title', 'intro', 'backHref', 'backLabel'])

<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $title }} · {{ __('admin_auth.area') }} | AutoSûr</title>
    <x-brand.favicons />
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap-icons/font/bootstrap-icons.min.css') }}">
    <x-brand.outfit-font />
    <link rel="stylesheet" href="{{ asset('assets/css/admin-login.css') }}?v={{ filemtime(public_path('assets/css/admin-login.css')) }}">
    <script defer src="{{ asset('assets/js/admin-login.js') }}?v={{ filemtime(public_path('assets/js/admin-login.js')) }}"></script>
</head>
<body class="admin-login-page autosur-outfit">
    <main class="admin-login-layout">
        <section class="admin-login-primary" aria-labelledby="admin-login-title">
            <div class="admin-login-top">
                <a class="admin-login-back" href="{{ $backHref }}">
                    <i class="bi bi-chevron-left" aria-hidden="true"></i>
                    {{ $backLabel }}
                </a>
            </div>

            <div class="admin-login-content">
                <div class="admin-login-mobile-brand">
                    <x-brand.logo variant="icon" alt="" width="32" height="32" />
                    <span>AutoSûr</span>
                </div>

                <header class="admin-login-intro">
                    <h1 id="admin-login-title">{{ $title }}</h1>
                    <p>{{ $intro }}</p>
                </header>

                @if (session('status'))
                    <p class="admin-login-status" role="status">{{ session('status') }}</p>
                @endif

                {{ $slot }}
            </div>
        </section>

        <aside class="admin-login-brand" aria-label="AutoSûr">
            <div>
                <div class="admin-login-lockup">
                    <x-brand.logo variant="icon" alt="" width="48" height="48" />
                    <span>AutoSûr</span>
                </div>
                <p>{{ __('admin_auth.area') }}</p>
            </div>
        </aside>
    </main>

    <button type="button" id="admin-theme-toggle" class="admin-login-theme" aria-pressed="false"
            aria-label="{{ __('admin_auth.dark_mode') }}" hidden>
        <i class="bi bi-moon-stars" aria-hidden="true"></i>
        <i class="bi bi-sun" aria-hidden="true"></i>
    </button>
</body>
</html>
