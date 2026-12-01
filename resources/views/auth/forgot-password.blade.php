<x-guest-layout box-class="login-box libertas-auth-box-sm">
    <div class="libertas-auth-form-intro">
        <h1>{{ $pageTitle }}</h1>
        <p>{{ $pageIntro }}</p>
    </div>

    <x-auth-session-status class="mb-3" :status="session('status')" />

    <form method="POST" action="{{ route($submitRoute) }}" class="libertas-auth-form">
        @csrf

        <div class="libertas-auth-form-fields">
            <div class="mb-3">
                <label for="email" class="form-label small fw-semibold text-secondary">
                    {{ __('Email') }}
                </label>
                <div class="input-group libertas-auth-input-group">
                    <span class="input-group-text">
                        <i class="bi bi-envelope"></i>
                    </span>
                    <input id="email" 
                        type="email" 
                        name="email" 
                        value="{{ old('email') }}"
                        required 
                        autofocus
                        class="form-control @error('email') is-invalid @enderror"
                        placeholder="{{ __('votre@email.com') }}">
                </div>
                <x-input-error class="mt-2" :messages="$errors->get('email')" />
            </div>
        </div>

        <div class="libertas-auth-form-actions mt-4">
            <button type="submit" class="btn btn-primary w-100 libertas-auth-submit">
                {{ __('Envoyer le lien de réinitialisation') }}
            </button>

            <div class="text-center mt-4">
                <a href="{{ route($loginRoute) }}" class="small text-muted text-decoration-none">
                    <i class="bi bi-arrow-left me-1"></i> {{ __('Retour à la connexion') }}
                </a>
            </div>
        </div>
    </form>
</x-guest-layout>
