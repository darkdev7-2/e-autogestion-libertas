@extends('layouts.admin')

@section('header', __('Modifier :name', ['name' => $user->name]))

@section('breadcrumb')
    <x-breadcrumb :items="[
        ['label' => __('Utilisateurs & rôles'), 'url' => route('admin.users.index')],
        ['label' => __('Modifier')],
    ]" />
@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/admin-user-access.css') }}?v={{ filemtime(public_path('assets/css/admin-user-access.css')) }}">
@endpush

@section('content')
    @php
        $formValue = static function (string $field, ?string $default): string {
            $value = old($field, $default);

            return is_scalar($value) ? (string) $value : '';
        };
        $roles = [
            'admin' => __('Administrateur'),
            'prestataire' => __('Prestataire'),
            'collaborateur' => __('Collaborateur'),
            'commercial' => __('commercial.role'),
            'partner' => __('Partenaire'),
            'client' => __('Client'),
        ];
        $selectedRole = $formValue('role', $user->primaryRole());
    @endphp

    <div class="admin-card user-access-editor">
        <form action="{{ route('admin.users.update', $user) }}" method="POST" data-admin-edit-form class="user-edit-form">
            @csrf
            @method('PUT')

            <div class="card-body">
                <fieldset>
                    <legend>{{ __('Rôle et accès') }}</legend>
                    <label for="role" class="form-label">{{ __('Rôle') }}</label>
                    <select id="role" name="role" required class="form-select @error('role') is-invalid @enderror"
                            aria-describedby="user-role-help{{ $errors->has('role') ? ' user-role-error' : '' }}"
                            @error('role') aria-invalid="true" @enderror>
                        @unless(isset($roles[$selectedRole]))
                            <option value="">{{ __('Sélectionner un rôle') }}</option>
                        @endunless
                        @foreach($roles as $role => $label)
                            <option value="{{ $role }}" @selected($selectedRole === $role)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <p class="form-text mb-0" id="user-role-help">{{ __('Changer le rôle modifie les permissions immédiatement.') }}</p>
                    @error('role')<div class="invalid-feedback" id="user-role-error">{{ $message }}</div>@enderror
                </fieldset>

                <fieldset>
                    <legend>{{ __('Informations personnelles') }}</legend>
                    <div class="user-edit-fields">
                        <div class="user-edit-full">
                            <label for="name" class="form-label">{{ __('Nom complet') }}</label>
                            <input type="text" id="name" name="name" value="{{ $formValue('name', $user->name) }}" required
                                   class="form-control @error('name') is-invalid @enderror"
                                   @error('name') aria-invalid="true" aria-describedby="user-name-error" @enderror>
                            @error('name')<div class="invalid-feedback" id="user-name-error">{{ $message }}</div>@enderror
                        </div>
                        <div>
                            <label for="email" class="form-label">{{ __('Email') }}</label>
                            <input type="email" id="email" name="email" value="{{ $formValue('email', $user->email) }}" @required(! $user->usesPhoneAccess())
                                   class="form-control @error('email') is-invalid @enderror"
                                   @error('email') aria-invalid="true" aria-describedby="user-email-error" @enderror>
                            @error('email')<div class="invalid-feedback" id="user-email-error">{{ $message }}</div>@enderror
                        </div>
                        <div>
                            <label for="phone" class="form-label">{{ __('Téléphone') }}</label>
                            <input type="tel" id="phone" name="phone" value="{{ $formValue('phone', $user->phone) }}"
                                   class="form-control @error('phone') is-invalid @enderror"
                                   @error('phone') aria-invalid="true" aria-describedby="user-phone-error" @enderror>
                            @error('phone')<div class="invalid-feedback" id="user-phone-error">{{ $message }}</div>@enderror
                        </div>
                    </div>
                </fieldset>

                <fieldset>
                    <legend>{{ __('Mot de passe') }}</legend>
                    <p class="form-text mt-0 mb-2" id="user-password-help">{{ __('Renseignez ces champs uniquement pour changer le mot de passe.') }}</p>
                    <div class="user-edit-fields">
                        <div>
                            <label for="password" class="form-label">{{ __('Nouveau mot de passe') }}</label>
                            <input type="password" id="password" name="password" autocomplete="new-password"
                                   class="form-control @error('password') is-invalid @enderror"
                                   aria-describedby="user-password-help{{ $errors->has('password') ? ' user-password-error' : '' }}"
                                   @error('password') aria-invalid="true" @enderror>
                            @error('password')<div class="invalid-feedback" id="user-password-error">{{ $message }}</div>@enderror
                        </div>
                        <div>
                            <label for="password_confirmation" class="form-label">{{ __('Confirmation') }}</label>
                            <input type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password"
                                   class="form-control">
                        </div>
                    </div>
                </fieldset>
            </div>

            <div class="card-footer d-flex flex-wrap justify-content-end gap-2">
                <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary">{{ __('Annuler') }}</a>
                <button type="submit" class="btn btn-primary">{{ __('Mettre à jour') }}</button>
            </div>
        </form>
    </div>
@endsection
