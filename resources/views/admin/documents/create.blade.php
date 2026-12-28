@extends('layouts.admin')

@section('header', isset($parentDocument) ? __('Renouveler un document') : __('Ajouter un document'))

@section('breadcrumb')
    <x-breadcrumb :items="[
        ['label' => __('Documents'), 'url' => route('admin.documents.index')],
        ['label' => isset($parentDocument) ? __('Renouvellement') : __('Nouveau document')],
    ]" />
@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/admin-document-form.css') }}?v={{ filemtime(public_path('assets/css/admin-document-form.css')) }}">
@endpush

@push('scripts')
    <script src="{{ asset('assets/js/admin-document-form.js') }}?v={{ filemtime(public_path('assets/js/admin-document-form.js')) }}" defer></script>
@endpush

@section('content')
    @php
        $renewalVehicle = $parentDocument->vehicle ?? null;
        $queryVehicle = request()->query('vehicle_id');
        $sourceVehicle = is_string($queryVehicle) && ctype_digit($queryVehicle)
            ? $vehicles->firstWhere('id', (int) $queryVehicle)
            : null;
        $cancelUrl = $sourceVehicle ? route('admin.vehicles.show', $sourceVehicle) : route('admin.documents.index');
        $initialVehicle = old('vehicle_id', $sourceVehicle?->id);
        $renewalStart = ($parentDocument->expiry_date ?? null)?->copy()->addDay()->toDateString();
        $startDescription = trim(($renewalStart ? 'document-start-help ' : '').($errors->has('start_date') ? 'document-start-error' : ''));
        $insuranceByVehicle = array_fill_keys($vehiclesWithAssurance, true);
        $inputValue = static function (string $field, string $default = ''): string {
            $value = old($field, $default);

            return is_scalar($value) ? (string) $value : '';
        };
        $types = [
            'assurance' => __('Assurance'),
            'visite_technique' => __('Visite technique'),
            'vignette' => __('Vignette (TVM)'),
            'carte_grise' => __('Carte grise'),
            'permis' => __('Permis de conduire'),
            'autre' => __('Autre'),
        ];
    @endphp

    @if($vehicles->isEmpty() && !$renewalVehicle)
        <x-ui.empty-state class="admin-card document-form" icon="bi-car-front"
                          :title="__('Pas de véhicule disponible')"
                          :description="__('Ajoutez un véhicule avant d’enregistrer un document.')">
            @can('create', \App\Models\Vehicle::class)
                <a href="{{ route('admin.vehicles.create') }}" class="btn btn-primary">
                    {{ __('Ajouter un véhicule') }}
                </a>
            @endcan
            <a href="{{ $cancelUrl }}" class="btn btn-outline-secondary">{{ __('Annuler') }}</a>
        </x-ui.empty-state>
    @else
        <form method="POST" action="{{ route('documents.store') }}" enctype="multipart/form-data"
              class="admin-card document-form" data-admin-document-form
              data-expiry-cutoff="{{ now(config('libertas.timezone_display'))->subYearNoOverflow()->toDateString() }}">
            @csrf

            <section class="document-form-section" aria-labelledby="document-identity-heading">
                <h2 id="document-identity-heading"><i class="bi bi-car-front" aria-hidden="true"></i> {{ __('Véhicule et document') }}</h2>

                @if($renewalVehicle)
                    <dl class="document-form-renewal">
                        <div>
                            <dt>{{ __('Véhicule concerné') }}</dt>
                            <dd>{{ $renewalVehicle->immatriculation }} · {{ $renewalVehicle->make }} {{ $renewalVehicle->model }}</dd>
                        </div>
                        <div>
                            <dt>{{ __('Type de document') }}</dt>
                            <dd>{{ $types[$parentDocument->type] ?? __('Document') }}</dd>
                        </div>
                    </dl>
                    <input type="hidden" name="vehicle_id" value="{{ $renewalVehicle->id }}"
                           data-type="{{ strtolower($renewalVehicle->type_vehicule) }}"
                           data-has-assurance="{{ isset($insuranceByVehicle[$renewalVehicle->id]) ? '1' : '0' }}">
                    <input type="hidden" name="type" value="{{ $parentDocument->type }}">
                    @error('vehicle_id')<p class="document-form-error">{{ $message }}</p>@enderror
                    @error('type')<p class="document-form-error">{{ $message }}</p>@enderror
                @else
                    <div class="document-form-fields document-form-vehicle-fields">
                        <div data-vehicle-search hidden>
                            <label for="document_vehicle_search" class="form-label">{{ __('Rechercher un véhicule') }}</label>
                            <div class="document-form-search">
                                <i class="bi bi-search" aria-hidden="true"></i>
                                <input type="search" id="document_vehicle_search" class="form-control"
                                       placeholder="{{ __('Plaque, modèle ou propriétaire') }}"
                                       autocomplete="off" aria-controls="vehicle_id">
                            </div>
                        </div>
                        <div>
                            <label for="vehicle_id" class="form-label">
                                {{ __('Véhicule concerné') }} <span class="text-danger" aria-hidden="true">*</span>
                            </label>
                            <select id="vehicle_id" name="vehicle_id" required
                                    class="form-select @error('vehicle_id') is-invalid @enderror"
                                    @error('vehicle_id') aria-invalid="true" aria-describedby="document-vehicle-error" @enderror>
                                <option value="">{{ __('Sélectionner un véhicule…') }}</option>
                                @foreach($vehicles as $vehicle)
                                    <option value="{{ $vehicle->id }}"
                                            data-type="{{ strtolower($vehicle->type_vehicule) }}"
                                            data-registration="{{ $vehicle->immatriculation }}"
                                            data-has-assurance="{{ isset($insuranceByVehicle[$vehicle->id]) ? '1' : '0' }}"
                                            @selected(is_scalar($initialVehicle) && (string) $initialVehicle === (string) $vehicle->id)>
                                        {{ $vehicle->immatriculation }} · {{ $vehicle->make }} {{ $vehicle->model }}@if($vehicle->user) · {{ $vehicle->user->name }}@endif
                                    </option>
                                @endforeach
                            </select>
                            @error('vehicle_id')<div class="invalid-feedback" id="document-vehicle-error">{{ $message }}</div>@enderror
                            <div role="status">
                                <p class="form-text mb-0" data-no-vehicle-match hidden>{{ __('Aucun véhicule ne correspond à cette recherche.') }}</p>
                            </div>
                        </div>
                    </div>
                @endif

                <div class="document-form-fields">
                    @unless($renewalVehicle)
                        <div>
                            <label for="type" class="form-label">
                                {{ __('Type de document') }} <span class="text-danger" aria-hidden="true">*</span>
                            </label>
                            <select id="type" name="type" required class="form-select @error('type') is-invalid @enderror"
                                    @error('type') aria-invalid="true" aria-describedby="document-type-error" @enderror>
                                <option value="">{{ __('Sélectionner un type de document') }}</option>
                                @foreach($types as $type => $label)
                                    <option value="{{ $type }}" @selected(old('type') === $type)>{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('type')<div class="invalid-feedback" id="document-type-error">{{ $message }}</div>@enderror
                        </div>
                    @endunless

                    <div>
                        <label for="title" class="form-label">{{ __('Titre personnalisé') }}</label>
                        <input type="text" id="title" name="title" maxlength="255"
                               class="form-control @error('title') is-invalid @enderror"
                               value="{{ $inputValue('title', $renewalVehicle ? __('Renouvellement').' '.$parentDocument->title : '') }}"
                               placeholder="{{ __('Ex : Assurance NSIA 2026') }}"
                               @error('title') aria-invalid="true" aria-describedby="document-title-error" @enderror>
                        @error('title')<div class="invalid-feedback" id="document-title-error">{{ $message }}</div>@enderror
                    </div>
                </div>

                <div role="status">
                    <p class="document-form-notice document-form-notice-warning" data-document-inspection hidden>
                        <i class="bi bi-exclamation-triangle" aria-hidden="true"></i>
                        <span>{{ __("La visite technique n'est pas obligatoire pour ce type de véhicule (Moto/Tricycle).") }}</span>
                    </p>
                    <p class="document-form-notice" data-document-assurance hidden>
                        <i class="bi bi-info-circle" aria-hidden="true"></i>
                        <span>{{ __('Cette assurance remplacera celle qui est enregistrée comme valide pour ce véhicule.') }}</span>
                    </p>
                </div>
            </section>

            <div class="document-form-columns">
                <section class="document-form-section" aria-labelledby="document-dates-heading">
                    <h2 id="document-dates-heading"><i class="bi bi-calendar3" aria-hidden="true"></i> {{ __('Dates et coût') }}</h2>
                    <div class="document-form-fields">
                        <div>
                            <label for="start_date" class="form-label">{{ __("Date d'émission") }}</label>
                            <input type="date" id="start_date" name="start_date"
                                   value="{{ $renewalStart ?? $inputValue('start_date') }}" @readonly($renewalStart !== null)
                                   class="form-control @error('start_date') is-invalid @enderror"
                                   @error('start_date') aria-invalid="true" @enderror
                                   @if($startDescription) aria-describedby="{{ $startDescription }}" @endif>
                            @if($renewalStart)
                                <div class="form-text" id="document-start-help">{{ __('Calculée automatiquement (fin précédente + 1 jour).') }}</div>
                            @endif
                            @error('start_date')<div class="invalid-feedback" id="document-start-error">{{ $message }}</div>@enderror
                        </div>
                        <div>
                            <label for="expiry_date" class="form-label">{{ __("Date d'expiration") }}</label>
                            <input type="date" id="expiry_date" name="expiry_date" value="{{ $inputValue('expiry_date') }}"
                                   class="form-control @error('expiry_date') is-invalid @enderror"
                                   @error('expiry_date') aria-invalid="true" @enderror
                                   aria-describedby="document-expiry-help{{ $errors->has('expiry_date') ? ' document-expiry-error' : '' }}">
                            <div class="form-text" id="document-expiry-help">{{ __('Laisser vide si le document est permanent.') }}</div>
                            @error('expiry_date')<div class="invalid-feedback" id="document-expiry-error">{{ $message }}</div>@enderror
                            <div role="status">
                                <p class="document-form-notice document-form-notice-warning" data-document-old-expiry hidden>
                                    <i class="bi bi-exclamation-triangle" aria-hidden="true"></i>
                                    <span>{{ __('Cette date d’expiration remonte à plus d’un an.') }}</span>
                                </p>
                            </div>
                        </div>
                        <div>
                            <label for="amount" class="form-label">{{ __('Coût (FCFA)') }}</label>
                            <input type="number" id="amount" name="amount" min="0" step="0.01" value="{{ $inputValue('amount') }}"
                                   class="form-control @error('amount') is-invalid @enderror"
                                   @error('amount') aria-invalid="true" aria-describedby="document-amount-error" @enderror>
                            @error('amount')<div class="invalid-feedback" id="document-amount-error">{{ $message }}</div>@enderror
                        </div>
                    </div>
                </section>

                <section class="document-form-section" aria-labelledby="document-file-heading">
                    <h2 id="document-file-heading"><i class="bi bi-paperclip" aria-hidden="true"></i> {{ __('Justificatif') }}</h2>
                    <div class="document-form-upload">
                        <label for="file" class="form-label">
                            {{ __('Fichier à joindre') }} <span class="text-danger" aria-hidden="true">*</span>
                        </label>
                        <input type="file" id="file" name="file" accept=".pdf,.jpg,.jpeg,.png" required
                               class="form-control @error('file') is-invalid @enderror"
                               @error('file') aria-invalid="true" @enderror
                               aria-describedby="document-file-help{{ $errors->has('file') ? ' document-file-error' : '' }}">
                        <div class="form-text" id="document-file-help">{{ __('Formats acceptés. PDF, JPG et PNG, jusqu’à 5 Mo.') }}</div>
                        @error('file')<div class="invalid-feedback" id="document-file-error">{{ $message }}</div>@enderror
                    </div>
                </section>
            </div>

            <div class="document-form-actions">
                <a href="{{ $cancelUrl }}" class="btn btn-outline-secondary">{{ __('Annuler') }}</a>
                <button type="submit" class="btn btn-primary">{{ __('Enregistrer le document') }}</button>
            </div>
        </form>
    @endif
@endsection
