@php($clientPortal = auth()->user()?->primaryRole() === 'client')
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $clientPortal ? __('client_portal.home') : config('app.name').' — '.__('Espace Partenaire') }}</title>
    <x-brand.favicons />
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Source+Sans+3:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap-icons/font/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/adminlte/css/adminlte.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/libertas/admin.css') }}?v={{ filemtime(public_path('vendor/libertas/admin.css')) }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @if ($clientPortal)
        <link rel="stylesheet" href="{{ asset('assets/css/client-portal.css') }}?v={{ filemtime(public_path('assets/css/client-portal.css')) }}">
    @endif
    @stack('styles')
</head>

<body class="adminlte-client {{ $clientPortal ? 'client-portal' : 'layout-fixed sidebar-expand-lg bg-body-tertiary' }}">
    <div class="app-wrapper">
        @include('client.partials.header')
        @if ($clientPortal)
            @include('client.partials.portal-navigation')
        @else
            @include('client.partials.sidebar')
        @endif

        <main class="app-main" id="client-main" tabindex="-1">
            <div class="app-content-header">
                <div class="{{ $clientPortal ? 'container' : 'container-fluid' }}">
                    <div class="row align-items-center g-3">
                        <div class="col-sm-6">
                            <h1 class="mb-0 h3 fw-bold text-dark">@yield('header')</h1>
                        </div>
                        <div class="col-sm-6 text-sm-end">
                            @hasSection('breadcrumb')
                                @yield('breadcrumb')
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <div class="app-content">
                <div class="{{ $clientPortal ? 'container' : 'container-fluid' }}">
                    @yield('content')
                </div>
            </div>
        </main>

        @include('client.partials.footer')
    </div>

    <x-session-timeout />
    <x-ui.toast-manager />
    <script>document.documentElement.dataset.adminTheme = 'adminlte';</script>
    <script src="{{ asset('vendor/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('vendor/adminlte/js/adminlte.min.js') }}"></script>
    @if ($clientPortal)
        <script src="{{ asset('assets/js/admin-tables.js') }}?v={{ filemtime(public_path('assets/js/admin-tables.js')) }}" defer></script>
    @endif
    @stack('scripts')
</body>

</html>
