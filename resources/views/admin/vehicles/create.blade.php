@extends('layouts.admin')

@section('header', __('Nouveau véhicule'))

@section('breadcrumb')
    <x-breadcrumb :items="[
        ['label' => __('Véhicules'), 'url' => route('admin.vehicles.index')],
        ['label' => __('Nouveau véhicule')],
    ]" />
@endsection

@section('content')
    <div class="row" x-data="{ 
        make: @js(old('make', '')), 
        model: @js(old('model', '')), 
        immatriculation: @js(old('immatriculation', '')), 
        year: @js(old('year', '')),
        type_vehicule: @js(old('type_vehicule', 'auto')),
        statut: @js(old('statut', 'actif'))
    }">
        {{-- BLOC GAUCHE : FORMULAIRE (60%) --}}
        <div class="col-lg-7 col-xl-8">
            <div class="card card-primary card-outline mb-4">
                <div class="card-header">
                    <h3 class="card-title fw-bold">
                        <i class="bi bi-car-front-fill me-2"></i> {{ __('Enregistrer un nouveau véhicule') }}
                    </h3>
                </div>
                
                <form method="POST" action="{{ route('vehicles.store') }}">
                    @csrf
                    
                    <div class="card-body">
                        <p class="small text-muted mb-4">{{ __('Associez-le à un client et activez les rappels automatiques.') }}</p>

                        <div class="row g-3">
                            {{-- Propriétaire --}}
                            <div class="col-12">
                                <label for="user_id" class="form-label fw-bold">
                                    {{ __('Propriétaire (client)') }} <span class="text-danger">*</span>
                                </label>
                                <select id="user_id" name="user_id" required
                                        class="form-select {{ $errors->has('user_id') ? 'is-invalid' : '' }}">
                                    <option value="">{{ __('Sélectionner un client…') }}</option>
                                    @foreach($clients as $client)
                                        <option value="{{ $client->id }}" @selected(old('user_id') == $client->id)>
                                            {{ $client->name }} ({{ $client->email }})
                                        </option>
                                    @endforeach
                                </select>
                                @error('user_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            {{-- Marque --}}
                            <div class="col-md-6">
                                <label for="make" class="form-label fw-bold">
                                    {{ __('Marque') }} <span class="text-danger">*</span>
                                </label>
                                <input type="text" id="make" name="make" x-model="make"
                                       required autofocus
                                       class="form-control {{ $errors->has('make') ? 'is-invalid' : '' }}"
                                       placeholder="Toyota">
                                @error('make')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            {{-- Modèle --}}
                            <div class="col-md-6">
                                <label for="model" class="form-label fw-bold">
                                    {{ __('Modèle') }} <span class="text-danger">*</span>
                                </label>
                                <input type="text" id="model" name="model" x-model="model"
                                       required
                                       class="form-control {{ $errors->has('model') ? 'is-invalid' : '' }}"
                                       placeholder="Corolla">
                                @error('model')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            {{-- Immatriculation --}}
                            <div class="col-md-6">
                                <label for="immatriculation" class="form-label fw-bold">
                                    {{ __('Immatriculation') }} <span class="text-danger">*</span>
                                </label>
                                <input type="text" id="immatriculation" name="immatriculation"
                                       x-model="immatriculation" required
                                       class="form-control text-uppercase {{ $errors->has('immatriculation') ? 'is-invalid' : '' }}"
                                       placeholder="AB-1234-BJ"
                                       @input="immatriculation = $event.target.value.toUpperCase()">
                                @error('immatriculation')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            {{-- Année --}}
                            <div class="col-md-6">
                                <label for="year" class="form-label fw-bold">
                                    {{ __('Année') }} <span class="text-danger">*</span>
                                </label>
                                <input type="number" id="year" name="year" x-model="year"
                                       required min="1900" max="{{ date('Y') + 1 }}"
                                       class="form-control {{ $errors->has('year') ? 'is-invalid' : '' }}"
                                       placeholder="{{ date('Y') }}">
                                @error('year')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            {{-- Type --}}
                            <div class="col-md-6">
                                <label for="type_vehicule" class="form-label fw-bold">
                                    {{ __('Type de véhicule') }} <span class="text-danger">*</span>
                                </label>
                                <select id="type_vehicule" name="type_vehicule" required x-model="type_vehicule"
                                        class="form-select {{ $errors->has('type_vehicule') ? 'is-invalid' : '' }}">
                                    <option value="auto">{{ __('Automobile') }}</option>
                                    <option value="moto">{{ __('Moto') }}</option>
                                    <option value="tricycle">{{ __('Tricycle') }}</option>
                                    <option value="camion">{{ __('Camion') }}</option>
                                </select>
                                @error('type_vehicule')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            {{-- Statut --}}
                            <div class="col-md-6">
                                <label for="statut" class="form-label fw-bold">
                                    {{ __('Statut') }} <span class="text-danger">*</span>
                                </label>
                                <select id="statut" name="statut" required x-model="statut"
                                        class="form-select {{ $errors->has('statut') ? 'is-invalid' : '' }}">
                                    <option value="actif">{{ __('Actif') }}</option>
                                    <option value="archive">{{ __('Archivé') }}</option>
                                </select>
                                @error('statut')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            {{-- Numéro de chassis --}}
                            <div class="col-12">
                                <label for="vin" class="form-label fw-bold">
                                    {{ __('Numéro de chassis (VIN)') }}
                                </label>
                                <input type="text" id="vin" name="vin" value="{{ old('vin') }}"
                                       class="form-control text-uppercase {{ $errors->has('vin') ? 'is-invalid' : '' }}"
                                       placeholder="JTDBT903X">
                                @error('vin')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>
                    </div>

                    <div class="card-footer d-flex justify-content-end gap-2 bg-light">
                        <a href="{{ route('admin.vehicles.index') }}" class="btn btn-secondary">{{ __('Annuler') }}</a>
                        <button type="submit" class="btn btn-primary fw-bold">{{ __('Enregistrer le véhicule') }}</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- BLOC DROITE : APERÇU (40%) --}}
        <div class="col-lg-5 col-xl-4 d-none d-lg-block">
            <div class="position-sticky" style="top: 20px;">
                <div class="card shadow-sm border-0 bg-dark text-white" style="border-radius: 15px; overflow: hidden; background: linear-gradient(145deg, #1f2937, #111827);">
                    <div class="card-body p-4 relative">
                        <!-- Décoration -->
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
            </div>
        </div>
    </div>
@endsection
