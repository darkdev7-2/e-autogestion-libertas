<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('Maintenance en cours — Autosûr') }}</title>
    <x-brand.favicons />
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap-icons/font/bootstrap-icons.min.css') }}">
    <style>
        body { font-family: 'Inter', system-ui, sans-serif; background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%); min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 1.5rem; }
        @keyframes pulse { 0%, 100% { opacity: 1; } 50% { opacity: .5; } }
        .pulse { animation: pulse 2s cubic-bezier(0.4,0,0.6,1) infinite; }
    </style>
</head>
<body>
    <div class="text-center text-white" style="max-width: 480px; width: 100%;">

        <div class="mb-5">
            <x-brand.logo variant="horizontal" class="h-auto" style="width: 240px;" alt="Logo AUTO SUR" />
        </div>

        <h1 class="fw-bold fs-2 mb-3">{{ __('Maintenance en cours') }}</h1>

        <p class="text-white text-opacity-75 mb-4">
            {{ __("Nous effectuons actuellement une mise à jour importante de la plateforme pour améliorer votre expérience.") }}
        </p>

        <div class="rounded-3 p-4 mb-5" style="background:rgba(255,255,255,0.06); border: 1px solid rgba(255,255,255,0.1);">
            <p class="small mb-0 text-white text-opacity-75">
                <span class="fw-bold text-warning">{{ __('Note :') }}</span>
                {{ __('Le service sera rétabli très prochainement. Vos données sont en sécurité.') }}
            </p>
        </div>

        <p class="small text-white text-opacity-50">&copy; {{ date('Y') }} {{ __('Autosûr. Tous droits réservés.') }}</p>
    </div>
</body>
</html>
