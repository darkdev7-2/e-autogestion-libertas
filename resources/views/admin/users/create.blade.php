@extends('layouts.admin')

@php
    $commercialCreation = $commercialCreation ?? false;
    $title = $commercialCreation ? __('commercial.create') : __('Nouvel utilisateur');
    $backUrl = $commercialCreation ? route('admin.commercials.index') : route('admin.users.index');
    $role = $commercialCreation ? 'commercial' : old('role', 'client');
@endphp

@section('header', $title)

@section('breadcrumb')
    <x-breadcrumb :items="[
        ['label' => $commercialCreation ? __('commercial.admin_title') : __('Utilisateurs'), 'url' => $backUrl],
        ['label' => $title],
    ]" />
@endsection

@section('content')
    <div class="row" x-data="{ 
        name: @js(old('name', '')), 
        email: @js(old('email', '')), 
        phone: @js(old('phone', '')), 
        role: @js($role)
    }">
        {{-- BLOC GAUCHE : FORMULAIRE (60%) --}}
        <div class="col-lg-7 col-xl-8">
            <div class="card content-card admin-form-card mb-4">
                <div class="card-header">
                    <h3 class="card-title fw-bold">
                        <i class="bi bi-person-plus-fill me-2" aria-hidden="true"></i>
                        {{ $commercialCreation ? __('commercial.role') : __('Créer un utilisateur interne') }}
                    </h3>
                </div>
                
                <form action="{{ route($commercialCreation ? 'admin.commercials.store' : 'admin.users.store') }}" method="POST">
                    @csrf
                    
                    <div class="card-body">
                        <h5 class="fw-bold mb-3 border-bottom pb-2">{{ __('Informations') }}</h5>
                        <div class="row g-3 mb-4">
                            <div class="col-12">
                                <label for="name" class="form-label fw-bold">
                                    {{ __('Nom complet') }} <span class="text-danger">*</span>
                                </label>
                                <input type="text" id="name" name="name" x-model="name"
                                       value="{{ old('name') }}"
                                       autofocus required
                                       class="form-control {{ $errors->has('name') ? 'is-invalid' : '' }}"
                                       placeholder="{{ __('Prénom Nom') }}">
                                @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-md-6">
                                <label for="email" class="form-label fw-bold">
                                    Email <span class="text-danger" x-show="role !== 'client'">*</span>
                                </label>
                                <input type="email" id="email" name="email" x-model="email"
                                       value="{{ old('email') }}"
                                       :required="role !== 'client'"
                                       class="form-control {{ $errors->has('email') ? 'is-invalid' : '' }}"
                                       placeholder="utilisateur@libertas.bj">
                                @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-md-6">
                                <label for="phone" class="form-label fw-bold">
                                    {{ __('Téléphone') }}
                                </label>
                                <input type="text" id="phone" name="phone" x-model="phone"
                                       :required="role === 'client' && !email"
                                       value="{{ old('phone') }}"
                                       class="form-control {{ $errors->has('phone') ? 'is-invalid' : '' }}">
                                @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            @if (!$commercialCreation)
                            <div class="col-12">
                                <label for="role" class="form-label fw-bold">
                                    {{ __('Rôle') }} <span class="text-danger">*</span>
                                </label>
                                <select id="role" name="role" required x-model="role"
                                        class="form-select {{ $errors->has('role') ? 'is-invalid' : '' }}">
                                    <option value="client" @selected($role === 'client')>{{ __('Client') }}</option>
                                    <option value="collaborateur" @selected($role === 'collaborateur')>{{ __('Collaborateur') }}</option>
                                    <option value="commercial" @selected($role === 'commercial')>{{ __('commercial.role') }}</option>
                                    <option value="prestataire" @selected($role === 'prestataire')>{{ __('Prestataire') }}</option>
                                    <option value="partner" @selected($role === 'partner')>{{ __('Partenaire') }}</option>
                                    <option value="admin" @selected($role === 'admin')>{{ __('Administrateur') }}</option>
                                </select>
                                @error('role')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            @endif
                        </div>

                        <h5 class="fw-bold mb-3 border-bottom pb-2">{{ __('Mot de passe') }}</h5>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="password" class="form-label fw-bold">
                                    {{ __('Mot de passe') }} <span class="text-danger">*</span>
                                </label>
                                <input type="password" id="password" name="password"
                                       required autocomplete="new-password"
                                       class="form-control {{ $errors->has('password') ? 'is-invalid' : '' }}">
                                @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label for="password_confirmation" class="form-label fw-bold">
                                    {{ __('Confirmation') }} <span class="text-danger">*</span>
                                </label>
                                <input type="password" id="password_confirmation" name="password_confirmation"
                                       required autocomplete="new-password"
                                       class="form-control">
                            </div>
                        </div>
                    </div>

                    <div class="card-footer d-flex justify-content-end gap-2 bg-white">
                        <a href="{{ $backUrl }}" class="btn btn-secondary">{{ __('Annuler') }}</a>
                        <button type="submit" class="btn btn-primary fw-bold">
                            {{ $commercialCreation ? __('commercial.create') : __('Créer l\'utilisateur') }}
                        </button>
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
                            <i class="bi bi-person-badge-fill"></i>
                        </div>
                        
                        <div class="mt-2">
                            <span class="badge bg-secondary text-uppercase" x-text="role"></span>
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
