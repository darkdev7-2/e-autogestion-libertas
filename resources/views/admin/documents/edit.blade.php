@extends('layouts.admin')

@section('header', __('Modifier le document'))

@section('breadcrumb')
    <x-breadcrumb :items="[
        ['label' => __('Documents'), 'url' => route('admin.documents.index')],
        ['label' => $document->title ?? ucfirst(str_replace('_', ' ', $document->type))],
        ['label' => __('Modifier')],
    ]" />
@endsection

@section('content')
    <div class="row" x-data="{ 
        title: @js(old('title', $document->title)), 
        start_date: @js(old('start_date', $document->start_date?->format('Y-m-d'))), 
        expiry_date: @js(old('expiry_date', $document->expiry_date?->format('Y-m-d'))), 
        amount: @js(old('amount', $document->amount)),
        type: @js($document->type),
        vehicleImmatriculation: @js($document->vehicle->immatriculation),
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
                'permis': '{{ __('Permis de conduire') }}'
            };
            return types[this.type] || '{{ __('Type de document') }}';
        }
    }" x-init="checkExpiry()">
        {{-- BLOC GAUCHE : FORMULAIRE (60%) --}}
        <div class="col-lg-7 col-xl-8">
            <div class="card card-warning card-outline mb-4">
                <div class="card-header">
                    <h3 class="card-title fw-bold">
                        <i class="bi bi-file-earmark-text-fill me-2"></i> {{ __('Modifier le document') }}
                    </h3>
                </div>
                
                <form method="POST" action="{{ route('documents.update', $document) }}">
                    @csrf
                    @method('PUT')
                    
                    <div class="card-body">
                        <div class="d-flex align-items-center justify-content-between mb-4 pb-3 border-bottom">
                            <div class="d-flex align-items-center">
                                <div class="d-flex align-items-center justify-content-center bg-primary text-white rounded-circle fw-bold me-3" style="width: 48px; height: 48px;">
                                    <i class="bi bi-file-earmark-text fs-4"></i>
                                </div>
                                <div>
                                    <h5 class="mb-0 fw-bold">{{ $document->title ?? ucfirst(str_replace('_', ' ', $document->type)) }}</h5>
                                    <p class="text-muted mb-0 small">{{ $document->vehicle->immatriculation }} — {{ __($document->type) }}</p>
                                </div>
                            </div>
                            <span class="badge bg-secondary font-monospace">ID #{{ $document->id }}</span>
                        </div>

                        <div class="row g-3">
                            {{-- Titre --}}
                            <div class="col-12">
                                <label for="title" class="form-label fw-bold">
                                    {{ __('Titre personnalisé') }}
                                </label>
                                <input type="text" id="title" name="title"
                                       x-model="title"
                                       class="form-control {{ $errors->has('title') ? 'is-invalid' : '' }}"
                                       placeholder="{{ __('Ex : Assurance NSIA 2026') }}">
                                @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            {{-- Date d'émission --}}
                            <div class="col-md-6">
                                <label for="start_date" class="form-label fw-bold">
                                    {{ __('Date d\'émission') }}
                                </label>
                                <input type="date" id="start_date" name="start_date"
                                       x-model="start_date"
                                       class="form-control {{ $errors->has('start_date') ? 'is-invalid' : '' }}">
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

                            {{-- Montant --}}
                            <div class="col-12">
                                <label for="amount" class="form-label fw-bold">
                                    {{ __('Montant (FCFA)') }}
                                </label>
                                <input type="number" id="amount" name="amount"
                                       x-model="amount"
                                       step="0.01" min="0"
                                       class="form-control {{ $errors->has('amount') ? 'is-invalid' : '' }}">
                                @error('amount')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>
                    </div>

                    <div class="card-footer d-flex justify-content-end gap-2 bg-light">
                        <a href="{{ url()->previous() }}" class="btn btn-secondary">{{ __('Annuler') }}</a>
                        <button type="submit" class="btn btn-warning fw-bold text-white">{{ __('Mettre à jour') }}</button>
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
                                <small class="opacity-75" x-text="vehicleImmatriculation"></small>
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
                                        <p class="text-muted small mb-0 fw-bold text-uppercase">{{ __('Montant') }}</p>
                                        <p class="mb-0 fw-medium" x-text="amount ? amount + ' FCFA' : '0 FCFA'"></p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
