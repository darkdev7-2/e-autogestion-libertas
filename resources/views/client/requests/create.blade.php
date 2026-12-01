@extends('layouts.client')

@section('header', __('Nouvelle prestation'))

@section('breadcrumb')
    <x-breadcrumb :items="[
        ['label' => __('Tableau de bord'), 'url' => route('client.dashboard')],
        ['label' => __('Prestations'), 'url' => route('client.requests.index')],
        ['label' => __('Nouvelle demande')],
    ]" />
@endsection

@section('content')
    @php
        $typeOptions = [
            \App\Models\ServiceRequest::TYPE_IMMATRICULATION => __('Immatriculation'),
            \App\Models\ServiceRequest::TYPE_VISITE_TECHNIQUE => __('Visite technique'),
            \App\Models\ServiceRequest::TYPE_ASSURANCE => __('Assurance'),
            \App\Models\ServiceRequest::TYPE_AUTRE => __('Autre demande'),
        ];
    @endphp

    <div
        class="autosur-request-create-shell"
        x-data="{
            type: @js(old('type_prestation', '')),
            selectedVehicle: @js((string) old('vehicle_id', '')),
            typeLabels: @js($typeOptions),
            fallbackTypeLabel: @js(__('À préciser')),
            linkedVehicleLabel: @js(__('Véhicule rattaché')),
            noVehicleLabel: @js(__('Aucun véhicule choisi')),
        }"
    >
        <div class="card autosur-toolbar-card autosur-request-toolbar autosur-client-path-toolbar border-0 shadow-sm mb-4">
            <div class="card-body d-flex flex-column flex-xl-row gap-3 align-items-xl-center justify-content-between">
                <div class="flex-grow-1">
                    <p class="text-uppercase small fw-bold text-primary mb-1">{{ __('Prestations') }}</p>
                    <h2 class="h4 fw-bold text-dark mb-2">{{ __('Décrivez le besoin, rattachez le bon véhicule et lancez le dossier sans détour') }}</h2>
                    <p class="text-muted mb-0">{{ __('Cette demande sert à ouvrir un traitement clair : nous chiffrons, vous validez, puis l’équipe exécute la prestation jusqu’à sa clôture.') }}</p>
                </div>

                <div class="autosur-request-toolbar__meta">
                    <span class="badge text-bg-light border text-dark">{{ trans_choice(':count véhicule disponible|:count véhicules disponibles', $vehicles->count(), ['count' => $vehicles->count()]) }}</span>
                    <span class="badge text-bg-light border text-dark">{{ __('Réponse avec devis') }}</span>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-xl-8">
                <div class="card content-card autosur-request-create-card border-0 shadow-sm">
                    <div class="card-header autosur-section-head bg-white border-bottom-0">
                        <div>
                            <h5 class="card-title fw-bold">{{ __('Votre demande') }}</h5>
                            <p class="small mb-0">{{ __('Renseignez le type de prestation, indiquez le véhicule si nécessaire, puis expliquez le besoin en quelques lignes utiles.') }}</p>
                        </div>
                        <span class="badge text-bg-light border text-dark autosur-client-path-count">{{ __('3 champs utiles') }}</span>
                    </div>
                    <div class="card-body p-4">
                        <form action="{{ route('client.requests.store') }}" method="POST" class="autosur-request-create-form">
                            @csrf

                            <div class="autosur-request-create-field">
                                <label class="form-label fw-semibold">{{ __('Type de prestation') }} <span class="text-danger">*</span></label>
                                <select name="type_prestation" class="form-select @error('type_prestation') is-invalid @enderror" x-model="type" required>
                                    <option value="">{{ __('Sélectionnez le traitement attendu') }}</option>
                                    @foreach($typeOptions as $typeValue => $typeLabel)
                                        <option value="{{ $typeValue }}" @selected(old('type_prestation') === $typeValue)>{{ $typeLabel }}</option>
                                    @endforeach
                                </select>
                                <p class="autosur-request-create-help mb-0">{{ __('Choisissez le sujet principal du dossier pour que le devis parte vers la bonne équipe.') }}</p>
                                @error('type_prestation')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="autosur-request-create-field">
                                <label class="form-label fw-semibold">{{ __('Véhicule concerné') }}</label>
                                <select name="vehicle_id" class="form-select @error('vehicle_id') is-invalid @enderror" x-model="selectedVehicle">
                                    <option value="">{{ __('Aucun véhicule spécifique pour le moment') }}</option>
                                    @foreach($vehicles as $vehicle)
                                        <option value="{{ $vehicle->id }}" @selected((string) old('vehicle_id') === (string) $vehicle->id)>{{ $vehicle->immatriculation }} · {{ $vehicle->make }} {{ $vehicle->model }}</option>
                                    @endforeach
                                </select>
                                <p class="autosur-request-create-help mb-0">{{ __('Rattachez le véhicule quand la demande concerne un dossier précis, sinon vous pouvez laisser ce champ vide.') }}</p>
                                @error('vehicle_id')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="autosur-request-create-field">
                                <label class="form-label fw-semibold">{{ __('Description des besoins') }} <span class="text-danger">*</span></label>
                                <textarea
                                    name="description"
                                    rows="6"
                                    class="form-control @error('description') is-invalid @enderror"
                                    placeholder="{{ __('Décrivez le contexte, ce qui doit être fait et ce qui bloque aujourd’hui.') }}"
                                    required
                                >{{ old('description') }}</textarea>
                                <p class="autosur-request-create-help mb-0">{{ __('Exemple : renouvellement d’assurance, dossier visite technique, besoin d’accompagnement sur une nouvelle immatriculation.') }}</p>
                                @error('description')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="d-flex justify-content-end pt-2">
                                <button type="submit" class="btn btn-primary rounded-pill px-4 shadow-sm">
                                    <i class="bi bi-send me-2"></i>{{ __('Envoyer la demande') }}
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-xl-4">
                <div class="autosur-request-aside-stack">
                    <div class="card content-card autosur-request-side-card autosur-request-action-card border-0 shadow-sm">
                        <div class="card-body p-4">
                            <p class="autosur-request-kicker mb-2">{{ __('Lecture rapide') }}</p>
                            <h3 class="h5 fw-bold text-dark mb-3">{{ __('Le dossier que vous êtes en train d’ouvrir') }}</h3>

                            <div class="autosur-request-create-preview mb-3">
                                <div>
                                    <span class="autosur-request-detail-grid__label">{{ __('Type') }}</span>
                                    <div class="autosur-request-detail-grid__value">
                                        <span x-text="type ? (typeLabels[type] ?? type) : fallbackTypeLabel"></span>
                                    </div>
                                </div>
                                <div>
                                    <span class="autosur-request-detail-grid__label">{{ __('Véhicule') }}</span>
                                    <div class="autosur-request-detail-grid__value" x-text="selectedVehicle ? linkedVehicleLabel : noVehicleLabel"></div>
                                </div>
                            </div>

                            <div class="autosur-request-note mb-0">{{ __('Une fois envoyée, la demande passe en revue, reçoit un devis, puis ouvre le traitement dès validation du paiement si nécessaire.') }}</div>
                        </div>
                    </div>

                    <div class="card content-card autosur-request-side-card border-0 shadow-sm">
                        <div class="card-body p-4">
                            <p class="autosur-request-kicker mb-2">{{ __('Ce qui se passe ensuite') }}</p>
                            <h3 class="h5 fw-bold text-dark mb-3">{{ __('Parcours de traitement') }}</h3>
                            <ol class="autosur-request-create-steps mb-0">
                                <li>{{ __('Votre demande arrive dans la file de prestations.') }}</li>
                                <li>{{ __('Un devis et, si besoin, un partenaire sont affectés au dossier.') }}</li>
                                <li>{{ __('Vous revenez ici pour payer, suivre puis clôturer la prestation.') }}</li>
                            </ol>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
