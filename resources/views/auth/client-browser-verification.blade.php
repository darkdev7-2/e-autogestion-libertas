@extends('layouts.client-access')

@section('access-layout', 'single')
@section('access-title', __('client_login_code.title'))
@section('access-intro', __($sms ? 'client_login_code.sms_intro' : 'client_login_code.intro', ['email' => $destination]))

@section('access-form')
    <form method="POST" action="{{ route('client.login.challenge.verify') }}" class="client-access-form">
        @csrf
        <div>
            <label for="login-code" class="form-label">{{ __($sms ? 'client_login_code.sms_label' : 'client_login_code.label') }}</label>
            <input id="login-code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code"
                   pattern="[0-9]{6}" maxlength="6" required class="form-control @error('code') is-invalid @enderror"
                   @error('code') aria-invalid="true" aria-describedby="login-code-error" @enderror>
            <x-input-error id="login-code-error" :messages="$errors->get('code')" />
        </div>
        <div class="form-check">
            <input class="form-check-input" id="trust-browser" name="trust_browser" type="checkbox" value="1" checked
                   aria-describedby="trust-browser-help">
            <label class="form-check-label" for="trust-browser">{{ __('client_login_code.trust') }}</label>
            <div class="form-text" id="trust-browser-help">{{ __('client_login_code.shared_browser') }}</div>
        </div>
        <button class="btn client-access-submit" type="submit">{{ __('client_login_code.submit') }}</button>
    </form>
    <form method="POST" action="{{ route('client.login.challenge.resend') }}" class="client-access-secondary">
        @csrf
        <button type="submit" class="btn btn-link p-0">{{ __('client_login_code.resend') }}</button>
    </form>
    <p class="client-access-secondary"><a href="{{ route('client.login') }}">{{ __('client_login_code.back') }}</a></p>
@endsection
