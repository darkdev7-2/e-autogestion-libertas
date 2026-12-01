<x-guest-layout box-class="login-box libertas-auth-box-md">
    <div class="libertas-auth-form-intro">
        <h1>{{ __('Créer un compte') }}</h1>
        <p>{{ __('Rejoignez-nous pour gérer vos véhicules facilement.') }}</p>
    </div>

    <form method="POST" action="{{ route($registerActionRoute) }}" class="libertas-auth-form">
        @csrf

        <div class="libertas-auth-form-fields">
            {{-- Nom --}}
            <div class="mb-3">
                <label for="name" class="form-label small fw-semibold text-secondary">
                    {{ __('Nom complet') }} <span class="text-danger">*</span>
                </label>
                <div class="input-group libertas-auth-input-group">
                    <span class="input-group-text">
                        <i class="bi bi-person"></i>
                    </span>
                    <input id="name" type="text" name="name" value="{{ old('name') }}"
                           required autofocus autocomplete="name"
                           class="form-control @error('name') is-invalid @enderror"
                           placeholder="{{ __('Jean Dupont') }}">
                </div>
                <x-input-error class="mt-2" :messages="$errors->get('name')" />
            </div>

            {{-- Téléphone --}}
            <div class="mb-3">
                <label for="phone" class="form-label small fw-semibold text-secondary">
                    {{ __('Téléphone') }} <span class="text-danger">*</span>
                </label>
                <div class="input-group libertas-auth-input-group">
                    <span class="input-group-text">
                        <i class="bi bi-telephone"></i>
                    </span>
                    <input id="phone" type="text" name="phone" value="{{ old('phone') }}"
                           required autocomplete="tel"
                           class="form-control @error('phone') is-invalid @enderror"
                           placeholder="{{ __('+229 97 00 00 00') }}">
                </div>
                <x-input-error class="mt-2" :messages="$errors->get('phone')" />
            </div>

            {{-- Email --}}
            <div class="mb-3">
                <label for="email" class="form-label small fw-semibold text-secondary">
                    {{ __('Email') }} <span class="text-danger">*</span>
                </label>
                <div class="input-group libertas-auth-input-group">
                    <span class="input-group-text">
                        <i class="bi bi-envelope"></i>
                    </span>
                    <input id="email" type="email" name="email" value="{{ old('email') }}"
                           required autocomplete="username"
                           class="form-control @error('email') is-invalid @enderror"
                           placeholder="{{ __('votre@email.com') }}">
                </div>
                <x-input-error class="mt-2" :messages="$errors->get('email')" />
            </div>

            <div class="row">
                {{-- Mot de passe --}}
                <div class="col-sm-6 mb-3">
                    <label for="password" class="form-label small fw-semibold text-secondary">
                        {{ __('Mot de passe') }} <span class="text-danger">*</span>
                    </label>
                    <div class="input-group libertas-auth-input-group">
                        <span class="input-group-text">
                            <i class="bi bi-lock"></i>
                        </span>
                        <input id="password" type="password" name="password"
                               required autocomplete="new-password"
                               class="form-control @error('password') is-invalid @enderror"
                               placeholder="••••••••">
                    </div>
                    <div class="form-text small">{{ __('Min 8 car., 1 majuscule, 1 chiffre.') }}</div>
                    <x-input-error class="mt-2" :messages="$errors->get('password')" />
                </div>

                {{-- Confirmer --}}
                <div class="col-sm-6 mb-3">
                    <label for="password_confirmation" class="form-label small fw-semibold text-secondary">
                        {{ __('Confirmer') }} <span class="text-danger">*</span>
                    </label>
                    <div class="input-group libertas-auth-input-group">
                        <span class="input-group-text">
                            <i class="bi bi-lock-fill"></i>
                        </span>
                        <input id="password_confirmation" type="password" name="password_confirmation"
                               required autocomplete="new-password"
                               class="form-control"
                               placeholder="••••••••">
                    </div>
                    <x-input-error class="mt-2" :messages="$errors->get('password_confirmation')" />
                </div>
            </div>
        </div>

        <div class="libertas-auth-form-actions mt-2">
            <button type="submit" class="btn btn-primary w-100 libertas-auth-submit">
                {{ __('Créer mon compte') }}
            </button>

            <p class="text-center text-muted small mt-4 mb-0">
                {{ __('Déjà inscrit ?') }}
                <a href="{{ route($loginRoute) }}" class="fw-semibold text-decoration-none">
                    {{ __('Se connecter') }}
                </a>
            </p>
        </div>
    </form>
</x-guest-layout>
