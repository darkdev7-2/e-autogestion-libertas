<x-guest-layout box-class="login-box libertas-auth-box-sm">
    <x-slot:showcase>
        <div class="libertas-auth-showcase-card">
            <div class="libertas-auth-showcase-copy">
                <span class="libertas-auth-showcase-kicker">{{ $showcaseKicker }}</span>
                <h2 class="libertas-auth-showcase-title">{{ $showcaseTitle }}</h2>
                <p class="libertas-auth-showcase-text">
                    {{ $showcaseText }}
                </p>
            </div>

            <div class="libertas-auth-showcase-dashboard">
                <div class="libertas-auth-mockup libertas-auth-mockup-main">
                    <div class="libertas-auth-mockup-header">
                        <span>{{ $mockupHeading }}</span>
                        <span class="libertas-auth-mockup-pill">{{ $mockupPill }}</span>
                    </div>
                    <div class="libertas-auth-mockup-bars" aria-hidden="true">
                        <span style="--bar-height: 58%"></span>
                        <span style="--bar-height: 42%"></span>
                        <span style="--bar-height: 76%"></span>
                        <span style="--bar-height: 34%"></span>
                        <span style="--bar-height: 64%"></span>
                        <span style="--bar-height: 49%"></span>
                    </div>
                    <div class="libertas-auth-mockup-list">
                        @foreach ($mockupItems as $item)
                            <div>
                                <strong>{{ $item['label'] }}</strong>
                                <span>{{ $item['value'] }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="libertas-auth-mockup libertas-auth-mockup-floating">
                    <div class="libertas-auth-mockup-chip"></div>
                    <strong>{{ $floatingPrimaryValue }}</strong>
                    <span>{{ $floatingPrimaryLabel }}</span>
                </div>

                <div class="libertas-auth-mockup libertas-auth-mockup-floating libertas-auth-mockup-floating-secondary">
                    <div class="libertas-auth-mini-ring" aria-hidden="true"></div>
                    <span>{{ $floatingSecondaryLabel }}</span>
                </div>
            </div>
        </div>
    </x-slot:showcase>

    <div class="libertas-auth-form-intro">
        <h1>{{ $formHeading }}</h1>
        <p>{{ $formIntro }}</p>
    </div>

    <x-auth-session-status class="mb-3" :status="session('status')" />

    <form method="POST" action="{{ route($loginActionRoute) }}" class="libertas-auth-form">
        @csrf

        <div class="libertas-auth-form-fields">
            <div class="mb-3">
                <label for="email" class="form-label small fw-semibold text-secondary">
                    {{ __('Email ou téléphone') }}
                </label>
                <div class="input-group libertas-auth-input-group">
                    <span class="input-group-text">
                        <i class="bi bi-person-badge"></i>
                    </span>
                    <input id="email"
                        type="text"
                        name="email"
                        value="{{ old('email') }}"
                        required
                        autofocus
                        autocomplete="username"
                        class="form-control @error('email') is-invalid @enderror"
                        placeholder="{{ __('votre@email.com') }}">
                </div>
                <x-input-error class="mt-2" :messages="$errors->get('email')" />
            </div>

            <div class="mb-3">
                <label for="password" class="form-label small fw-semibold text-secondary">
                    {{ __('Mot de passe') }}
                </label>
                <div class="input-group libertas-auth-input-group">
                    <span class="input-group-text">
                        <i class="bi bi-lock"></i>
                    </span>
                    <input id="password"
                        type="password"
                        name="password"
                        required
                        autocomplete="current-password"
                        class="form-control @error('password') is-invalid @enderror"
                        placeholder="••••••••">
                </div>
                <x-input-error class="mt-2" :messages="$errors->get('password')" />
            </div>

            <div class="row align-items-center mb-0">
                <div class="col-7">
                    <div class="form-check">
                        <input id="remember_me" type="checkbox" name="remember" class="form-check-input">
                        <label for="remember_me" class="form-check-label text-muted small">
                            {{ __('Se souvenir de moi') }}
                        </label>
                    </div>
                </div>

                @if (Route::has('password.request'))
                    <div class="col-5 text-end">
                        <a href="{{ route($forgotPasswordRoute) }}" class="small text-decoration-none">
                            {{ __('Mot de passe oublié ?') }}
                        </a>
                    </div>
                @endif
            </div>
        </div>

        <div class="libertas-auth-form-actions">
            <button type="submit" class="btn btn-primary w-100 libertas-auth-submit">
                {{ __('Se connecter') }}
            </button>

            @if ($showRegistrationPrompt && Route::has($registerRoute))
                <p class="text-center text-muted small mt-4 mb-0">
                    {{ __('Pas encore de compte ?') }}
                    <a href="{{ route($registerRoute) }}" class="fw-semibold text-decoration-none">
                        {{ __('Créer un compte') }}
                    </a>
                </p>
            @endif
        </div>
    </form>
</x-guest-layout>
