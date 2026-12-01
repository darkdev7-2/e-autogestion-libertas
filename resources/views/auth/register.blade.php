@php
    $selectedPlan = $plan === 'pro' ? 'pro' : 'starter';
    $planLabel = $selectedPlan === 'pro' ? __('Formule Pro') : __('Formule Starter');
@endphp

<x-guest-layout
    box-class="login-box libertas-auth-box-md libertas-auth-register-box"
    shell-class="libertas-auth-shell-register"
>
    <x-slot:showcase>
        <div class="libertas-auth-showcase-card libertas-auth-register-showcase">
            <div class="libertas-auth-showcase-copy">
                <span class="libertas-auth-showcase-kicker">{{ $planLabel }}</span>
                <h2 class="libertas-auth-showcase-title">{{ __('Votre espace AutoSûr commence ici') }}</h2>
                <p class="libertas-auth-showcase-text">
                    {{ __('Ajoutez votre premier véhicule, retrouvez vos pièces et laissez AutoSûr vous rappeler les bonnes dates.') }}
                </p>
            </div>

            <ul class="libertas-auth-register-benefits" aria-hidden="true">
                <li>
                    <strong>{{ __('Retrouvez vos pièces') }}</strong>
                    <span>{{ __('Assurance, visite technique et autres documents au même endroit.') }}</span>
                </li>
                <li>
                    <strong>{{ __('Recevez vos rappels') }}</strong>
                    <span>{{ __('Vous voyez ce qui approche avant l’urgence.') }}</span>
                </li>
            </ul>
        </div>
    </x-slot:showcase>

    <div class="libertas-auth-form-intro libertas-auth-register-intro">
        <span class="libertas-auth-register-plan">{{ $planLabel }}</span>
        <h1>{{ __('Créez votre compte AutoSûr') }}</h1>
        <p>{{ __('Ajoutez vos véhicules, retrouvez vos documents et laissez AutoSûr suivre vos échéances.') }}</p>
        @if(isset($referralSponsor) && $referralSponsor)
            <div class="alert alert-light border mt-3 mb-0 py-2 px-3 small text-start">
                <strong>{{ __('Code parrain détecté') }} :</strong>
                {{ __('vous rejoignez AutoSûr avec l’invitation de :name.', ['name' => $referralSponsor->name]) }}
            </div>
        @endif
    </div>

    <form method="POST" action="{{ route($registerActionRoute) }}" class="libertas-auth-form libertas-auth-register-form">
        @csrf

        <div class="libertas-auth-form-fields libertas-auth-register-fields">
            <div class="mb-3">
                <label for="name" class="form-label small fw-semibold text-secondary">
                    {{ __('Nom complet') }} <span class="text-danger">*</span>
                </label>
                <input
                    id="name"
                    type="text"
                    name="name"
                    value="{{ old('name') }}"
                    required
                    autofocus
                    autocomplete="name"
                    class="form-control @error('name') is-invalid @enderror"
                    placeholder="{{ __('Jean Dupont') }}"
                >
                <x-input-error class="mt-2" :messages="$errors->get('name')" />
            </div>

            <div class="row">
                <div class="col-sm-6 mb-3">
                    <label for="phone" class="form-label small fw-semibold text-secondary">
                        {{ __('Téléphone') }} <span class="text-danger">*</span>
                    </label>
                    <input
                        id="phone"
                        type="text"
                        name="phone"
                        value="{{ old('phone') }}"
                        required
                        autocomplete="tel"
                        class="form-control @error('phone') is-invalid @enderror"
                        placeholder="{{ __('+229 97 00 00 00') }}"
                    >
                    <x-input-error class="mt-2" :messages="$errors->get('phone')" />
                </div>

                <div class="col-sm-6 mb-3">
                    <label for="email" class="form-label small fw-semibold text-secondary">
                        {{ __('Email') }} <span class="text-danger">*</span>
                    </label>
                    <input
                        id="email"
                        type="email"
                        name="email"
                        value="{{ old('email') }}"
                        required
                        autocomplete="username"
                        class="form-control @error('email') is-invalid @enderror"
                        placeholder="{{ __('votre@email.com') }}"
                    >
                    <x-input-error class="mt-2" :messages="$errors->get('email')" />
                </div>
            </div>

            <div class="row">
                <div class="col-sm-6 mb-3">
                    <label for="password" class="form-label small fw-semibold text-secondary">
                        {{ __('Mot de passe') }} <span class="text-danger">*</span>
                    </label>
                    <input
                        id="password"
                        type="password"
                        name="password"
                        required
                        autocomplete="new-password"
                        class="form-control @error('password') is-invalid @enderror"
                        placeholder="••••••••"
                    >
                    <x-input-error class="mt-2" :messages="$errors->get('password')" />
                </div>

                <div class="col-sm-6 mb-3">
                    <label for="password_confirmation" class="form-label small fw-semibold text-secondary">
                        {{ __('Confirmation') }} <span class="text-danger">*</span>
                    </label>
                    <input
                        id="password_confirmation"
                        type="password"
                        name="password_confirmation"
                        required
                        autocomplete="new-password"
                        class="form-control @error('password_confirmation') is-invalid @enderror"
                        placeholder="••••••••"
                    >
                    <x-input-error class="mt-2" :messages="$errors->get('password_confirmation')" />
                </div>
            </div>
        </div>

        <p class="libertas-auth-register-password-note">
            {{ __('8 caractères minimum, avec 1 majuscule et 1 chiffre.') }}
        </p>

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
