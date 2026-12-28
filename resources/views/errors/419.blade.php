<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ __('session_recovery.expired') }} · AutoSûr</title>
    <x-brand.favicons />
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap-icons/font/bootstrap-icons.min.css') }}">
    <style>
        body { min-height: 100vh; display: grid; place-items: center; padding: 1rem; background: #f4f6fb; color: #142341; }
        main { width: min(100%, 30rem); }
        .recovery-logo { width: 11rem; max-width: 90%; height: auto; }
        .recovery-card { padding: clamp(1.25rem, 5vw, 2rem); border: 1px solid #dce5f3; border-radius: 1rem; background: #fff; }
        .recovery-icon { display: inline-grid; place-items: center; width: 2.75rem; height: 2.75rem; border-radius: .65rem; background: #edf3ff; color: #2446b7; }
        .recovery-action { --bs-btn-bg: #2446b7; --bs-btn-border-color: #2446b7; --bs-btn-hover-bg: #193883; --bs-btn-hover-border-color: #193883; }
    </style>
</head>
<body>
    <main aria-labelledby="session-expired-title">
        <a href="{{ route('home') }}" class="d-inline-block mb-3">
            <x-brand.logo variant="horizontal" class="recovery-logo" alt="AutoSûr" />
        </a>
        <div class="recovery-card">
            <span class="recovery-icon mb-3" aria-hidden="true"><i class="bi bi-clock-history"></i></span>
            <h1 id="session-expired-title" class="h4 fw-bold mb-2">{{ __('session_recovery.expired') }}</h1>
            <p class="mb-4 text-secondary">{{ __('session_recovery.action_interrupted') }}</p>
            <div class="d-flex align-items-center flex-wrap gap-2 gap-sm-3">
                <a href="{{ $recoveryUrl }}" class="btn btn-primary recovery-action fw-semibold">{{ $action }}</a>
                <a href="{{ route('home') }}" class="btn btn-link">{{ __('session_recovery.home') }}</a>
            </div>
        </div>
    </main>
</body>
</html>
