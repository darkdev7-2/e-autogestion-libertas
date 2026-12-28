@extends('layouts.client-access')

@section('access-title', __('Vérifiez votre email'))
@section('access-intro', __('client_portal.verify_help', ['email' => $verificationEmail]))

@section('access-form')
    @if (session('warning'))
        <div class="alert alert-warning" role="alert">{{ session('warning') }}</div>
    @endif

    <div class="client-access-next">
        <i class="bi bi-car-front" aria-hidden="true"></i>
        <div>
            <strong>{{ __('client_portal.registration_vehicle') }}</strong>
            <p>{{ __('client_portal.verify_next') }}</p>
        </div>
    </div>

    <form class="client-access-form mt-4" method="POST" action="{{ route('verification.send') }}">
        @csrf
        <button class="btn client-access-submit" type="submit">{{ __('Renvoyer un lien de vérification') }}</button>
    </form>
    <form class="client-access-secondary" method="POST" action="{{ route('logout') }}">
        @csrf
        <button class="btn btn-outline-secondary" type="submit">{{ __('Se déconnecter') }}</button>
    </form>
@endsection
