<x-guest-layout box-class="login-box libertas-auth-box-md">
    <div class="libertas-auth-form-intro">
        <h1>{{ __('Nouveau mot de passe') }}</h1>
        <p>{{ __('Veuillez définir votre nouveau mot de passe.') }}</p>
    </div>

    <form method="POST" action="{{ route('password.store') }}" class="libertas-auth-form">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <div class="libertas-auth-form-fields">
            {{-- Email --}}
            <div class="mb-3">
                <label for="email" class="form-label small fw-semibold text-secondary">
                    {{ __('Email') }}
                </label>
                <div class="input-group libertas-auth-input-group">
                    <span class="input-group-text">
                        <i class="bi bi-envelope"></i>
                    </span>
                    <input id="email" type="email" name="email"
                           value="{{ old('email', $request->email) }}"
                           required autocomplete="username"
                           class="form-control @error('email') is-invalid @enderror"
                           readonly>
                </div>
                <x-input-error class="mt-2" :messages="$errors->get('email')" />
            </div>

            <div class="row">
                {{-- Nouveau mot de passe --}}
                <div class="col-sm-6 mb-3">
                    <label for="password" class="form-label small fw-semibold text-secondary">
                        {{ __('Nouveau mot de passe') }}
                    </label>
                    <div class="input-group libertas-auth-input-group">
                        <span class="input-group-text">
                            <i class="bi bi-lock"></i>
                        </span>
                        <input id="password" type="password" name="password"
                               required autofocus autocomplete="new-password"
                               class="form-control @error('password') is-invalid @enderror"
                               aria-describedby="{{ $errors->has('password') ? 'reset-password-error reset-password-help' : 'reset-password-help' }}"
                               @error('password') aria-invalid="true" @enderror
                               placeholder="••••••••">
                    </div>
                    <x-input-error id="reset-password-error" class="mt-2" :messages="$errors->get('password')" />
                </div>

                {{-- Confirmer --}}
                <div class="col-sm-6 mb-3">
                    <label for="password_confirmation" class="form-label small fw-semibold text-secondary">
                        {{ __('Confirmer') }}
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
            <p id="reset-password-help" class="form-text mt-0 mb-0">{{ __('validation.password.guidance') }}</p>
        </div>

        <div class="libertas-auth-form-actions mt-4">
            <button type="submit" class="btn btn-primary w-100 libertas-auth-submit">
                {{ __('client_dashboard.save_password') }}
            </button>
        </div>
    </form>
</x-guest-layout>
