@extends(auth()->user()->panelLayoutView())

@section('header', __('Mon profil'))

@section('breadcrumb')
    <x-breadcrumb :items="[['label' => __('Mon profil')]]" :home-url="$user->isCommercialUser() ? route('commercial.dashboard') : null" />
@endsection

@section('content')
    @php
        $roleColors = [
            'admin'         => 'primary',
            'prestataire'   => 'purple',
            'collaborateur' => 'warning',
            'commercial'   => 'primary',
            'partner'       => 'success',
            'client'        => 'secondary',
        ];
        $userRole = $user->roles->first()?->name ?? 'client';
        $badgeColor = $roleColors[$userRole] ?? 'secondary';
    @endphp

    @include('client.partials.activation-banner', [
        'message' => __('Votre profil reste accessible, mais la confirmation de votre email est encore requise pour réactiver les actions sensibles liées à votre compte.'),
    ])

    <div class="row">
        <!-- COLONNE GAUCHE (Avatar) -->
        <div class="col-md-4 col-lg-3">
            <div class="card card-primary card-outline mb-4">
                <div class="card-body box-profile">
                    <div class="text-center mb-3">
                        <div class="d-inline-flex align-items-center justify-content-center rounded-circle bg-{{ $badgeColor }} text-white fw-bold shadow-sm" style="width: 100px; height: 100px; font-size: 2.5rem;">
                            {{ strtoupper(substr($user->name, 0, 2)) }}
                        </div>
                    </div>
                    <h3 class="profile-username text-center mb-1">{{ $user->name }}</h3>
                    <p class="text-muted text-center mb-4">{{ $user->isCommercialUser() ? __('commercial.role') : ucfirst($userRole) }}</p>
                    
                    <ul class="list-group list-group-unbordered mb-3">
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <b>{{ __('E-mail') }}</b> <span class="text-muted small">{{ $user->email }}</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <b>{{ __('Téléphone') }}</b> <span class="text-muted small">{{ $user->phone ?? __('Non renseigné') }}</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <b>{{ __('Statut') }}</b> <span class="badge text-bg-{{ $user->isActive() ? 'success' : 'danger' }}">{{ $user->isActive() ? __('Actif') : __('Inactif') }}</span>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
        
        <!-- COLONNE DROITE (Contenu avec Tabs) -->
        <div class="col-md-8 col-lg-9">
            <div class="card">
                <div class="card-header p-2">
                    <ul class="nav nav-pills" id="profile-tabs">
                        <li class="nav-item"><a class="nav-link active" href="#settings" data-bs-toggle="tab">{{ __('Informations') }}</a></li>
                        <li class="nav-item"><a class="nav-link" href="#password" data-bs-toggle="tab">{{ __('Mot de passe') }}</a></li>
                        @unless ($user->isCommercialUser())
                            <li class="nav-item"><a class="nav-link text-danger" href="#danger" data-bs-toggle="tab">{{ __('Zone dangereuse') }}</a></li>
                        @endunless
                    </ul>
                </div>
                <div class="card-body">
                    <div class="tab-content">
                        <!-- Tab Informations -->
                        <div class="active tab-pane" id="settings">
                            @include('profile.partials.update-profile-information-form')
                        </div>
                        
                        <!-- Tab Mot de passe -->
                        <div class="tab-pane" id="password">
                            @include('profile.partials.update-password-form')
                        </div>
                        
                        @unless ($user->isCommercialUser())
                            <div class="tab-pane" id="danger">
                                @include('profile.partials.delete-user-form')

                                @if (\Illuminate\Support\Facades\Route::has('profile.download'))
                                    <hr class="my-4">
                                    <h5 class="text-danger fw-bold"><i class="bi bi-download me-2"></i> {{ __('Exporter mes données') }}</h5>
                                    <p class="text-muted small mb-3">{{ __('Téléchargez une copie de vos données personnelles (RGPD).') }}</p>
                                    <form method="POST" action="{{ route('profile.download') }}">
                                        @csrf
                                        <button type="submit" class="btn btn-secondary">{{ __('Télécharger (JSON)') }}</button>
                                    </form>
                                @endif
                            </div>
                        @endunless
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
