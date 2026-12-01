<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'Autosûr') }}</title>
    <x-brand.favicons />

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Source+Sans+3:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap-icons/font/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/adminlte/css/adminlte.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/libertas/admin.css') }}?v={{ filemtime(public_path('vendor/libertas/admin.css')) }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])

</head>

<body class="hold-transition libertas-auth-page bg-body-tertiary">
    <div class="libertas-auth-shell {{ isset($showcase) ? 'libertas-auth-shell-with-showcase' : 'libertas-auth-shell-centered' }} {{ $shellClass }}">
        <section class="libertas-auth-primary">
            <div class="{{ $boxClass }}">
                <div class="login-logo libertas-auth-logo mb-4">
                    <a href="{{ url('/') }}" class="text-decoration-none libertas-auth-lockup">
                        <x-brand.logo
                            variant="stacked"
                            class="libertas-auth-logo-image"
                            alt="Logo AUTO SUR"
                        />
                    </a>
                    <p class="libertas-auth-tagline mb-0">{{ __('Gestion Assurances & Visites Techniques') }}</p>
                </div>

                <div class="{{ isset($showcase) ? 'libertas-auth-card' : 'card card-outline card-primary libertas-auth-card shadow-sm border-0' }}">
                    @if ($pageTitle || $pageSubtitle)
                        <div class="card-header border-0 text-center pb-0 pt-4 px-4 bg-transparent">
                            @if ($pageTitle)
                                <h1 class="h3 fw-bold text-dark mb-2">{{ $pageTitle }}</h1>
                            @endif

                            @if ($pageSubtitle)
                                <p class="text-muted mb-0 libertas-auth-page-subtitle">{{ $pageSubtitle }}</p>
                            @endif
                        </div>
                    @endif

                    <div class="{{ isset($showcase) ? 'py-2' : 'card-body login-card-body px-4 py-4 px-sm-5' }}">
                        {{ $slot }}
                    </div>
                </div>

                <p class="text-center text-muted small mt-3 mb-0">
                    &copy; {{ date('Y') }} {{ __('Autosûr. Tous droits réservés.') }}
                </p>
            </div>
        </section>

        @isset($showcase)
            <aside class="libertas-auth-showcase">
                {{ $showcase }}
            </aside>
        @endisset
    </div>

    <script src="{{ asset('vendor/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('vendor/adminlte/js/adminlte.min.js') }}"></script>
</body>

</html>
