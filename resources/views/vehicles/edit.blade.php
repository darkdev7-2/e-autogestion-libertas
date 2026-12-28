@extends('layouts.client')

@section('header', __('Modifier') . ' · ' . strtoupper($vehicle->immatriculation))

@section('breadcrumb')
    <x-breadcrumb :items="[
        ['label' => __('Mes Véhicules'), 'url' => route('vehicles.index')],
        ['label' => strtoupper($vehicle->immatriculation), 'url' => route('vehicles.show', $vehicle)],
        ['label' => __('Modifier')],
    ]" />
@endsection

@section('content')
    <div class="card content-card autosur-toolbar-card border-0 mb-4">
        <div class="card-body d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3">
            <div>
                <span class="badge text-bg-primary-subtle text-primary text-uppercase fw-semibold mb-2">{{ __('Mise à jour véhicule') }}</span>
                <h2 class="h4 fw-bold text-dark mb-1">{{ __('Modifier le véhicule') }}</h2>
                <p class="text-muted mb-0">{{ __('Mettez à jour les informations de ce véhicule sans perdre l’historique de ses documents et rappels.') }}</p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                @can('createForVehicle', [\App\Models\Document::class, $vehicle])
                    <a href="{{ route('documents.create', ['vehicle_id' => $vehicle->id]) }}" class="btn btn-outline-secondary fw-semibold">
                        <i class="bi bi-file-earmark-plus me-1"></i>{{ __('Ajouter un document') }}
                    </a>
                @endcan
                <a href="{{ route('vehicles.show', $vehicle) }}" class="btn btn-primary fw-bold">
                    <i class="bi bi-arrow-left me-1"></i>{{ __('Retour au véhicule') }}
                </a>
            </div>
        </div>
    </div>

    <div class="row" x-data="{ 
        make: @js(old('make', $vehicle->make)), 
        model: @js(old('model', $vehicle->model)), 
        immatriculation: @js(strtoupper($vehicle->immatriculation)), 
        year: @js(old('year', $vehicle->year)),
        type_vehicule: @js(old('type_vehicule', $vehicle->type_vehicule)),
        statut: @js($vehicle->statut)
    }">
        <div class="col-lg-7 col-xl-8">
            <div class="card content-card mb-4">
                <div class="card-header d-flex align-items-center justify-content-between gap-3">
                    <h3 class="card-title fw-bold">
                        <i class="bi bi-pencil-fill me-2"></i> {{ __('Modifier le véhicule') }}
                    </h3>
                    <span class="badge text-bg-light text-dark fw-semibold">{{ __('Édition') }}</span>
                </div>
                <form method="POST" action="{{ route('vehicles.update', $vehicle) }}">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="statut" value="{{ $vehicle->statut }}">

                    <div class="card-body">
                        <x-input-error class="mb-3" :messages="$errors->get('statut')" />
                        <p class="small text-muted mb-4">
                            <code class="fw-bold">{{ strtoupper($vehicle->immatriculation) }}</code>
                            · {{ $vehicle->make }} {{ $vehicle->model }}
                        </p>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="make" class="form-label fw-bold">{{ __('Marque') }} <span class="text-danger">*</span></label>
                                <input id="make" type="text" name="make" x-model="make" required autofocus
                                       class="form-control {{ $errors->has('make') ? 'is-invalid' : '' }}">
                                @error('make')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-md-6">
                                <label for="model" class="form-label fw-bold">{{ __('Modèle') }} <span class="text-danger">*</span></label>
                                <input id="model" type="text" name="model" x-model="model" required
                                       class="form-control {{ $errors->has('model') ? 'is-invalid' : '' }}">
                                @error('model')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-md-6">
                                <label for="immatriculation" class="form-label fw-bold">{{ __('Immatriculation') }} <span class="text-muted fw-normal">({{ __('verrouillée') }})</span></label>
                                <input id="immatriculation" type="text" value="{{ strtoupper($vehicle->immatriculation) }}" readonly class="form-control bg-light text-muted font-monospace">
                            </div>

                            <div class="col-md-6">
                                <label for="year" class="form-label fw-bold">{{ __('Année') }} <span class="text-danger">*</span></label>
                                <input id="year" type="number" name="year" x-model="year" required
                                       min="1900" max="{{ date('Y') + 1 }}"
                                       class="form-control {{ $errors->has('year') ? 'is-invalid' : '' }}">
                                @error('year')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-md-6">
                                <label for="type_vehicule" class="form-label fw-bold">{{ __('Type de véhicule') }} <span class="text-danger">*</span></label>
                                <select id="type_vehicule" name="type_vehicule" required x-model="type_vehicule" class="form-select {{ $errors->has('type_vehicule') ? 'is-invalid' : '' }}">
                                    <option value="auto">{{ __('Automobile') }}</option>
                                    <option value="moto">{{ __('Moto') }}</option>
                                    <option value="tricycle">{{ __('Tricycle') }}</option>
                                    <option value="camion">{{ __('Camion') }}</option>
                                </select>
                                @error('type_vehicule')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-bold">{{ __('N° châssis') }} <span class="text-muted fw-normal">({{ __('verrouillée') }})</span></label>
                                <input type="text" value="{{ $vehicle->numero_chassis ?? '—' }}" readonly disabled class="form-control bg-light text-muted font-monospace">
                            </div>
                        </div>
                    </div>

                    <div class="card-footer d-flex justify-content-end gap-2 bg-light">
                        <a href="{{ route('vehicles.show', $vehicle) }}" class="btn btn-secondary">{{ __('Annuler') }}</a>
                        <button type="submit" class="btn btn-primary fw-bold">{{ __('Mettre à jour') }}</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="col-lg-5 col-xl-4 d-none d-lg-block">
            <div class="position-sticky" style="top: 20px;">
                <div class="info-box autosur-info-box mb-3">
                    <span class="info-box-icon text-bg-primary"><i class="bi bi-lightbulb"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">{{ __('Conseil') }}</span>
                        <span class="small text-muted">{{ __('Conservez l’immatriculation verrouillée pour préserver la traçabilité du dossier et des rappels liés.') }}</span>
                    </div>
                </div>

                <div class="card content-card shadow-sm border-0 bg-dark text-white" style="border-radius: 15px; overflow: hidden; background: linear-gradient(145deg, #1f2937, #111827);">
                    <div class="card-body p-4 relative">
                        <div class="position-absolute" style="top: -20px; right: -20px; opacity: 0.1;">
                            <i class="bi bi-car-front-fill" style="font-size: 8rem;"></i>
                        </div>
                        
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <h5 class="fw-bold mb-0 text-white-50">{{ __('Carte Véhicule') }}</h5>
                            <span class="badge" :class="statut === 'actif' ? 'bg-success' : 'bg-secondary'" x-text="statut === 'actif' ? '{{ __('Actif') }}' : '{{ __('Archivé') }}'"></span>
                        </div>

                        <!-- Plaque d'immatriculation style Bénin (Fond bleu/blanc ou jaune) -->
                        <div class="bg-white text-dark text-center py-2 px-3 rounded shadow-sm mb-4 border border-secondary" style="border-width: 2px !important; font-family: 'Courier New', monospace;">
                            <h2 class="mb-0 fw-bold tracking-wider" x-text="immatriculation || 'AB-1234-BJ'"></h2>
                        </div>

                        <div class="row g-3">
                            <div class="col-6">
                                <p class="text-white-50 small mb-1">{{ __('Marque') }}</p>
                                <p class="fw-bold fs-5 mb-0" x-text="make || '{{ __('Toyota') }}'"></p>
                            </div>
                            <div class="col-6">
                                <p class="text-white-50 small mb-1">{{ __('Modèle') }}</p>
                                <p class="fw-bold fs-5 mb-0" x-text="model || '{{ __('Corolla') }}'"></p>
                            </div>
                            <div class="col-6">
                                <p class="text-white-50 small mb-1">{{ __('Année') }}</p>
                                <p class="fw-bold mb-0" x-text="year || '{{ date('Y') }}'"></p>
                            </div>
                            <div class="col-6">
                                <p class="text-white-50 small mb-1">{{ __('Type') }}</p>
                                <div class="d-flex align-items-center">
                                    <i class="bi me-2" :class="{
                                        'bi-car-front': type_vehicule === 'auto',
                                        'bi-bicycle': type_vehicule === 'moto',
                                        'bi-truck': type_vehicule === 'camion'
                                    }"></i>
                                    <span class="fw-bold text-uppercase" x-text="type_vehicule"></span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card content-card mt-3">
                    <div class="card-header">
                        <h6 class="card-title fw-bold mb-0">{{ __('Résumé du dossier') }}</h6>
                    </div>
                    <div class="card-body">
                        <ul class="list-unstyled small text-muted mb-0 d-grid gap-2">
                            <li><i class="bi bi-check2-circle text-success me-2"></i>{{ __('Aucun changement sur la plaque ou le châssis côté client.') }}</li>
                            <li><i class="bi bi-check2-circle text-success me-2"></i>{{ __('Mettez à jour uniquement les informations utiles au suivi.') }}</li>
                            <li><i class="bi bi-check2-circle text-success me-2"></i>{{ __('Ajoutez ou renouvelez les documents depuis la fiche véhicule.') }}</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
