@extends('layouts.client')

@section('header', __('Nouvelle demande'))

@section('breadcrumb')
    <x-breadcrumb :items="[
        ['label' => __('Mes prestations'), 'url' => route('client.requests.index')],
        ['label' => __('Nouvelle demande')],
    ]" />
@endsection

@section('content')
    @php
        $type = old('type_prestation', $selectedType);
        $vehicleId = old('vehicle_id', $selectedVehicleId);
    @endphp

    <div class="client-request-form">
        <form action="{{ route('client.requests.store') }}" method="POST" class="card content-card client-request-fields">
            @csrf
            <div>
                <label for="type_prestation" class="form-label fw-semibold">{{ __('Type de prestation') }}</label>
                <select id="type_prestation" name="type_prestation" class="form-select @error('type_prestation') is-invalid @enderror"
                        required @error('type_prestation') aria-invalid="true" aria-describedby="type-error" @enderror>
                    <option value="">{{ __('Sélectionnez le traitement attendu') }}</option>
                    @foreach (\App\Models\ServiceRequest::requestTypes() as $typeValue)
                        <option value="{{ $typeValue }}" @selected($type === $typeValue)>{{ __("client_portal.service_types.$typeValue") }}</option>
                    @endforeach
                </select>
                <x-input-error id="type-error" :messages="$errors->get('type_prestation')" />
            </div>

            <div>
                <label for="vehicle_id" class="form-label fw-semibold">{{ __('Véhicule concerné') }}</label>
                <select id="vehicle_id" name="vehicle_id" class="form-select @error('vehicle_id') is-invalid @enderror"
                        aria-describedby="vehicle-help @error('vehicle_id') vehicle-error @enderror"
                        @error('vehicle_id') aria-invalid="true" @enderror>
                    <option value="">{{ __('Aucun véhicule spécifique pour le moment') }}</option>
                    @foreach ($vehicles as $vehicle)
                        <option value="{{ $vehicle->id }}" @selected((string) $vehicleId === (string) $vehicle->id)>{{ implode(' · ', array_filter([\App\Models\Vehicle::typeLabel($vehicle->type_vehicule), $vehicle->immatriculation, trim($vehicle->make.' '.$vehicle->model)])) }}</option>
                    @endforeach
                </select>
                <p id="vehicle-help" class="form-text mb-0">
                    {{ __('client_portal.request_vehicle_help') }}
                    @if ($vehicles->isEmpty())
                        <a href="{{ route('vehicles.create') }}">{{ __('Ajouter un véhicule') }}</a>
                    @endif
                </p>
                <x-input-error id="vehicle-error" :messages="$errors->get('vehicle_id')" />
            </div>

            <div>
                <label for="description" class="form-label fw-semibold">{{ __('Description des besoins') }}</label>
                <textarea id="description" name="description" rows="4" maxlength="2000" required
                          class="form-control @error('description') is-invalid @enderror"
                          @error('description') aria-invalid="true" aria-describedby="description-error" @enderror>{{ old('description') }}</textarea>
                <x-input-error id="description-error" :messages="$errors->get('description')" />
            </div>

            <div class="d-flex gap-2 flex-wrap">
                <button type="submit" class="btn btn-primary fw-semibold">{{ __('Envoyer la demande') }}</button>
                <a href="{{ route('client.requests.index') }}" class="btn btn-outline-secondary">{{ __('Annuler') }}</a>
            </div>
        </form>

        <aside class="client-request-guide" aria-labelledby="client-request-guide-title">
            <h2 id="client-request-guide-title">{{ __('Ce qui se passe ensuite') }}</h2>
            <p>{{ __('client_portal.request_quote_help') }}</p>
            <a href="{{ route('client.requests.index') }}">{{ __('client_portal.my_requests') }}</a>
        </aside>
    </div>
@endsection
