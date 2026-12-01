<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('404 — Page introuvable · Autosûr') }}</title>
    <x-brand.favicons />
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap-icons/font/bootstrap-icons.min.css') }}">
    <style>
        body { font-family: 'Inter', system-ui, sans-serif; background-color: #f4f6f9; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 1.5rem; }
        .error-code { font-size: 6rem; font-weight: 800; line-height: 1; color: #e5e7eb; }
    </style>
</head>
<body>
    <div class="text-center" style="max-width: 440px; width: 100%;">

        <a href="/" class="d-inline-flex justify-content-center text-decoration-none mb-4">
            <x-brand.logo variant="horizontal" class="h-auto" style="width: 220px;" alt="Logo AUTO SUR" />
        </a>

        <div class="card border-0 shadow-sm rounded-4 px-4 py-5">
            <div class="d-flex align-items-center justify-content-center rounded-3 bg-primary bg-opacity-10 mx-auto mb-4" style="width:4rem;height:4rem;">
                <i class="bi bi-emoji-frown fs-3 text-primary"></i>
            </div>
            <p class="error-code mb-2">404</p>
            <h1 class="h4 fw-bold mb-3">{{ __('Page introuvable') }}</h1>
            <p class="text-muted small mb-4">
                {{ __("La page que vous recherchez n'existe pas ou a été déplacée.") }}
            </p>
            @php $route = auth()->check() ? route(auth()->user()->dashboardRouteName()) : '/'; @endphp
            <a href="{{ $route }}" class="btn btn-primary fw-bold">
                <i class="bi bi-arrow-left me-1"></i>{{ __("Retour à l'accueil") }}
            </a>
        </div>

        <p class="text-muted small mt-4">&copy; {{ date('Y') }} {{ __('Autosûr. Tous droits réservés.') }}</p>
    </div>
</body>
</html>
