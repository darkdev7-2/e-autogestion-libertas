@extends('layouts.client-access')

@section('access-layout', 'single')
@section('access-title', __('client_phone.title'))
@section('access-intro', __($confirm ? 'client_phone.sent' : 'client_phone.intro'))

@section('access-form')
    @if ($signedIn ?? false)
        <form action="{{ route('logout') }}" method="post">
            @csrf
            <button type="submit" class="btn client-access-submit">{{ __('client_phone.reconnect') }}</button>
        </form>
    @else
        <form method="post" action="{{ route($confirm ? 'client.phone.reset' : 'client.phone.send') }}" class="client-access-form">
            @csrf
            @if ($confirm)
                <div>
                    <label for="code" class="form-label">{{ __('client_login_code.sms_label') }}</label>
                    <input id="code" name="code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" required class="form-control">
                    <x-input-error :messages="$errors->get('code')" />
                </div>
                @foreach (['password' => __('Mot de passe'), 'password_confirmation' => __('Confirmer le mot de passe')] as $field => $label)
                    <div>
                        <label for="{{ $field }}" class="form-label">{{ $label }}</label>
                        <input id="{{ $field }}" name="{{ $field }}" type="password" autocomplete="new-password" minlength="8" required class="form-control">
                        <x-input-error :messages="$errors->get($field)" />
                    </div>
                @endforeach
                <p class="form-text mb-0">{{ __('8 caractères minimum, avec 1 majuscule et 1 chiffre.') }}</p>
            @else
                <div>
                    <label for="phone" class="form-label">{{ __('Téléphone') }}</label>
                    <input type="tel" id="phone" name="phone" autocomplete="tel" required value="{{ old('phone') }}" class="form-control" placeholder="+229 01 97 12 34 56">
                    <x-input-error :messages="$errors->get('phone')" />
                </div>
            @endif
            <button class="btn client-access-submit" type="submit">{{ __($confirm ? 'client_phone.save' : 'client_phone.send') }}</button>
        </form>
        <p class="client-access-secondary">
            @if ($confirm)
                <a href="{{ route('client.phone.access') }}">{{ __('client_phone.retry') }}</a> ·
            @endif
            <a href="{{ route('client.login') }}">{{ __('client_login_code.back') }}</a>
        </p>
    @endif
@endsection
