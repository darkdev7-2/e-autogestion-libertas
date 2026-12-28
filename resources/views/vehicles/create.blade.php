@extends(auth()->user()->panelLayoutView())

@section('header', __('Nouveau véhicule'))

@section('breadcrumb')
    <x-breadcrumb :items="[
        ['label' => __('Mes Véhicules'), 'url' => route('vehicles.index')],
        ['label' => __('Nouveau véhicule')],
    ]" />
@endsection

@section('content')
    @php
        $atLimit = $planUsage['at_limit'] ?? false;
        $initialStatus = $atLimit ? 'archive' : old('statut', 'actif');
        $initialType = old('type_vehicule', $selectedVehicleType ?? 'auto');
    @endphp

    @if ($atLimit)
        <div class="card content-card border-warning mb-4">
            <div class="card-body">
                <h2 class="h4 mb-2">{{ __('Limite :plan atteinte', ['plan' => $planUsage['name']]) }}</h2>
                <p class="fw-semibold mb-2">{{ __(':used sur :limit véhicules actifs', $planUsage) }}</p>
                <p class="text-muted">
                    {{ $subscriptionSalesEnabled ? __('Pour ajouter un véhicule actif, archivez-en un ou choisissez une autre formule.') : __('subscription_sales.archive_vehicle') }}
                </p>
                <div class="d-flex flex-wrap gap-2">
                    @if ($subscriptionSalesEnabled)
                        <a href="{{ route('client.subscription.show') }}#plan-offers" class="btn btn-primary fw-semibold">{{ __('Comparer les formules') }}</a>
                    @endif
                    <a href="{{ route('vehicles.index') }}" class="btn btn-outline-secondary">{{ __('Retour à mes véhicules') }}</a>
                </div>
            </div>
        </div>
    @else
    <div class="card content-card autosur-toolbar-card border-0 mb-4">
        <div class="card-body d-flex flex-wrap align-items-center gap-3">
            <div class="flex-grow-1">
                <span class="badge text-bg-primary-subtle text-primary text-uppercase fw-semibold mb-2">{{ __('Nouveau véhicule') }}</span>
                <h2 class="h4 fw-bold text-dark mb-1">{{ __('Enregistrer un véhicule') }}</h2>
                <p class="text-muted mb-0">{{ __('Ajoutez un véhicule à votre espace pour suivre ses documents, rappels et renouvellements depuis le tableau de bord.') }}</p>
                @if ($planUsage !== null)
                    <p class="small fw-semibold mt-2 mb-0">{{ $planUsage['label'] }} · {{ __(':used sur :limit véhicules actifs', $planUsage) }}</p>
                @endif
            </div>
            <div class="ms-auto d-flex flex-wrap gap-2 flex-shrink-0">
                <a href="{{ route('documents.create') }}" class="btn btn-outline-secondary fw-semibold">
                    <i class="bi bi-file-earmark-plus me-1"></i>{{ __('Ajouter un document') }}
                </a>
                <a href="{{ route('vehicles.index') }}" class="btn btn-primary fw-bold">
                    <i class="bi bi-arrow-left me-1"></i>{{ __('Retour à mes véhicules') }}
                </a>
            </div>
        </div>
    </div>
    @endif

    @if ($atLimit)
        <details @if ($errors->any() && old('statut') === 'archive') open @endif>
            <summary class="mb-3 fw-semibold text-primary">{{ __('Enregistrer un véhicule directement en archive') }}</summary>
    @endif
    <div class="row" x-data="{ 
        make: @js(old('make', '')), 
        model: @js(old('model', '')), 
        immatriculation: @js(old('immatriculation', '')), 
        year: @js(old('year', '')),
        type_vehicule: @js($initialType),
        statut: @js($initialStatus)
    }">
        <div class="col-lg-7 col-xl-8">
            <div class="card content-card mb-4">
                <div class="card-header d-flex align-items-center justify-content-between gap-3">
                    <h3 class="card-title fw-bold mb-0"><i class="bi bi-car-front-fill me-2"></i>{{ __('Enregistrer un véhicule') }}</h3>
                    <span class="badge text-bg-light text-dark fw-semibold">{{ __('Étape 1') }}</span>
                </div>
                <form method="POST" action="{{ route('vehicles.store') }}">
                    @csrf
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="make" class="form-label fw-bold">{{ __('Marque') }} <span class="text-danger">*</span></label>
                                <input id="make" type="text" name="make" x-model="make" required autofocus
                                       class="form-control {{ $errors->has('make') ? 'is-invalid' : '' }}"
                                       placeholder="{{ __('Toyota, Honda, Peugeot…') }}">
                                @error('make')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-md-6">
                                <label for="model" class="form-label fw-bold">{{ __('Modèle') }} <span class="text-danger">*</span></label>
                                <input id="model" type="text" name="model" x-model="model" required
                                       class="form-control {{ $errors->has('model') ? 'is-invalid' : '' }}"
                                       placeholder="{{ __('Corolla, Civic, 308…') }}">
                                @error('model')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-md-6">
                                <label for="immatriculation" class="form-label fw-bold">{{ __('Immatriculation') }} <span class="text-danger">*</span></label>
                                <input id="immatriculation" type="text" name="immatriculation"
                                       x-model="immatriculation" required
                                       class="form-control text-uppercase font-monospace {{ $errors->has('immatriculation') ? 'is-invalid' : '' }}"
                                       placeholder="{{ __('AB 1234 BJ') }}"
                                       @input="immatriculation = $event.target.value.toUpperCase()">
                                @error('immatriculation')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-md-6">
                                <label for="year" class="form-label fw-bold">{{ __('Année') }} <span class="text-muted fw-normal">({{ __('optionnel') }})</span></label>
                                <input id="year" type="number" name="year" x-model="year"
                                       min="1980" max="{{ date('Y') + 1 }}"
                                       class="form-control {{ $errors->has('year') ? 'is-invalid' : '' }}"
                                       placeholder="{{ date('Y') }}">
                                @error('year')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-md-6">
                                <label for="type_vehicule" class="form-label fw-bold">{{ __('Type de véhicule') }} <span class="text-danger">*</span></label>
                                <select id="type_vehicule" name="type_vehicule" required x-model="type_vehicule"
                                        class="form-select {{ $errors->has('type_vehicule') ? 'is-invalid' : '' }}">
                                    <option value="auto" @selected($initialType === 'auto')>{{ __('Voiture') }}</option>
                                    <option value="moto" @selected($initialType === 'moto')>{{ __('Moto') }}</option>
                                    <option value="tricycle" @selected($initialType === 'tricycle')>{{ __('Tricycle') }}</option>
                                    <option value="camion" @selected($initialType === 'camion')>{{ __('Camion') }}</option>
                                </select>
                                @error('type_vehicule')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-md-6">
                                <label for="statut" class="form-label fw-bold">{{ __('Statut') }}</label>
                                <select id="statut" name="statut" x-model="statut"
                                        class="form-select {{ $errors->has('statut') ? 'is-invalid' : '' }}">
                                    @unless ($atLimit)
                                        <option value="actif" @selected($initialStatus === 'actif')>{{ __('Actif') }}</option>
                                    @endunless
                                    <option value="archive" @selected($initialStatus === 'archive')>{{ __('Archivé') }}</option>
                                </select>
                                @error('statut')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-12">
                                <label for="numero_chassis" class="form-label fw-bold">
                                    {{ __('Numéro de châssis') }} <span class="text-muted fw-normal">({{ __('optionnel') }})</span>
                                </label>
                                <input id="numero_chassis" type="text" name="vin" value="{{ old('vin') }}"
                                       class="form-control text-uppercase font-monospace {{ $errors->has('vin') ? 'is-invalid' : '' }}"
                                       placeholder="{{ __('VIN / N° châssis') }}">
                                @error('vin')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>
                    </div>
                    <div class="card-footer d-flex justify-content-end gap-2 bg-light">
                        <a href="{{ route('vehicles.index') }}" class="btn btn-secondary">{{ __('Annuler') }}</a>
                        <button type="submit" class="btn btn-primary">{{ __('Enregistrer le véhicule') }}</button>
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
                        <span class="small text-muted">{{ __('Utilisez l’immatriculation exacte du véhicule pour faciliter le suivi des documents et rappels associés.') }}</span>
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
                        <h6 class="card-title fw-bold mb-0">{{ __('Avant de valider') }}</h6>
                    </div>
                    <div class="card-body">
                        <ul class="list-unstyled small text-muted mb-0 d-grid gap-2">
                            <li><i class="bi bi-check2-circle text-success me-2"></i>{{ __('Vérifiez la plaque et le numéro de châssis.') }}</li>
                            <li><i class="bi bi-check2-circle text-success me-2"></i>{{ __('Choisissez le bon type de véhicule pour affiner les rappels.') }}</li>
                            <li><i class="bi bi-check2-circle text-success me-2"></i>{{ __('Archivez seulement les véhicules réellement sortis de circulation.') }}</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @if ($atLimit)
        </details>
    @endif
@endsection
