@extends('layouts.admin')

@section('title', __('Demande publique') . ' ' . $publicServiceRequest->referenceNumber())
@section('header', __('Demande publique'))

@section('content')
@php
    $statusLabels = [
        \App\Models\PublicServiceRequest::STATUS_NEW => __('Nouveau'),
        \App\Models\PublicServiceRequest::STATUS_CONTACTED => __('Contacté'),
        \App\Models\PublicServiceRequest::STATUS_QUALIFIED => __('Qualifié'),
        \App\Models\PublicServiceRequest::STATUS_CONVERTED => __('Converti'),
        \App\Models\PublicServiceRequest::STATUS_CANCELLED => __('Annulé'),
    ];

    $pickupLabels = [
        \App\Models\PublicServiceRequest::PICKUP_DROPOFF => __('Le demandeur veut déposer le véhicule.'),
        \App\Models\PublicServiceRequest::PICKUP_AUTOSUR => __('Le demandeur souhaite une récupération du véhicule par AutoSûr.'),
        \App\Models\PublicServiceRequest::PICKUP_CALLBACK => __('Le demandeur veut d’abord être rappelé.'),
    ];

    $statusBadgeClasses = [
        \App\Models\PublicServiceRequest::STATUS_NEW => 'autosur-status-badge autosur-status-badge--primary',
        \App\Models\PublicServiceRequest::STATUS_CONTACTED => 'autosur-status-badge autosur-status-badge--info',
        \App\Models\PublicServiceRequest::STATUS_QUALIFIED => 'autosur-status-badge autosur-status-badge--success',
        \App\Models\PublicServiceRequest::STATUS_CONVERTED => 'autosur-status-badge autosur-status-badge--secondary',
        \App\Models\PublicServiceRequest::STATUS_CANCELLED => 'autosur-status-badge autosur-status-badge--warning',
    ];

    $pickupShortLabels = [
        \App\Models\PublicServiceRequest::PICKUP_DROPOFF => __('Dépôt'),
        \App\Models\PublicServiceRequest::PICKUP_AUTOSUR => __('Récupération AutoSûr'),
        \App\Models\PublicServiceRequest::PICKUP_CALLBACK => __('Rappel d’abord'),
    ];

    $requestedSlot = trim(collect([
        optional($publicServiceRequest->requested_date)->format('d/m/Y'),
        optional($publicServiceRequest->requested_time)->format('H:i'),
    ])->filter()->implode(' · '));

    $vehicleSummary = trim(($publicServiceRequest->vehicle_make ?? '') . ' ' . ($publicServiceRequest->vehicle_model ?? ''));
    $convertedRequest = $publicServiceRequest->convertedServiceRequest;
@endphp

@if(session('success'))
    <x-ui.flash class="mb-4" type="success" :message="session('success')" />
@endif

@if(session('error'))
    <x-ui.flash class="mb-4" type="error" :message="session('error')" />
@endif

<div class="autosur-public-request-page">
    <div class="autosur-public-request-page__lead">
        <p class="autosur-request-kicker mb-2">{{ __('Demandes publiques') }}</p>
        <div class="autosur-public-request-page__head">
            <div class="autosur-public-request-page__intro">
                <h2 class="autosur-public-request-page__title">{{ __('Demande publique') . ' ' . $publicServiceRequest->referenceNumber() }}</h2>
                <p class="autosur-public-request-page__copy">{{ __('Clarifiez ici le besoin, posez l’état juste, puis décidez à quel moment le dossier doit entrer dans le circuit opérationnel AutoSûr.') }}</p>
            </div>

            @if($convertedRequest)
                <div class="autosur-public-request-page__actions">
                    <a href="{{ route('admin.requests.show', $convertedRequest) }}" class="btn btn-light border fw-semibold rounded-pill px-3">
                        {{ __('Ouvrir la prestation') }}
                    </a>
                    @if($convertedRequest->hasPublicAccess())
                        <a href="{{ route('public.technical-visit.dossier.show', $convertedRequest->public_access_token) }}" class="btn btn-outline-primary fw-semibold rounded-pill px-3" target="_blank" rel="noopener">
                            {{ __('Ouvrir le lien public') }}
                        </a>
                    @endif
                </div>
            @endif
        </div>
    </div>

<div class="card content-card autosur-public-request-workbench autosur-public-request-workbench--intake border-0 shadow-sm">
    <div class="card-body p-0">
        <div class="autosur-public-request-head">
            <div class="autosur-public-request-summary">
                <p class="autosur-request-kicker mb-2">{{ __('Lecture rapide') }}</p>
                <h3 class="autosur-public-request-title">{{ $publicServiceRequest->full_name }}</h3>
                <p class="autosur-public-request-copy">
                    {{ __('Besoin envoyé pour :vehicle.', ['vehicle' => $vehicleSummary !== '' ? $vehicleSummary : __('un véhicule à préciser')]) }}
                    {{ $pickupLabels[$publicServiceRequest->pickup_mode] ?? __('Le mode de prise en charge reste à confirmer.') }}
                </p>
            </div>

            <div class="autosur-public-request-pills">
                <span class="autosur-public-request-pill autosur-public-request-pill--strong">{{ $publicServiceRequest->referenceNumber() }}</span>
                <span class="autosur-public-request-pill">{{ $publicServiceRequest->immatriculation }}</span>
                @if($requestedSlot !== '')
                    <span class="autosur-public-request-pill">{{ $requestedSlot }}</span>
                @endif
                <span class="autosur-public-request-pill">{{ $pickupShortLabels[$publicServiceRequest->pickup_mode] ?? __('À confirmer') }}</span>
            </div>
        </div>

        <div class="autosur-public-request-grid">
            <div class="autosur-public-request-main">
                <section class="autosur-public-request-section">
                    <div class="autosur-public-request-section__head">
                        <h3 class="autosur-public-request-section__title">{{ __('Contact et véhicule') }}</h3>
                        <p class="autosur-public-request-section__copy">{{ __('Les informations réellement reçues depuis le site public, sans bruit supplémentaire.') }}</p>
                    </div>

                    <dl class="autosur-public-request-facts">
                        <div class="autosur-public-request-fact">
                            <dt>{{ __('Nom') }}</dt>
                            <dd>{{ $publicServiceRequest->full_name }}</dd>
                        </div>

                        <div class="autosur-public-request-fact">
                            <dt>{{ __('Téléphone') }}</dt>
                            <dd>{{ $publicServiceRequest->phone }}</dd>
                        </div>

                        <div class="autosur-public-request-fact">
                            <dt>{{ __('Email') }}</dt>
                            <dd>{{ $publicServiceRequest->email ?: __('Non renseigné') }}</dd>
                        </div>

                        <div class="autosur-public-request-fact">
                            <dt>{{ __('Immatriculation') }}</dt>
                            <dd>{{ $publicServiceRequest->immatriculation }}</dd>
                        </div>

                        <div class="autosur-public-request-fact autosur-public-request-fact--full">
                            <dt>{{ __('Véhicule') }}</dt>
                            <dd>{{ $vehicleSummary !== '' ? $vehicleSummary : __('À préciser') }}</dd>
                        </div>
                    </dl>
                </section>

                <section class="autosur-public-request-section">
                    <div class="autosur-public-request-section__head">
                        <h3 class="autosur-public-request-section__title">{{ __('Ce qui est demandé') }}</h3>
                        <p class="autosur-public-request-section__copy">{{ __('Le créneau espéré, la logistique attendue et le contexte libre à garder en tête avant de rappeler ou convertir.') }}</p>
                    </div>

                    <dl class="autosur-public-request-facts">
                        <div class="autosur-public-request-fact">
                            <dt>{{ __('Créneau souhaité') }}</dt>
                            <dd>{{ $requestedSlot !== '' ? $requestedSlot : __('À confirmer') }}</dd>
                        </div>

                        <div class="autosur-public-request-fact">
                            <dt>{{ __('Mode de prise en charge') }}</dt>
                            <dd>{{ $pickupShortLabels[$publicServiceRequest->pickup_mode] ?? __('À confirmer') }}</dd>
                        </div>

                        @if($publicServiceRequest->pickup_address)
                            <div class="autosur-public-request-fact autosur-public-request-fact--full">
                                <dt>{{ __('Adresse de récupération') }}</dt>
                                <dd>{{ $publicServiceRequest->pickup_address }}</dd>
                            </div>
                        @endif
                    </dl>

                    @if($publicServiceRequest->notes)
                        <div class="autosur-public-request-inline-note">
                            <span class="autosur-public-request-inline-note__label">{{ __('Note du demandeur') }}</span>
                            <p class="mb-0">{{ $publicServiceRequest->notes }}</p>
                        </div>
                    @endif
                </section>
            </div>

            <aside class="autosur-public-request-rail">
                <section class="autosur-public-request-rail-section">
                    <div class="autosur-public-request-section__head">
                        <p class="autosur-request-kicker mb-2">{{ __('Qualification') }}</p>
                        <h3 class="autosur-public-request-section__title">{{ __('Suivi interne') }}</h3>
                        <p class="autosur-public-request-section__copy">{{ __('Posez ici ce qui est confirmé, ce qui reste flou et le bon état du dossier.') }}</p>
                    </div>

                    <form method="POST" action="{{ route('admin.public-service-requests.update', $publicServiceRequest) }}" class="autosur-public-request-form">
                        @csrf
                        @method('PATCH')

                        <div class="autosur-public-request-field">
                            <label for="status" class="form-label fw-semibold">{{ __('Statut') }}</label>
                            <select id="status" name="status" class="form-select @error('status') is-invalid @enderror">
                                @foreach($statusLabels as $statusValue => $statusLabel)
                                    <option value="{{ $statusValue }}" @selected(old('status', $publicServiceRequest->status) === $statusValue)>{{ $statusLabel }}</option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('status')" />
                        </div>

                        <div class="autosur-public-request-field">
                            <label for="admin_notes" class="form-label fw-semibold">{{ __('Note interne') }}</label>
                            <textarea
                                id="admin_notes"
                                name="admin_notes"
                                rows="5"
                                class="form-control @error('admin_notes') is-invalid @enderror"
                                placeholder="{{ __('Ce que l’équipe a clarifié au téléphone, ce qui reste à confirmer, le contexte utile avant conversion, etc.') }}"
                            >{{ old('admin_notes', $publicServiceRequest->admin_notes) }}</textarea>
                            <x-input-error :messages="$errors->get('admin_notes')" />
                        </div>

                        <button type="submit" class="btn btn-primary fw-bold shadow-sm">
                            {{ __('Enregistrer le suivi') }}
                        </button>
                    </form>

                    <div class="autosur-public-request-divider" aria-hidden="true"></div>

                    <div class="autosur-public-request-section__head">
                        <p class="autosur-request-kicker mb-2">{{ __('Conversion') }}</p>
                        <h3 class="autosur-public-request-section__title">{{ __('Faire entrer ce dossier dans AutoSûr') }}</h3>
                        <p class="autosur-public-request-section__copy">{{ __('Décidez ici si ce besoin reste invité, ou s’il doit être rattaché à un dossier client existant.') }}</p>
                    </div>

                    @if($convertedRequest)
                        <div class="autosur-public-request-state">
                            <span class="autosur-public-request-state__label">{{ __('Prestation liée') }}</span>
                            <strong class="autosur-public-request-state__value">{{ $convertedRequest->referenceNumber() }}</strong>
                            <p class="mb-0">{{ __('Cette demande est déjà convertie. Le pilotage principal continue maintenant dans la file prestations.') }}</p>
                        </div>

                        @if($convertedRequest->hasPublicAccess())
                            <div class="autosur-request-note">
                                {{ __('Le dossier invité reste accessible publiquement pour le devis et le paiement.') }}
                                <div class="mt-2">
                                    <a href="{{ route('public.technical-visit.dossier.show', $convertedRequest->public_access_token) }}" target="_blank" rel="noopener">
                                        {{ route('public.technical-visit.dossier.show', $convertedRequest->public_access_token) }}
                                    </a>
                                </div>
                            </div>
                        @endif

                        <div class="d-grid gap-2">
                            <a href="{{ route('admin.requests.show', $convertedRequest) }}" class="btn btn-light border fw-semibold">
                                {{ __('Ouvrir la prestation') }}
                            </a>
                        </div>
                    @else
                        <p class="autosur-public-request-section__copy mb-0">{{ __('Vous pouvez rattacher ce besoin à un client existant, ou le convertir en dossier invité pour poursuivre devis et paiement sans ouvrir de compte complet.') }}</p>

                        <form method="POST" action="{{ route('admin.public-service-requests.convert', $publicServiceRequest) }}" class="autosur-public-request-form">
                            @csrf

                            <div class="autosur-public-request-field">
                                <label for="client_id" class="form-label fw-semibold">{{ __('Client à rattacher') }}</label>
                                <select id="client_id" name="client_id" class="form-select @error('client_id') is-invalid @enderror">
                                    <option value="">{{ __('Laisser en dossier invité') }}</option>
                                    @foreach($clients as $client)
                                        <option value="{{ $client->id }}" @selected((int) old('client_id') === $client->id)>
                                            {{ $client->name }}{{ $client->phone ? ' · ' . $client->phone : '' }}{{ $client->email ? ' · ' . $client->email : '' }}
                                        </option>
                                    @endforeach
                                </select>
                                <x-input-error :messages="$errors->get('client_id')" />
                            </div>

                            <div class="autosur-public-request-field">
                                <label for="vehicle_id" class="form-label fw-semibold">{{ __('Véhicule existant à rattacher') }}</label>
                                <select id="vehicle_id" name="vehicle_id" class="form-select @error('vehicle_id') is-invalid @enderror">
                                    <option value="">{{ __('Aucun véhicule AutoSûr choisi pour le moment') }}</option>
                                    @foreach($vehicles as $vehicle)
                                        <option value="{{ $vehicle->id }}" @selected((int) old('vehicle_id') === $vehicle->id)>
                                            {{ $vehicle->immatriculation }} · {{ trim($vehicle->make . ' ' . $vehicle->model) }} · {{ $vehicle->user?->name ?? __('Client inconnu') }}
                                        </option>
                                    @endforeach
                                </select>
                                <x-input-error :messages="$errors->get('vehicle_id')" />
                            </div>

                            <div class="autosur-request-note">
                                {{ __('Laissez le client vide pour garder ce besoin hors portail client. AutoSûr partagera alors le lien public du dossier pour le devis et le paiement.') }}
                            </div>

                            <div class="d-grid gap-2">
                                <a href="{{ route('admin.clients.create') }}" class="btn btn-light border fw-semibold">
                                    {{ __('Créer plutôt un dossier client') }}
                                </a>

                                <button type="submit" class="btn btn-success fw-bold shadow-sm">
                                    {{ __('Convertir en prestation') }}
                                </button>
                            </div>
                        </form>
                    @endif
                    @can('delete', $publicServiceRequest)
                        <div class="autosur-public-request-divider" aria-hidden="true"></div>

                        <div class="autosur-public-request-section__head">
                            <p class="autosur-request-kicker mb-2 text-danger">{{ __('Correction') }}</p>
                            <h3 class="autosur-public-request-section__title">{{ __('Supprimer cette demande') }}</h3>
                            <p class="autosur-public-request-section__copy">{{ __('Utilisez cette action seulement si la demande a ete envoyee par erreur. La suppression reste impossible apres conversion en prestation.') }}</p>
                        </div>

                        <form method="POST" action="{{ route('admin.public-service-requests.destroy', $publicServiceRequest) }}" class="d-grid" onsubmit="return confirm('{{ __('Supprimer definitivement cette demande publique de la file de qualification ?') }}');">
                            @csrf
                            @method('DELETE')

                            <button type="submit" class="btn btn-outline-danger fw-semibold">
                                {{ __('Supprimer la demande') }}
                            </button>
                        </form>
                    @endcan
                </section>
            </aside>
        </div>
    </div>
</div>
</div>
@endsection
