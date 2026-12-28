@extends('layouts.admin')

@section('header', __('commercial.register_client'))
@section('page-summary', __('commercial.register_help'))

@section('breadcrumb')
    <x-breadcrumb :home-url="route('commercial.dashboard')" :items="[
        ['label' => __('commercial.my_submissions'), 'url' => route('commercial.submissions.index')],
        ['label' => __('commercial.register_client')],
    ]" />
@endsection

@section('content')
    @php
        $sections = [
            __('commercial.contact_details') => [
                ['last_name', __('Nom'), 'text', 120, true],
                ['first_names', __('commercial.first_names'), 'text', 120, true],
                ['email', __('client_phone.optional_email'), 'email', 255, false],
                ['phone', __('Téléphone'), 'tel', 30, true],
                ['city', __('Ville'), 'text', 100, false],
                ['address', __('Adresse'), 'text', 255, false],
            ],
            __('commercial.vehicle_details') => [
                ['type_vehicule', __('Type de véhicule'), 'select', null, true],
                ['immatriculation', __('Immatriculation'), 'text', 20, true],
                ['make', __('Marque'), 'text', 120, true],
                ['model', __('Modèle'), 'text', 120, true],
                ['year', __('Année'), 'number', null, false],
                ['vin', __('Numéro de châssis'), 'text', 120, false],
            ],
        ];
    @endphp

    <div class="pb-4">
        <div class="card admin-form-card">
            <form method="POST" action="{{ route('commercial.clients.store') }}" autocomplete="off">
                @csrf
                <div class="card-body">
                    <div class="row g-4">
                        @foreach ($sections as $label => $fields)
                            <fieldset class="col-xl-6">
                                <legend class="float-none h6 fw-semibold mb-3">{{ $label }}</legend>
                                <div class="row g-3">
                                    @foreach ($fields as [$field, $label, $type, $max, $required])
                                        <div class="col-sm-6">
                                            <label for="client-{{ $field }}" class="form-label fw-semibold">
                                                {{ $label }} @if ($required)<span class="text-danger" aria-hidden="true">*</span>@endif
                                            </label>
                                            @if ($type === 'select')
                                                <select id="client-{{ $field }}" name="{{ $field }}" required
                                                        @class(['form-select', 'is-invalid' => $errors->has($field)])
                                                        @if ($errors->has($field)) aria-invalid="true" aria-describedby="client-{{ $field }}-error" @endif>
                                                    <option value="">{{ __('commercial.select_vehicle_type') }}</option>
                                                    @foreach (\App\Models\CommercialClientSubmission::VEHICLE_TYPES as $code => $vehicleType)
                                                        <option value="{{ $code }}" @selected(old($field) === $code)>{{ __($vehicleType) }}</option>
                                                    @endforeach
                                                </select>
                                            @else
                                                <input id="client-{{ $field }}" name="{{ $field }}" type="{{ $type }}"
                                                       @if ($max) maxlength="{{ $max }}" @endif
                                                       @if ($type === 'number') min="1980" max="{{ now()->year + 1 }}" @endif
                                                       value="{{ is_scalar(old($field)) ? old($field) : '' }}" @required($required)
                                                       @class(['form-control', 'is-invalid' => $errors->has($field)])
                                                       @if ($errors->has($field)) aria-invalid="true" aria-describedby="client-{{ $field }}-error"
                                                       @elseif ($field === 'email') aria-describedby="client-email-help" @endif>
                                            @endif
                                            @error($field)
                                                <div class="invalid-feedback" id="client-{{ $field }}-error">{{ $message }}</div>
                                            @enderror
                                            @if ($field === 'email' && ! $errors->has($field))
                                                <div class="form-text" id="client-email-help">{{ __('commercial.email_optional') }}</div>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            </fieldset>
                        @endforeach
                    </div>
                </div>
                <div class="card-footer d-flex flex-wrap justify-content-end gap-2 bg-white">
                    <a class="btn btn-outline-secondary" href="{{ route('commercial.submissions.index') }}">{{ __('Annuler') }}</a>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-send" aria-hidden="true"></i> {{ __('commercial.register_submit') }}
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection
