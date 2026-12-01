@extends('layouts.client')

@section('header', __('Paiement initié'))

@section('content')
    <div class="row justify-content-center">
        <div class="col-lg-6">
            <div class="card content-card text-center">
                <div class="card-body py-5">
                    <div class="d-flex align-items-center justify-content-center rounded-3 bg-success bg-opacity-10 mx-auto mb-4" style="width:4rem;height:4rem;">
                        <i class="bi bi-check-circle-fill text-success fs-3"></i>
                    </div>

                    <x-ui.badge status="success" :label="__('Paiement en cours de confirmation')" class="mb-3" />

                    <h4 class="fw-bold mb-3">{{ __('Demande envoyée') }}</h4>
                    <p class="text-muted small">
                        {{ __('Votre paiement a été transmis à la passerelle. Votre historique se mettra à jour automatiquement après confirmation du webhook ou de la synchronisation planifiée.') }}
                    </p>

                    <div class="d-flex flex-column flex-sm-row justify-content-center gap-2 mt-4">
                        <a href="{{ route('client.payments.index') }}" class="btn btn-primary fw-bold">
                            {{ __('Voir mes paiements') }}
                        </a>
                        <a href="{{ route('client.dashboard') }}" class="btn btn-outline-secondary fw-semibold">
                            {{ __('Tableau de bord') }}
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
