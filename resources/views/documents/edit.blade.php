@extends('layouts.client')

@section('header', __('Modifier') . ' · ' . ($document->title ?? ucfirst(str_replace('_', ' ', $document->type))))

@section('breadcrumb')
    <x-breadcrumb :items="[
        ['label' => __('Mes Documents'), 'url' => route('documents.index')],
        ['label' => $document->title ?? ucfirst(str_replace('_', ' ', $document->type))],
        ['label' => __('Modifier')],
    ]" />
@endsection

@section('content')
    <div class="card content-card autosur-toolbar-card border-0 mb-4">
        <div class="card-body d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3">
            <div>
                <span class="badge text-bg-primary-subtle text-primary text-uppercase fw-semibold mb-2">{{ __('Mise à jour document') }}</span>
                <h2 class="h4 fw-bold text-dark mb-1">{{ __('Modifier le document') }}</h2>
                <p class="text-muted mb-0">{{ __('Mettez à jour les dates, le titre ou le montant sans casser l’historique du document déjà enregistré.') }}</p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                @if($document->vehicle)
                    <a href="{{ route('vehicles.show', $document->vehicle) }}" class="btn btn-outline-secondary fw-semibold">
                        <i class="bi bi-truck me-1"></i>{{ __('Retour au véhicule') }}
                    </a>
                @endif
                <a href="{{ route('documents.index') }}" class="btn btn-primary fw-bold">
                    <i class="bi bi-arrow-left me-1"></i>{{ __('Retour à mes documents') }}
                </a>
            </div>
        </div>
    </div>

    <div class="row" x-data="{ 
        title: @js(old('title', $document->title)), 
        start_date: @js(old('start_date', $document->start_date?->format('Y-m-d'))), 
        expiry_date: @js(old('expiry_date', $document->expiry_date?->format('Y-m-d'))), 
        amount: @js(old('amount', $document->amount)),
        type: @js($document->type),
        vehicleImmatriculation: @js($document->vehicle ? strtoupper($document->vehicle->immatriculation) : ''),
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
        }
    }" x-init="checkExpiry()">
        <div class="col-lg-7 col-xl-8">
            <div class="card content-card mb-4">
                <div class="card-header d-flex align-items-center justify-content-between gap-3">
                    <h3 class="card-title fw-bold">
                        <i class="bi bi-pencil-fill me-2"></i> {{ __('Modifier le document') }}
                    </h3>
                    <span class="badge text-bg-light text-dark fw-semibold">{{ __('Édition') }}</span>
                </div>
                <form method="POST" action="{{ route('documents.update', $document) }}">
                    @csrf
                    @method('PUT')
                    
                    <div class="card-body">
                        <p class="small text-muted mb-4">
                            {{ ucfirst(str_replace('_', ' ', $document->type)) }}
                            @if($document->vehicle)
                                · <code class="fw-bold">{{ strtoupper($document->vehicle->immatriculation) }}</code>
                            @endif
                        </p>

                        <div x-cloak x-show.important="isOldExpiry" class="alert alert-danger d-flex gap-2" role="alert">
                            <i class="bi bi-x-circle-fill flex-shrink-0 mt-1"></i>
                            <span>{{ __('La date d\'expiration actuelle est déjà dépassée de plus d\'un an. Vérifiez si un renouvellement est plus adapté qu\'une simple mise à jour.') }}</span>
                        </div>

                        <div class="row g-3">
                            <div class="col-12">
                                <label for="title" class="form-label fw-bold">{{ __('Titre') }}</label>
                                <input id="title" type="text" name="title" x-model="title"
                                       class="form-control {{ $errors->has('title') ? 'is-invalid' : '' }}"
                                       placeholder="{{ __('Ex : Assurance NSIA 2025') }}">
                                @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-md-6">
                                <label for="start_date" class="form-label fw-bold">{{ __('Date d\'émission') }}</label>
                                <input id="start_date" type="date" name="start_date" x-model="start_date"
                                       class="form-control {{ $errors->has('start_date') ? 'is-invalid' : '' }}">
                                @error('start_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-md-6">
                                <label for="expiry_date" class="form-label fw-bold">{{ __('Date d\'expiration') }}</label>
                                <input id="expiry_date" type="date" name="expiry_date" x-model="expiry_date"
                                       @change="checkExpiry()" @input="checkExpiry()"
                                       class="form-control {{ $errors->has('expiry_date') ? 'is-invalid' : '' }}">
                                @error('expiry_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            @if($document->amount !== null)
                                <div class="col-12">
                                    <label for="amount" class="form-label fw-bold">{{ __('Montant (XOF)') }}</label>
                                    <input id="amount" type="number" name="amount" x-model="amount" min="0" step="1"
                                           class="form-control {{ $errors->has('amount') ? 'is-invalid' : '' }}" placeholder="15 000">
                                    @error('amount')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                            @endif
                        </div>
                    </div>

                    <div class="card-footer d-flex justify-content-end gap-2 bg-light">
                        <a href="{{ url()->previous() }}" class="btn btn-secondary">{{ __('Annuler') }}</a>
                        <button type="submit" class="btn btn-primary fw-bold">{{ __('Mettre à jour') }}</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="col-lg-5 col-xl-4 d-none d-lg-block">
            <div class="position-sticky" style="top: 20px;">
                <div class="info-box autosur-info-box mb-3">
                    <span class="info-box-icon text-bg-primary"><i class="bi bi-shield-check"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">{{ __('Contexte document') }}</span>
                        <span class="small text-muted">{{ __('Le fichier d’origine reste inchangé sur cet écran. Passez par le renouvellement si vous remplacez réellement la pièce.') }}</span>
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
                                    <div class="bg-light rounded p-2" :class="isOldExpiry ? 'text-danger' : 'text-primary'">
                                        <i class="bi bi-calendar-x fs-5"></i>
                                    </div>
                                    <div>
                                        <p class="text-muted small mb-0 fw-bold text-uppercase">{{ __('Expiration') }}</p>
                                        <p class="mb-0 fw-medium" :class="{'text-danger fw-bold': isOldExpiry}" x-text="expiry_date ? new Date(expiry_date).toLocaleDateString('fr-FR') : '{{ __('Permanent') }}'"></p>
                                    </div>
                                </div>
                            </div>

                            @if($document->amount !== null)
                                <div class="col-12">
                                    <div class="d-flex align-items-start gap-3">
                                        <div class="bg-light rounded p-2 text-success">
                                            <i class="bi bi-cash fs-5"></i>
                                        </div>
                                        <div>
                                            <p class="text-muted small mb-0 fw-bold text-uppercase">{{ __('Montant') }}</p>
                                            <p class="mb-0 fw-medium" x-text="amount ? amount + ' XOF' : '0 XOF'"></p>
                                        </div>
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="card content-card mt-3">
                    <div class="card-header">
                        <h6 class="card-title fw-bold mb-0">{{ __('Checklist document') }}</h6>
                    </div>
                    <div class="card-body">
                        <ul class="list-unstyled small text-muted mb-0 d-grid gap-2">
                            <li><i class="bi bi-check2-circle text-success me-2"></i>{{ __('Vérifiez les dates avant d’enregistrer la mise à jour.') }}</li>
                            <li><i class="bi bi-check2-circle text-success me-2"></i>{{ __('Conservez un titre clair pour retrouver rapidement la pièce.') }}</li>
                            <li><i class="bi bi-check2-circle text-success me-2"></i>{{ __('Utilisez le renouvellement si un nouveau fichier remplace l’ancien document.') }}</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
