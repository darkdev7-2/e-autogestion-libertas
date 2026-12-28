@extends('layouts.client-access')

@section('access-title', __('Mot de passe oublié ?'))
@section('access-intro', __('client_portal.reset_help'))

@section('access-form')
    <form method="POST" action="{{ route('client.password.email') }}" class="client-access-form">
        @csrf
        <div>
            <label for="email" class="form-label">{{ __('Email') }}</label>
            <input id="email" name="email" type="email" autocomplete="email" required
                   value="{{ old('email') }}"
                   class="form-control @error('email') is-invalid @enderror"
                   @error('email') aria-invalid="true" aria-describedby="client-recovery-error" @enderror>
            <x-input-error id="client-recovery-error" :messages="$errors->get('email')" />
        </div>
        <button class="btn client-access-submit" type="submit">{{ __('Envoyer le lien de réinitialisation') }}</button>
    </form>
    @if (config('auth.client_sms_login'))
        <p class="mt-3 mb-0">
            <a href="{{ route('client.phone.access') }}">{{ __('client_phone.link') }}</a>
        </p>
    @endif
    <p class="client-access-secondary">
        <a href="{{ route('client.login') }}"><i class="bi bi-arrow-left" aria-hidden="true"></i> {{ __('Retour à la connexion') }}</a>
    </p>
@endsection
