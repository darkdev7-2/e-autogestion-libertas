@extends('layouts.client')

@section('header', isset($parentDocument) ? __('Renouveler un document') : __('Ajouter un document'))

@section('breadcrumb')
    <x-breadcrumb :items="[
        ['label' => __('Mes Documents'), 'url' => route('documents.index')],
        ['label' => isset($parentDocument) ? __('Renouveler') : __('Ajouter')],
    ]" />
@endsection

@section('content')
    <div class="card content-card autosur-toolbar-card border-0 mb-4">
        <div class="card-body d-flex flex-wrap align-items-center gap-3">
            <div class="flex-grow-1">
                <span class="badge text-bg-primary-subtle text-primary text-uppercase fw-semibold mb-2">
                    {{ isset($parentDocument) ? __('Renouvellement') : __('Nouveau document') }}
                </span>
                <h2 class="h4 fw-bold text-dark mb-1">{{ isset($parentDocument) ? __('Renouveler un document') : __('Ajouter un document') }}</h2>
                <p class="text-muted mb-0">{{ __('Centralisez vos pièces justificatives pour recevoir les bons rappels au bon moment et garder vos véhicules en règle.') }}</p>
            </div>
            <div class="ms-auto d-flex flex-wrap gap-2 flex-shrink-0">
                <a href="{{ route('vehicles.index') }}" class="btn btn-outline-secondary fw-semibold">
                    <i class="bi bi-truck me-1"></i>{{ __('Mes Véhicules') }}
                </a>
                <a href="{{ route('documents.index') }}" class="btn btn-primary fw-bold">
                    <i class="bi bi-arrow-left me-1"></i>{{ __('Retour à mes documents') }}
                </a>
            </div>
        </div>
    </div>

    @php
        $requestedVehicleId = old('vehicle_id', $parentDocument->vehicle_id ?? request('vehicle_id'));
        $selectedVehicleId = is_scalar($requestedVehicleId) && $vehicles->contains(fn ($vehicle) => (string) $vehicle->id === (string) $requestedVehicleId)
            ? (string) $requestedVehicleId : '';
    @endphp
    <div class="row" x-data="{ 
        title: @js(old('title', '')), 
        start_date: @js(old('start_date', '')), 
        expiry_date: @js(old('expiry_date', '')), 
        type: @js(old('type', $parentDocument->type ?? '')),
        vehicle_id: @js($selectedVehicleId),
        @if(isset($parentDocument))
            vehicleType: @js($parentDocument->vehicle->type_vehicule ?? ''),
            vehicleImmatriculation: @js(strtoupper($parentDocument->vehicle->immatriculation ?? '')),
        @else
            vehicles: @js($vehicles->mapWithKeys(fn($v) => [$v->id => ['type' => $v->type_vehicule, 'immat' => strtoupper($v->immatriculation), 'label' => $v->make . ' ' . $v->model]])->toArray()),
        @endif
        vehiclesWithAssurance: @js(collect($vehiclesWithAssurance ?? [])->map(fn ($id) => (int) $id)->values()->all()),
        isOldExpiry: false,
        checkExpiry() {
            const dateStr = this.expiry_date;
            if (!dateStr) { this.isOldExpiry = false; return; }
            const date = new Date(dateStr);
            const oneYearAgo = new Date();
            oneYearAgo.setFullYear(oneYearAgo.getFullYear() - 1);
            this.isOldExpiry = date < oneYearAgo;
        },
        getTypeLabel() {
            const types = {
                'assurance': '{{ __('Assurance') }}',
                'visite_technique': '{{ __('Visite technique') }}',
                'vignette': '{{ __('Vignette (TVM)') }}',
                'carte_grise': '{{ __('Carte grise') }}',
                'permis': '{{ __('Permis de conduire') }}',
                'autre': '{{ __('Autre') }}'
            };
            return types[this.type] || '{{ __('Type de document') }}';
        },
        getVehicleImmat() {
            @if(isset($parentDocument))
                return this.vehicleImmatriculation;
            @else
                return (this.vehicle_id && this.vehicles[this.vehicle_id]) ? this.vehicles[this.vehicle_id].immat : '{{ __('Immatriculation') }}';
            @endif
        },
        getVehicleType() {
            @if(isset($parentDocument))
                return this.vehicleType;
            @else
                return (this.vehicle_id && this.vehicles[this.vehicle_id]) ? this.vehicles[this.vehicle_id].type : '';
            @endif
        },
        hasExistingAssurance() {
            return this.type === 'assurance' && this.vehicle_id && this.vehiclesWithAssurance.includes(Number(this.vehicle_id));
        },
        showVtAlert() {
            const vType = this.getVehicleType();
            return this.type === 'visite_technique' && ['moto', 'tricycle'].includes(vType);
        }
    }" x-init="checkExpiry()">
        <div class="col-lg-7 col-xl-8">
            <div class="card content-card mb-4">
                <div class="card-header d-flex align-items-center justify-content-between gap-3">
                    <h3 class="card-title fw-bold">
                        <i class="bi bi-file-earmark-plus me-2"></i> 
                        {{ isset($parentDocument) ? __('Renouveler un document') : __('Ajouter un document') }}
                    </h3>
                    <span class="badge text-bg-light text-dark fw-semibold">
                        {{ isset($parentDocument) ? __('Étape 2') : __('Étape 1') }}
                    </span>
                </div>
                <form method="POST" action="{{ route('documents.store') }}" enctype="multipart/form-data">
                    @csrf
                    @if(isset($parentDocument))
                        <input type="hidden" name="parent_document_id" value="{{ $parentDocument->id }}">
                    @endif

                    <div class="card-body">
                        <p class="small text-muted mb-4">
                            @if(isset($parentDocument))
                                {{ __('Renouvellement de :') }} {{ $parentDocument->title ?? ucfirst(str_replace('_', ' ', $parentDocument->type)) }}
                            @else
                                {{ __('Renseignez les informations du document administratif.') }}
                            @endif
                        </p>

                        {{-- Alertes dynamiques via AlpineJS --}}
                        <div x-cloak x-show.important="showVtAlert()" class="alert alert-warning d-flex gap-2" role="alert">
                            <i class="bi bi-exclamation-triangle-fill flex-shrink-0 mt-1"></i>
                            <span>{{ __('Les motos et tricycles sont exonérés de visite technique au Bénin. Vérifiez la réglementation applicable.') }}</span>
                        </div>
                        <div x-cloak x-show.important="hasExistingAssurance()" class="alert alert-info d-flex gap-2" role="alert">
                            <i class="bi bi-info-circle-fill flex-shrink-0 mt-1"></i>
                            <span>{{ __('Une assurance existe déjà pour ce véhicule. Si c\'est un renouvellement, utilisez l\'action "Renouveler" depuis le document existant.') }}</span>
                        </div>
                        <div x-cloak x-show.important="isOldExpiry" class="alert alert-danger d-flex gap-2" role="alert">
                            <i class="bi bi-x-circle-fill flex-shrink-0 mt-1"></i>
                            <span>{{ __('La date d\'expiration saisie est dans le passé (plus d\'un an). Ce document sera immédiatement marqué comme expiré.') }}</span>
                        </div>

                        <div class="row g-3">
                            {{-- Véhicule --}}
                            <div class="col-12">
                                <label for="vehicle_id" class="form-label fw-bold">{{ __('Véhicule') }} <span class="text-danger">*</span></label>
                                @if(isset($parentDocument))
                                    <input type="hidden" name="vehicle_id" value="{{ $parentDocument->vehicle_id }}">
                                    <div class="form-control bg-light text-muted">
                                        {{ strtoupper($parentDocument->vehicle->immatriculation ?? '—') }}
                                        — {{ $parentDocument->vehicle->make ?? '' }} {{ $parentDocument->vehicle->model ?? '' }}
                                    </div>
                                @else
                                    <select id="vehicle_id" name="vehicle_id" required x-model="vehicle_id"
                                            class="form-select {{ $errors->has('vehicle_id') ? 'is-invalid' : '' }}">
                                        <option value="">{{ __('Sélectionner un véhicule…') }}</option>
                                        @foreach($vehicles as $vehicle)
                                            <option value="{{ $vehicle->id }}" @selected($selectedVehicleId === (string) $vehicle->id)>
                                                {{ strtoupper($vehicle->immatriculation) }} — {{ $vehicle->make }} {{ $vehicle->model }}
                                            </option>
                                        @endforeach
                                    </select>
                                @error('vehicle_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                @endif
                            </div>

                            <div class="col-md-6">
                                <label for="type" class="form-label fw-bold">{{ __('Type de document') }} <span class="text-danger">*</span></label>
                                @if(isset($parentDocument))
                                    <input type="hidden" name="type" value="{{ $parentDocument->type }}">
                                    <div class="form-control bg-light text-muted">{{ ucfirst(str_replace('_', ' ', $parentDocument->type)) }}</div>
                                @else
                                    <select id="type" name="type" required x-model="type"
                                            class="form-select {{ $errors->has('type') ? 'is-invalid' : '' }}">
                                        <option value="">{{ __('Sélectionner…') }}</option>
                                        <option value="carte_grise">{{ __('Carte grise') }}</option>
                                        <option value="assurance">{{ __('Assurance') }}</option>
                                        <option value="visite_technique">{{ __('Visite technique') }}</option>
                                        <option value="vignette">{{ __('Vignette') }}</option>
                                        <option value="permis">{{ __('Permis de conduire') }}</option>
                                        <option value="autre">{{ __('Autre') }}</option>
                                    </select>
                                    @error('type')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                @endif
                            </div>

                            <div class="col-md-6">
                                <label for="title" class="form-label fw-bold">{{ __('Titre') }} <span class="text-muted fw-normal">({{ __('optionnel') }})</span></label>
                                <input id="title" type="text" name="title" x-model="title"
                                       class="form-control {{ $errors->has('title') ? 'is-invalid' : '' }}" placeholder="{{ __('Ex : Assurance NSIA 2025') }}">
                                @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-md-6">
                                <label for="start_date" class="form-label fw-bold">{{ __('Date d\'émission') }}</label>
                                <input id="start_date" type="date" name="start_date" x-model="start_date"
                                       class="form-control {{ $errors->has('start_date') ? 'is-invalid' : '' }}">
                                @error('start_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-md-6">
                                <label for="expiry_date" class="form-label fw-bold">{{ __('Date d\'expiration') }} <span class="text-muted fw-normal">({{ __('optionnel') }})</span></label>
                                <input id="expiry_date" type="date" name="expiry_date" x-model="expiry_date"
                                       @change="checkExpiry()" @input="checkExpiry()"
                                       class="form-control {{ $errors->has('expiry_date') ? 'is-invalid' : '' }}">
                                @error('expiry_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-12 mt-3">
                                <label class="form-label fw-bold">{{ __('Fichier') }} <span class="text-danger">*</span></label>
                                <label for="file" class="d-flex align-items-center gap-3 border border-secondary border-dashed rounded p-3 bg-light" style="cursor:pointer; border-style:dashed!important;">
                                    <i class="bi bi-paperclip fs-4 text-muted"></i>
                                    <div>
                                        <p class="mb-0 small fw-bold text-primary">{{ __('Cliquez pour joindre un fichier') }}</p>
                                        <p class="mb-0 text-muted small">{{ __('PDF, JPG, PNG — max 5 Mo') }}</p>
                                    </div>
                                    <input id="file" type="file" name="file" class="d-none {{ $errors->has('file') ? 'is-invalid' : '' }}" required
                                           accept=".pdf,.jpg,.jpeg,.png"
                                           onchange="document.getElementById('file-chosen').textContent = this.files[0]?.name ?? ''">
                                </label>
                                <p id="file-chosen" class="small text-primary fw-bold mt-1">&nbsp;</p>
                                @error('file')<div class="text-danger small">{{ $message }}</div>@enderror
                            </div>
                        </div>
                    </div>

                    <div class="card-footer d-flex justify-content-end gap-2 bg-light">
                        <a href="{{ route('documents.index') }}" class="btn btn-secondary">{{ __('Annuler') }}</a>
                        <button type="submit" class="btn btn-primary fw-bold">
                            {{ isset($parentDocument) ? __('Renouveler le document') : __('Enregistrer le document') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <div class="col-lg-5 col-xl-4 d-none d-lg-block">
            <div class="position-sticky" style="top: 20px;">
                <div class="info-box autosur-info-box mb-3">
                    <span class="info-box-icon text-bg-primary"><i class="bi bi-shield-check"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">{{ __('Bon réflexe') }}</span>
                        <span class="small text-muted">{{ __('Ajoutez le fichier final signé pour conserver un historique fiable et faciliter les renouvellements futurs.') }}</span>
                    </div>
                </div>

                <div class="card content-card shadow-sm border-0" style="border-radius: 15px; overflow: hidden; background: linear-gradient(145deg, #ffffff, #f3f4f6);">
                    <div class="p-4 text-white d-flex align-items-center justify-content-between" 
                         :class="{
                            'bg-primary': type === 'assurance',
                            'bg-info': type === 'visite_technique',
                            'bg-warning text-dark': type === 'vignette',
                            'bg-secondary': type === 'carte_grise',
                            'bg-success': type === 'permis',
                            'bg-dark': !type || type === 'autre'
                         }">
                        <div class="d-flex align-items-center gap-3">
                            <i class="bi fs-1" :class="{
                                'bi-shield-check': type === 'assurance',
                                'bi-tools': type === 'visite_technique',
                                'bi-tags': type === 'vignette',
                                'bi-card-heading': type === 'carte_grise',
                                'bi-person-vcard': type === 'permis',
                                'bi-file-earmark-text': !type || type === 'autre'
                            }"></i>
                            <div>
                                <h5 class="mb-0 fw-bold" x-text="getTypeLabel()"></h5>
                                <small class="opacity-75" x-text="getVehicleImmat()"></small>
                            </div>
                        </div>
                    </div>

                    <div class="card-body p-4">
                        <h4 class="fw-bold mb-4" x-text="title || getTypeLabel()"></h4>
                        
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
                                    <div class="bg-light rounded p-2" :class="isOldExpiry ? 'text-danger' : 'text-primary'">
                                        <i class="bi bi-calendar-x fs-5"></i>
                                    </div>
                                    <div>
                                        <p class="text-muted small mb-0 fw-bold text-uppercase">{{ __('Expiration') }}</p>
                                        <p class="mb-0 fw-medium" :class="{'text-danger fw-bold': isOldExpiry}" x-text="expiry_date ? new Date(expiry_date).toLocaleDateString('fr-FR') : '{{ __('Permanent') }}'"></p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card content-card mt-3">
                    <div class="card-header">
                        <h6 class="card-title fw-bold mb-0">{{ __('Checklist document') }}</h6>
                    </div>
                    <div class="card-body">
                        <ul class="list-unstyled small text-muted mb-0 d-grid gap-2">
                            <li><i class="bi bi-check2-circle text-success me-2"></i>{{ __('Rattachez le document au bon véhicule.') }}</li>
                            <li><i class="bi bi-check2-circle text-success me-2"></i>{{ __('Contrôlez la date d’expiration avant l’envoi.') }}</li>
                            <li><i class="bi bi-check2-circle text-success me-2"></i>{{ __('Préférez un PDF lisible pour l’archivage.') }}</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
