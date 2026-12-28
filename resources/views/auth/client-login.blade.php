@extends('layouts.client-access')

@section('access-title', __('client_portal.login'))
@section('access-intro', __('client_portal.login_help'))

@section('access-form')
    <form method="POST" action="{{ route('client.login.store') }}" class="client-access-form">
        @csrf
        <div>
            <label for="email" class="form-label">{{ __('Email ou téléphone') }}</label>
            <input id="email" name="email" type="text" autocomplete="username" autocapitalize="none" required
                   value="{{ old('email', session('invitation_email')) }}"
                   class="form-control @error('email') is-invalid @enderror"
                   @error('email') aria-invalid="true" aria-describedby="client-login-error" @enderror>
            <x-input-error id="client-login-error" :messages="$errors->get('email')" />
        </div>
        <div>
            <label for="password" class="form-label">{{ __('Mot de passe') }}</label>
            <input id="password" name="password" type="password" autocomplete="current-password" required
                   class="form-control @error('password') is-invalid @enderror"
                   @error('password') aria-invalid="true" aria-describedby="client-password-error" @enderror>
            <x-input-error id="client-password-error" :messages="$errors->get('password')" />
        </div>
        <div class="client-access-options">
            <div class="form-check">
                <input id="remember_me" name="remember" type="checkbox" class="form-check-input" @checked(old('remember'))>
                <label for="remember_me" class="form-check-label">{{ __('Se souvenir de moi') }}</label>
            </div>
            <a href="{{ route('client.password.request') }}">{{ __('Mot de passe oublié ?') }}</a>
        </div>
        <button class="btn client-access-submit" type="submit">{{ __('Se connecter') }}</button>
    </form>
    @if (config('auth.client_sms_login'))
        <p class="mt-3 mb-0">
            <a href="{{ route('client.phone.access') }}">{{ __('client_phone.link') }}</a>
        </p>
    @endif
    <p class="client-access-secondary">
        {{ __('client_portal.registration_prompt') }}
        <a href="{{ route('client.register') }}">{{ __('Créer un compte') }}</a>
    </p>
@endsection
