@extends('layouts.client')

@section('header', __('Paiement annulé'))

@section('content')
    <div class="row justify-content-center">
        <div class="col-lg-6">
            <div class="card content-card text-center">
                <div class="card-body py-5">
                    <div class="d-flex align-items-center justify-content-center rounded-3 bg-warning bg-opacity-10 mx-auto mb-4" style="width:4rem;height:4rem;">
                        <i class="bi bi-exclamation-triangle-fill text-warning fs-3"></i>
                    </div>

                    <x-ui.badge status="warning" :label="__('Paiement interrompu')" class="mb-3" />

                    <h4 class="fw-bold mb-3">{{ __('Paiement annulé') }}</h4>
                    <p class="text-muted small">
                        {{ __('Le paiement a été interrompu avant confirmation. Vous pouvez en initier un nouveau depuis votre historique.') }}
                    </p>

                    <div class="d-flex flex-column flex-sm-row justify-content-center gap-2 mt-4">
                        <a href="{{ route('client.payments.create') }}" class="btn btn-primary fw-bold">
                            {{ __('Initier un paiement') }}
                        </a>
                        <a href="{{ route('client.payments.index') }}" class="btn btn-outline-secondary fw-semibold">
                            {{ __('Mes paiements') }}
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
