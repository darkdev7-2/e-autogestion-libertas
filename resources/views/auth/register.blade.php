@extends('layouts.client-access')

@section('access-layout', 'single')
@section('access-title', __('Créez votre compte AutoSûr'))
@section('access-intro')
    <span class="client-registration-plan">{{ $plan === 'pro' ? __('Formule Pro') : __('Formule Starter') }}</span>
@endsection

@section('access-form')
    @php
        $smsLogin = config('auth.client_sms_login');
        $fields = [
            'name' => [__('Nom complet'), 'text', 'name'],
            'phone' => [__('Téléphone'), 'tel', 'tel'],
            'email' => [$smsLogin ? __('client_phone.optional_email') : __('Email'), 'email', 'email'],
            'password' => [__('Mot de passe'), 'password', 'new-password'],
            'password_confirmation' => [__('Confirmer le mot de passe'), 'password', 'new-password'],
        ];
    @endphp

    <form method="POST" action="{{ route($registerActionRoute) }}" class="client-access-form client-registration-form">
        @csrf

        @if ($referralSponsor)
            <p class="alert alert-light border small mb-0">{{ __('vous rejoignez AutoSûr avec l’invitation de :name.', ['name' => $referralSponsor->name]) }}</p>
        @endif

        <div class="client-registration-fields">
            @foreach ($fields as $field => [$label, $type, $autocomplete])
                <div @class(['client-registration-wide' => $field === 'email'])>
                    <label for="{{ $field }}" class="form-label">{{ $label }}</label>
                    <input id="{{ $field }}" name="{{ $field }}" type="{{ $type }}" autocomplete="{{ $autocomplete }}" @required($field !== 'email' || ! $smsLogin)
                           @if ($type !== 'password') value="{{ old($field) }}" @else minlength="8" @endif
                           class="form-control @error($field) is-invalid @enderror"
                           @if ($errors->has($field)) aria-invalid="true" @endif
                           @if ($field === 'password' || $errors->has($field))
                               aria-describedby="{{ trim(($field === 'password' ? 'registration-password-help ' : '').($errors->has($field) ? $field.'-error' : '')) }}"
                           @endif>
                    <x-input-error id="{{ $field }}-error" :messages="$errors->get($field)" />
                </div>
            @endforeach
            <p id="registration-password-help" class="form-text client-registration-wide mb-0">{{ __('8 caractères minimum, avec 1 majuscule et 1 chiffre.') }}</p>
        </div>

        <details class="client-registration-code" @if (old('commercial_code', $commercialCode) || $errors->has('commercial_code')) open @endif>
            <summary>{{ __('commercial.registration_code') }}</summary>
            <label for="commercial_code" class="visually-hidden">{{ __('commercial.registration_code') }}</label>
            <input id="commercial_code" name="commercial_code" type="text" maxlength="12" autocapitalize="characters" autocomplete="off"
                   value="{{ old('commercial_code', $commercialCode) }}"
                   class="form-control mt-2 @error('commercial_code') is-invalid @enderror"
                   @error('commercial_code') aria-invalid="true" aria-describedby="registration-code-error" @enderror>
            <x-input-error id="registration-code-error" :messages="$errors->get('commercial_code')" />
        </details>

        <div class="client-registration-actions">
            <button class="btn client-access-submit" type="submit">
                {{ __('Créer mon compte') }} <i class="bi bi-arrow-right" aria-hidden="true"></i>
            </button>
            <p>{{ __('Déjà inscrit ?') }} <a href="{{ route($loginRoute) }}">{{ __('Se connecter') }}</a></p>
        </div>
    </form>

    <div class="client-registration-next">
        <h2>{{ __('client_portal.registration_next') }}</h2>
        <ol role="list">
            <li><i class="bi bi-envelope-check" aria-hidden="true"></i> {{ __($smsLogin ? 'client_phone.confirm_contact' : 'client_portal.registration_verify') }}</li>
            <li><i class="bi bi-car-front" aria-hidden="true"></i> {{ __('client_portal.registration_vehicle') }}</li>
        </ol>
    </div>
@endsection
