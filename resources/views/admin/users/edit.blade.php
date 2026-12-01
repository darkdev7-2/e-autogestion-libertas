@extends('layouts.admin')

@section('header', __('Modifier utilisateur'))

@section('breadcrumb')
    <x-breadcrumb :items="[
        ['label' => __('Utilisateurs'), 'url' => route('admin.users.index')],
        ['label' => $user->name],
        ['label' => __('Modifier')],
    ]" />
@endsection

@section('content')
    <div class="row" x-data="{ 
        name: @js(old('name', $user->name)), 
        email: @js(old('email', $user->email)), 
        phone: @js(old('phone', $user->phone)), 
        role: @js(old('role', $user->role ?? 'client'))
    }">
        {{-- BLOC GAUCHE : FORMULAIRE (60%) --}}
        <div class="col-lg-7 col-xl-8">
            <div class="card card-warning card-outline mb-4">
                <div class="card-header">
                    <h3 class="card-title fw-bold">
                        <i class="bi bi-person-gear me-2"></i> {{ __('Modifier utilisateur') }}
                    </h3>
                </div>
                
                <form action="{{ route('admin.users.update', $user) }}" method="POST">
                    @csrf
                    @method('PUT')
                    
                    <div class="card-body">
                        @php
                            $roleColors = [
                                'admin'        => 'bg-primary',
                                'prestataire'  => 'bg-purple', // Requiert une classe CSS personnalisée ou utiliser bg-info
                                'collaborateur'=> 'bg-warning',
                                'partner'      => 'bg-success',
                                'client'       => 'bg-secondary',
                            ];
                            $avatarClass = $roleColors[$user->role ?? 'client'] ?? $roleColors['client'];
                            if($avatarClass == 'bg-purple') $avatarClass = 'bg-info'; // Fallback for Bootstrap 5 standard colors
                        @endphp

                        <div class="d-flex align-items-center mb-4 pb-3 border-bottom">
                            <div class="d-flex align-items-center justify-content-center text-white rounded-circle fw-bold me-3 {{ $avatarClass }}" style="width: 48px; height: 48px; font-size: 1.2rem;">
                                {{ strtoupper(substr($user->name, 0, 2)) }}
                            </div>
                            <div>
                                <h5 class="mb-0 fw-bold">{{ $user->name }}</h5>
                                <p class="text-muted mb-0 small">{{ $user->email }}</p>
                            </div>
                        </div>

                        <h5 class="fw-bold mb-3 border-bottom pb-2">{{ __('Informations personnelles') }}</h5>
                        <div class="row g-3 mb-4">
                            <div class="col-12">
                                <label for="name" class="form-label fw-bold">
                                    {{ __('Nom complet') }} <span class="text-danger">*</span>
                                </label>
                                <input type="text" id="name" name="name" x-model="name"
                                       required autofocus
                                       class="form-control {{ $errors->has('name') ? 'is-invalid' : '' }}">
                                @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-md-6">
                                <label for="email" class="form-label fw-bold">
                                    Email <span class="text-danger">*</span>
                                </label>
                                <input type="email" id="email" name="email" x-model="email"
                                       required
                                       class="form-control {{ $errors->has('email') ? 'is-invalid' : '' }}">
                                @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-md-6">
                                <label for="phone" class="form-label fw-bold">
                                    {{ __('Téléphone') }}
                                </label>
                                <input type="text" id="phone" name="phone" x-model="phone"
                                       class="form-control {{ $errors->has('phone') ? 'is-invalid' : '' }}">
                                @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-12">
                                <label for="role" class="form-label fw-bold">
                                    {{ __('Rôle') }} <span class="text-danger">*</span>
                                </label>
                                <select id="role" name="role" required x-model="role"
                                        class="form-select {{ $errors->has('role') ? 'is-invalid' : '' }}">
                                    <option value="client">{{ __('Client') }}</option>
                                    <option value="collaborateur">{{ __('Collaborateur') }}</option>
                                    <option value="prestataire">{{ __('Prestataire') }}</option>
                                    <option value="partner">{{ __('Partenaire') }}</option>
                                    <option value="admin">{{ __('Administrateur') }}</option>
                                </select>
                                <div class="form-text text-warning">
                                    <i class="bi bi-exclamation-triangle-fill me-1"></i>
                                    {{ __('Changer le rôle modifie les permissions immédiatement.') }}
                                </div>
                                @error('role')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>

                        <h5 class="fw-bold mb-3 border-bottom pb-2">
                            {{ __('Mot de passe') }} <span class="fw-normal text-muted small">({{ __('laisser vide pour ne pas modifier') }})</span>
                        </h5>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="password" class="form-label fw-bold">
                                    {{ __('Nouveau mot de passe') }}
                                </label>
                                <input type="password" id="password" name="password"
                                       autocomplete="new-password"
                                       class="form-control {{ $errors->has('password') ? 'is-invalid' : '' }}">
                                @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label for="password_confirmation" class="form-label fw-bold">
                                    {{ __('Confirmation') }}
                                </label>
                                <input type="password" id="password_confirmation" name="password_confirmation"
                                       autocomplete="new-password"
                                       class="form-control">
                            </div>
                        </div>
                    </div>

                    <div class="card-footer d-flex justify-content-end gap-2 bg-light">
                        <a href="{{ route('admin.users.index') }}" class="btn btn-secondary">{{ __('Annuler') }}</a>
                        <button type="submit" class="btn btn-warning fw-bold text-white">{{ __('Mettre à jour') }}</button>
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
                            <i class="bi bi-person-badge-fill text-primary" style="font-size: 2.5rem;"></i>
                        </div>
                        
                        <div class="mt-2">
                            <span class="badge text-uppercase" 
                                  :class="{
                                      'bg-primary': role === 'admin',
                                      'bg-info': role === 'prestataire',
                                      'bg-warning': role === 'collaborateur',
                                      'bg-success': role === 'partner',
                                      'bg-secondary': role === 'client'
                                  }"
                                  x-text="role"></span>
                        </div>

                        <h4 class="fw-bold mt-2 mb-1" x-text="name || '{{ __('Nom complet') }}'"></h4>
                        <p class="text-muted mb-3" x-text="email || 'utilisateur@libertas.bj'"></p>
                        
                        <div class="d-flex flex-column gap-2 text-start mt-4 px-3">
                            <div class="d-flex align-items-center text-secondary small">
                                <i class="bi bi-telephone-fill me-3 fs-5 text-primary"></i>
                                <span x-text="phone || '{{ __('Non renseigné') }}'"></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
