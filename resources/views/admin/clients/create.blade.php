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
            <div class="card card-primary card-outline mb-4">
                <div class="card-header">
                    <h3 class="card-title fw-bold">
                        <i class="bi bi-person-plus-fill me-2"></i> {{ __('Ajouter un nouveau client') }}
                    </h3>
                </div>
                
                <form action="{{ route('admin.clients.store') }}" method="POST">
                    @csrf
                    
                    <div class="card-body">
                        <p class="small text-muted mb-4">{{ __("Un e-mail sera envoyé pour qu'il définisse son mot de passe.") }}</p>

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
                                    Email <span class="text-danger">*</span>
                                </label>
                                <input type="email" id="email" name="email" x-model="email"
                                       required
                                       class="form-control {{ $errors->has('email') ? 'is-invalid' : '' }}"
                                       placeholder="client@exemple.com">
                                @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-md-6">
                                <label for="phone" class="form-label fw-bold">
                                    {{ __('Téléphone') }}
                                </label>
                                <input type="text" id="phone" name="phone" x-model="phone"
                                       class="form-control {{ $errors->has('phone') ? 'is-invalid' : '' }}"
                                       placeholder="+229 97 00 00 00">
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

                    <div class="card-footer d-flex justify-content-end gap-2 bg-light">
                        <a href="{{ route('admin.clients.index') }}" class="btn btn-secondary">{{ __('Annuler') }}</a>
                        <button type="submit" class="btn btn-primary fw-bold">{{ __('Créer le client') }}</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- BLOC DROITE : APERÇU (40%) --}}
        <div class="col-lg-5 col-xl-4 d-none d-lg-block">
            <div class="position-sticky" style="top: 20px;">
                <div class="card shadow-sm border-0" style="border-radius: 15px; overflow: hidden;">
                    <div class="bg-primary" style="height: 100px;"></div>
                    <div class="card-body text-center pt-0">
                        <div class="bg-white rounded-circle d-inline-flex align-items-center justify-content-center shadow-sm" 
                             style="width: 80px; height: 80px; margin-top: -40px; border: 4px solid white;">
                            <i class="bi bi-person-fill text-primary" style="font-size: 2.5rem;"></i>
                        </div>
                        <h4 class="fw-bold mt-3 mb-1" x-text="name || '{{ __('Nom complet') }}'"></h4>
                        <p class="text-muted mb-3" x-text="email || 'client@exemple.com'"></p>
                        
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
