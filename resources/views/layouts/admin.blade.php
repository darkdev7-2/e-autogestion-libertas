<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name') }} — {{ trim($__env->yieldContent('header', __('Administration'))) }}</title>
    <x-brand.favicons />
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap-icons/font/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/adminlte/css/adminlte.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/libertas/admin.css') }}?v={{ filemtime(public_path('vendor/libertas/admin.css')) }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="{{ asset('assets/css/admin-ui.css') }}?v={{ filemtime(public_path('assets/css/admin-ui.css')) }}">
    @stack('styles')
    <x-brand.outfit-font />
</head>

<body class="adminlte-admin layout-fixed sidebar-expand-lg bg-body-tertiary autosur-outfit @yield('body-class')">
    <div class="app-wrapper">
        @include('admin.partials.header')
        @include('admin.partials.sidebar')

        <main class="app-main" id="main">
            <div class="app-content-header">
                <div class="container-fluid admin-page-header">
                    @hasSection('breadcrumb')
                        <div class="admin-page-context">
                            @yield('breadcrumb')
                        </div>
                    @endif
                    <div class="admin-page-heading">
                        <h1>@yield('header', __('Administration'))</h1>
                        @hasSection('page-summary')
                            <p>@yield('page-summary')</p>
                        @endif
                    </div>
                    @hasSection('page-actions')
                        <div class="admin-page-actions">@yield('page-actions')</div>
                    @endif
                </div>
            </div>

            <div class="app-content">
                <div class="container-fluid admin-workspace">
                    @yield('content')
                </div>
            </div>
        </main>

        @include('admin.partials.footer')
    </div>

    @hasSection('uses-edit-dialog')
        @include('admin.partials.edit-dialog')
    @endif
    <x-session-timeout />
    @sectionMissing('inline-feedback')
        <x-ui.toast-manager />
    @endif
    <script>document.documentElement.dataset.adminTheme = 'adminlte';</script>
    <script src="{{ asset('vendor/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('vendor/adminlte/js/adminlte.min.js') }}"></script>
    <script src="{{ asset('assets/js/admin-tables.js') }}?v={{ filemtime(public_path('assets/js/admin-tables.js')) }}" defer></script>
    @stack('scripts')
</body>

</html>
