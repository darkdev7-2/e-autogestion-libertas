@extends('layouts.admin')

@section('header', __('Nouveau client'))

@section('breadcrumb')
    <x-breadcrumb :items="[
        ['label' => __('Clients'), 'url' => route('admin.clients.index')],
        ['label' => __('Nouveau client')],
    ]" />
@endsection

@section('content')
    <div class="row" x-data="{ 
        name: @js(old('name', '')), 
        email: @js(old('email', '')), 
        phone: @js(old('phone', '')), 
        address: @js(old('address', '')), 
        city: @js(old('city', ''))
    }">
        {{-- BLOC GAUCHE : FORMULAIRE (60%) --}}
        <div class="col-lg-7 col-xl-8">
            <div class="card content-card admin-form-card mb-4">
                <div class="card-header">
                    <h3 class="card-title fw-bold">
                        <i class="bi bi-person-plus-fill me-2"></i> {{ __('Ajouter un nouveau client') }}
                    </h3>
                </div>
                
                <form action="{{ route('admin.clients.store') }}" method="POST">
                    @csrf
                    
                    <div class="card-body">
                        <p class="small text-muted mb-4">{{ __('client_phone.invitation') }}</p>

                        <div class="row g-3">
                            <div class="col-12">
                                <label for="name" class="form-label fw-bold">
                                    {{ __('Nom complet') }} <span class="text-danger">*</span>
                                </label>
                                <input type="text" id="name" name="name" x-model="name"
                                       autofocus required
                                       class="form-control {{ $errors->has('name') ? 'is-invalid' : '' }}"
                                       placeholder="{{ __('Jean Dupont') }}">
                                @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-md-6">
                                <label for="email" class="form-label fw-bold">
                                    {{ __('client_phone.optional_email') }}
                                </label>
                                <input type="email" id="email" name="email" x-model="email"
                                       class="form-control {{ $errors->has('email') ? 'is-invalid' : '' }}"
                                       placeholder="client@exemple.com">
                                @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                <div class="form-text">{{ __('client_phone.admin_help') }}</div>
                            </div>

                            <div class="col-md-6">
                                <label for="phone" class="form-label fw-bold">
                                    {{ __('Téléphone') }} <span class="text-danger">*</span>
                                </label>
                                <input type="text" id="phone" name="phone" x-model="phone" required
                                       class="form-control {{ $errors->has('phone') ? 'is-invalid' : '' }}"
                                       placeholder="+229 01 97 00 00 00">
                                @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-md-6">
                                <label for="address" class="form-label fw-bold">
                                    {{ __('Adresse') }}
                                </label>
                                <input type="text" id="address" name="address" x-model="address"
                                       class="form-control {{ $errors->has('address') ? 'is-invalid' : '' }}"
                                       placeholder="{{ __('Rue, quartier...') }}">
                                @error('address')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-md-6">
                                <label for="city" class="form-label fw-bold">
                                    {{ __('Ville') }}
                                </label>
                                <input type="text" id="city" name="city" x-model="city"
                                       class="form-control {{ $errors->has('city') ? 'is-invalid' : '' }}"
                                       placeholder="{{ __('Cotonou') }}">
                                @error('city')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>
                    </div>

                    <div class="card-footer d-flex justify-content-end gap-2 bg-white">
                        <a href="{{ route('admin.clients.index') }}" class="btn btn-secondary">{{ __('Annuler') }}</a>
                        <button type="submit" class="btn btn-primary fw-bold">{{ __('Créer le client') }}</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- BLOC DROITE : APERÇU (40%) --}}
        <div class="col-lg-5 col-xl-4 d-none d-lg-block">
            <div class="position-sticky" style="top: 20px;">
                <div class="card content-card admin-form-preview">
                    <div class="admin-preview-band"></div>
                    <div class="card-body text-center pt-0">
                        <div class="admin-preview-avatar" aria-hidden="true">
                            <i class="bi bi-person-fill"></i>
                        </div>
                        <h4 class="fw-bold mt-3 mb-1" x-text="name || '{{ __('Nom complet') }}'"></h4>
                        <p class="text-muted mb-3" x-text="email || '{{ __('Non renseigné') }}'"></p>
                        
                        <div class="d-flex flex-column gap-2 text-start mt-4 px-3">
                            <div class="d-flex align-items-center text-secondary small">
                                <i class="bi bi-telephone-fill me-3 fs-5 text-primary"></i>
                                <span x-text="phone || '{{ __('Non renseigné') }}'"></span>
                            </div>
                            <div class="d-flex align-items-center text-secondary small">
                                <i class="bi bi-geo-alt-fill me-3 fs-5 text-primary"></i>
                                <span>
                                    <span x-text="address || '{{ __('Adresse') }}'"></span>
                                    <template x-if="city">
                                        <span x-text="', ' + city"></span>
                                    </template>
                                </span>
                            </div>
                            <div class="d-flex align-items-center text-secondary small mt-2 pt-2 border-top">
                                <i class="bi bi-shield-lock-fill me-3 fs-5 text-primary"></i>
                                <span>{{ __('Rôle: Client') }}</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
