@extends('layouts.client')

@section('header', __('Demande de renouvellement'))

@section('breadcrumb')
    <x-breadcrumb :items="[
        ['label' => __('Notifications'), 'url' => route('client.notifications.index')],
        ['label' => __('Renouvellement')],
    ]" />
@endsection

@section('content')
    <div class="row">
        <div class="col-lg-8">
            <div class="card content-card shadow-sm">
                <div class="card-body p-3 p-sm-4">
                    <h2 class="h5 fw-bold mb-2">{{ $document->vehicleDocumentLabel() }}</h2>
                    <p class="text-muted mb-0">{{ __('Le montant sera validé par l’équipe avant que vous puissiez payer.') }}</p>

                    <dl class="mt-3 mb-4">
                        <dt>{{ __('Véhicule concerné') }}</dt>
                        <dd class="text-break">{{ $document->vehicle->immatriculation }} · {{ $document->vehicle->make }} {{ $document->vehicle->model }}</dd>
                        <dt>{{ __('Date d’expiration') }}</dt>
                        <dd class="mb-0">
                            <time datetime="{{ $document->expiry_date->toDateString() }}">{{ $document->expiry_date->format('d/m/Y') }}</time>
                        </dd>
                    </dl>

                    <form id="renewal-request" method="POST" action="{{ route('client.requests.renewal.store', $document) }}">
                        @csrf
                        <input type="hidden" name="expiry_date" value="{{ $document->expiry_date->toDateString() }}">
                        <x-input-error :messages="$errors->get('expiry_date')" class="mb-3" />

                        <div class="mb-4">
                            <label for="description" class="form-label fw-semibold">{{ __('Description de la demande') }}</label>
                            <textarea
                                id="description"
                                name="description"
                                rows="4"
                                maxlength="2000"
                                required
                                class="form-control @error('description') is-invalid @enderror"
                                @error('description') aria-describedby="description-error" aria-invalid="true" @enderror
                            >{{ old('description', __('Renouvellement de la pièce « :document » expirée le :date.', [
                                'document' => $document->vehicleDocumentLabel(),
                                'date' => $document->expiry_date->format('d/m/Y'),
                            ])) }}</textarea>
                            @error('description')
                                <div class="invalid-feedback" id="description-error">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="d-grid d-sm-flex gap-2">
                            <button type="submit" class="btn btn-primary fw-semibold">{{ __('Demander un devis') }}</button>
                            <a href="{{ route('client.notifications.index') }}" class="btn btn-outline-secondary">{{ __('Retour aux notifications') }}</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
