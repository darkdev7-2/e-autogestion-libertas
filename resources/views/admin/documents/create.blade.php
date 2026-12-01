
@extends('layouts.admin')

@section('header', isset($parentDocument) ? __('Renouveler un document') : __('Ajouter un document'))

@section('breadcrumb')
    <x-breadcrumb :items="[
        ['label' => __('Documents'), 'url' => route('admin.documents.index')],
        ['label' => isset($parentDocument) ? __('Renouvellement') : __('Nouveau document')],
    ]" />
@endsection

@section('content')
    <div class="row"
         x-data="{
             type: '{{ old('type', $parentDocument->type ?? '') }}',
             vehicleId: '{{ old('vehicle_id', $parentDocument->vehicle_id ?? request('vehicle_id') ?? '') }}',
             vehicleType: '',
             vehiclesWithAssurance: @json($vehiclesWithAssurance ?? []),
             isOldExpiry: false,
             amount: @js(old('amount', '')),
             start_date: @js(old('start_date', isset($parentDocument) && $parentDocument->expiry_date ? \Carbon\Carbon::parse($parentDocument->expiry_date)->addDay()->format('Y-m-d') : '')),
             expiry_date: @js(old('expiry_date', '')),
             title: @js(old('title', isset($parentDocument) ? 'Renouvellement ' . $parentDocument->title : '')),
             fileName: '',
             vehicleImmatriculation: '',
             checkAlerts() {
                 this.$nextTick(() => {
                     const sel = document.getElementById('vehicle_id');
                     if (sel && sel.selectedOptions[0] && sel.selectedOptions[0].value) {
                         this.vehicleType = sel.selectedOptions[0].getAttribute('data-type');
                         this.vehicleImmatriculation = sel.selectedOptions[0].getAttribute('data-immat');
                     } else {
                         this.vehicleType = '';
                         this.vehicleImmatriculation = '';
                     }
                 });
             },
             checkExpiry() {
                 const dateStr = this.expiry_date;
                 if (!dateStr) { this.isOldExpiry = false; return; }
                 const date = new Date(dateStr);
                 const oneYearAgo = new Date();
                 oneYearAgo.setFullYear(oneYearAgo.getFullYear() - 1);
                 this.isOldExpiry = date < oneYearAgo;
             },
             handleFileChange(event) {
                 const file = event.target.files[0];
                 if (file) {
                     this.fileName = file.name;
                 } else {
                     this.fileName = '';
                 }
             },
             getTypeLabel() {
                 const types = {
                     'assurance': '{{ __('Assurance') }}',
                     'visite_technique': '{{ __('Visite technique') }}',
                     'vignette': '{{ __('Vignette (TVM)') }}',
                     'carte_grise': '{{ __('Carte grise') }}',
                     'permis': '{{ __('Permis de conduire') }}'
                 };
                 return types[this.type] || '{{ __('Type de document') }}';
             }
         }"
         x-init="checkAlerts(); checkExpiry()">
        {{-- BLOC GAUCHE : FORMULAIRE (60%) --}}
        <div class="col-lg-7 col-xl-8">
            <div class="card card-primary card-outline mb-4">
                <div class="card-header">
                    <h3 class="card-title fw-bold">
                        <i class="bi bi-file-earmark-text-fill me-2"></i> 
                        {{ isset($parentDocument) ? __('Renouvellement de document') : __('Informations du document') }}
                    </h3>
                </div>

                <form method="POST" action="{{ route('documents.store') }}" enctype="multipart/form-data" novalidate>
                    @csrf

                    <div class="card-body">
                        @if(isset($parentDocument))
                            <p class="small text-muted mb-4">
                                {{ __('Renouvellement pour :registration', ['registration' => $parentDocument->vehicle->immatriculation]) }}
                            </p>
                        @endif

                        {{-- Alertes contextuelles --}}
                        <div x-show="type === 'visite_technique' && ['moto', 'tricycle'].includes(vehicleType)"
                             x-transition
                             class="alert alert-warning d-flex align-items-center"
                             style="display: none;">
                            <i class="bi bi-exclamation-triangle-fill flex-shrink-0 me-2"></i>
                            <div>
                                <strong>{{ __('La visite technique n\'est pas obligatoire pour ce type de véhicule (Moto/Tricycle).') }}</strong>
                            </div>
                        </div>

                        <div x-show="type === 'assurance' && vehiclesWithAssurance.includes(parseInt(vehicleId))"
                             x-transition
                             class="alert alert-info d-flex align-items-center"
                             style="display: none;">
                            <i class="bi bi-info-circle-fill flex-shrink-0 me-2"></i>
                            <div>
                                {!! __("Ce véhicule a déjà une assurance active. La nouvelle <strong>remplacera l'ancienne</strong>.") !!}
                            </div>
                        </div>

                        <div x-show="isOldExpiry"
                             x-transition
                             class="alert alert-danger d-flex align-items-center"
                             style="display: none;">
                            <i class="bi bi-exclamation-circle-fill flex-shrink-0 me-2"></i>
                            <div>
                                <strong>{{ __('Échéance dépassée depuis plus d\'un an. Recommandez au client de régulariser.') }}</strong>
                            </div>
                        </div>

                        <div class="row g-3">
                            {{-- Véhicule --}}
                            <div class="col-12">
                                <label for="vehicle_id" class="form-label fw-bold">
                                    {{ __('Véhicule concerné') }} <span class="text-danger">*</span>
                                </label>
                                <select id="vehicle_id" name="{{ isset($parentDocument) ? '_vehicle_id_display' : 'vehicle_id' }}"
                                        @change="vehicleId = $event.target.value; checkAlerts()"
                                        required
                                        class="form-select {{ $errors->has('vehicle_id') ? 'is-invalid' : '' }}"
                                        {{ isset($parentDocument) ? 'disabled' : '' }}>
                                    <option value="">{{ __('Sélectionner un véhicule…') }}</option>
                                    @foreach($vehicles as $vehicle)
                                        <option value="{{ $vehicle->id }}"
                                                data-type="{{ strtolower($vehicle->type_vehicule) }}"
                                                data-immat="{{ $vehicle->immatriculation }}"
                                                @selected(
                                                    old('vehicle_id') == $vehicle->id ||
                                                    (isset($parentDocument) && $parentDocument->vehicle_id == $vehicle->id) ||
                                                    request('vehicle_id') == $vehicle->id
                                                )>
                                            {{ $vehicle->immatriculation }} — {{ $vehicle->make }} {{ $vehicle->model }}
                                            ({{ __($vehicle->type_vehicule) }})
                                        </option>
                                    @endforeach
                                </select>
                                @if(isset($parentDocument))
                                    <input type="hidden" name="vehicle_id" value="{{ $parentDocument->vehicle_id }}">
                                @endif
                                @error('vehicle_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            {{-- Type --}}
                            <div class="col-md-6">
                                <label for="type" class="form-label fw-bold">
                                    {{ __('Type de document') }} <span class="text-danger">*</span>
                                </label>
                                <select id="type" name="{{ isset($parentDocument) ? '_type_display' : 'type' }}"
                                        x-model="type"
                                        required
                                        class="form-select {{ $errors->has('type') ? 'is-invalid' : '' }}"
                                        {{ isset($parentDocument) ? 'disabled' : '' }}>
                                    <option value="assurance">{{ __('Assurance') }}</option>
                                    <option value="visite_technique">{{ __('Visite technique') }}</option>
                                    <option value="vignette">{{ __('Vignette (TVM)') }}</option>
                                    <option value="carte_grise">{{ __('Carte grise') }}</option>
                                    <option value="permis">{{ __('Permis de conduire') }}</option>
                                </select>
                                @if(isset($parentDocument))
                                    <input type="hidden" name="type" value="{{ $parentDocument->type }}">
                                @endif
                                @error('type')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            {{-- Montant --}}
                            <div class="col-md-6">
                                <label for="amount" class="form-label fw-bold">
                                    {{ __('Coût (FCFA)') }}
                                </label>
                                <input type="number" id="amount" name="amount" x-model="amount"
                                       step="0.01" min="0"
                                       class="form-control {{ $errors->has('amount') ? 'is-invalid' : '' }}"
                                       placeholder="15 000">
                                @error('amount')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            {{-- Date d'émission --}}
                            <div class="col-md-6">
                                <label for="start_date" class="form-label fw-bold">
                                    {{ __('Date d\'émission') }}
                                </label>
                                <input type="date" id="start_date" name="start_date" x-model="start_date"
                                       {{ isset($parentDocument) ? 'readonly' : '' }}
                                       class="form-control {{ $errors->has('start_date') ? 'is-invalid' : '' }}">
                                @if(isset($parentDocument))
                                    <div class="form-text text-success">{{ __('Calculée automatiquement (fin précédente + 1 jour).') }}</div>
                                @endif
                                @error('start_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            {{-- Date d'expiration --}}
                            <div class="col-md-6">
                                <label for="expiry_date" class="form-label fw-bold">
                                    {{ __('Date d\'expiration') }}
                                </label>
                                <input type="date" id="expiry_date" name="expiry_date"
                                       x-model="expiry_date"
                                       @change="checkExpiry()" @input="checkExpiry()"
                                       class="form-control {{ $errors->has('expiry_date') ? 'is-invalid' : '' }}">
                                <div class="form-text">{{ __('Laisser vide si le document est permanent.') }}</div>
                                @error('expiry_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            {{-- Titre --}}
                            <div class="col-12">
                                <label for="title" class="form-label fw-bold">
                                    {{ __('Titre personnalisé') }}
                                </label>
                                <input type="text" id="title" name="title" x-model="title"
                                       class="form-control {{ $errors->has('title') ? 'is-invalid' : '' }}"
                                       placeholder="{{ __('Ex : Assurance NSIA 2026') }}">
                                @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            {{-- Fichier --}}
                            <div class="col-12">
                                <label class="form-label fw-bold">
                                    {{ __('Justificatif (PDF, Image — max 5 Mo)') }} <span class="text-danger">*</span>
                                </label>
                                <div class="position-relative">
                                    <input type="file" id="file" name="file" @change="handleFileChange"
                                           class="form-control {{ $errors->has('file') ? 'is-invalid' : '' }}" 
                                           required accept=".pdf,.jpg,.jpeg,.png">
                                </div>
                                <div class="form-text">PDF, PNG, JPG (max. 5 Mo)</div>
                                @error('file')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>
                    </div>

                    <div class="card-footer d-flex justify-content-end gap-2 bg-light">
                        <a href="{{ url()->previous() }}" class="btn btn-secondary">{{ __('Annuler') }}</a>
                        <button type="submit" class="btn btn-primary fw-bold">{{ __('Enregistrer le document') }}</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- BLOC DROITE : APERÇU (40%) --}}
        <div class="col-lg-5 col-xl-4 d-none d-lg-block">
            <div class="position-sticky" style="top: 20px;">
                <div class="card shadow-sm border-0" style="border-radius: 15px; overflow: hidden; background: linear-gradient(145deg, #ffffff, #f3f4f6);">
                    <!-- Header Aperçu Document -->
                    <div class="p-4 text-white d-flex align-items-center justify-content-between" 
                         :class="{
                            'bg-primary': type === 'assurance',
                            'bg-info': type === 'visite_technique',
                            'bg-warning text-dark': type === 'vignette',
                            'bg-secondary': type === 'carte_grise',
                            'bg-success': type === 'permis',
                            'bg-dark': !type
                         }">
                        <div class="d-flex align-items-center gap-3">
                            <i class="bi fs-1" :class="{
                                'bi-shield-check': type === 'assurance',
                                'bi-tools': type === 'visite_technique',
                                'bi-tags': type === 'vignette',
                                'bi-card-heading': type === 'carte_grise',
                                'bi-person-vcard': type === 'permis',
                                'bi-file-earmark-text': !type
                            }"></i>
                            <div>
                                <h5 class="mb-0 fw-bold" x-text="getTypeLabel()"></h5>
                                <small class="opacity-75" x-text="vehicleImmatriculation || '{{ __('Sélectionnez un véhicule') }}'"></small>
                            </div>
                        </div>
                    </div>

                    <div class="card-body p-4">
                        <h4 class="fw-bold mb-4" x-text="title || '{{ __('Titre du document') }}'"></h4>
                        
                        <div class="row g-4">
                            <div class="col-12">
                                <div class="d-flex align-items-start gap-3">
                                    <div class="bg-light rounded p-2 text-primary">
                                        <i class="bi bi-calendar-event fs-5"></i>
                                    </div>
                                    <div>
                                        <p class="text-muted small mb-0 fw-bold text-uppercase">{{ __('Émission') }}</p>
                                        <p class="mb-0 fw-medium" x-text="start_date ? new Date(start_date).toLocaleDateString('fr-FR') : '{{ __('Non définie') }}'"></p>
                                    </div>
                                </div>
                            </div>

                            <div class="col-12">
                                <div class="d-flex align-items-start gap-3">
                                    <div class="bg-light rounded p-2" :class="isOldExpiry ? 'text-danger' : 'text-danger'">
                                        <i class="bi bi-calendar-x fs-5"></i>
                                    </div>
                                    <div>
                                        <p class="text-muted small mb-0 fw-bold text-uppercase">{{ __('Expiration') }}</p>
                                        <p class="mb-0 fw-medium" :class="{'text-danger fw-bold': isOldExpiry}" x-text="expiry_date ? new Date(expiry_date).toLocaleDateString('fr-FR') : '{{ __('Permanent') }}'"></p>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="col-12">
                                <div class="d-flex align-items-start gap-3">
                                    <div class="bg-light rounded p-2 text-success">
                                        <i class="bi bi-cash fs-5"></i>
                                    </div>
                                    <div>
                                        <p class="text-muted small mb-0 fw-bold text-uppercase">{{ __('Coût') }}</p>
                                        <p class="mb-0 fw-medium" x-text="amount ? amount + ' FCFA' : '0 FCFA'"></p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Aperçu Fichier -->
                        <div class="mt-4 pt-3 border-top" x-show="fileName" style="display: none;">
                            <p class="text-muted small mb-2 fw-bold text-uppercase">{{ __('Fichier joint') }}</p>
                            <div class="d-flex align-items-center gap-2 p-3 bg-light rounded border">
                                <i class="bi bi-file-earmark-pdf-fill text-danger fs-3"></i>
                                <span class="text-truncate fw-medium" x-text="fileName"></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
