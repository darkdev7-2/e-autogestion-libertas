@extends('layouts.admin')

@section('title', __('Prestation') . ' ' . $serviceRequest->referenceNumber())
@section('header', 'Détails de la Prestation')

@section('content')
@php
    $publicSource = $serviceRequest->publicServiceRequest;
    $nextStep = match ($serviceRequest->status) {
        \App\Models\ServiceRequest::STATUS_PENDING => __('Le dossier attend encore un devis clair et, si besoin, une affectation partenaire explicite.'),
        \App\Models\ServiceRequest::STATUS_QUOTED => __('Le devis est parti, le blocage actuel se situe côté paiement client.'),
        \App\Models\ServiceRequest::STATUS_IN_PROGRESS => __('Le règlement est confirmé, il reste à piloter l’exécution puis la clôture.'),
        \App\Models\ServiceRequest::STATUS_COMPLETED => __('Le dossier est terminé et n’appelle plus d’action opérationnelle.'),
        default => __('Le dossier reste hors circuit tant qu’aucune réouverture n’est décidée.'),
    };

    $contactName = $serviceRequest->publicContactName() ?? __('Visiteur public');
    $contactDetails = trim(collect([
        $serviceRequest->publicContactEmail(),
        $serviceRequest->publicContactPhone(),
    ])->filter()->implode(' · '));

    $vehicleSummary = $serviceRequest->vehicle
        ? trim($serviceRequest->vehicle->make . ' ' . $serviceRequest->vehicle->model)
        : '';

    $createdLabel = $serviceRequest->created_at?->format('d/m/Y à H:i') ?? __('Date indisponible');
    $amountLabel = $serviceRequest->amount
        ? number_format($serviceRequest->amount, 0, ',', ' ') . ' FCFA'
        : __('Montant à définir');
    $partnerLabel = $serviceRequest->partner?->name ?? __('Aucun partenaire assigné');
    $publicDossierUrl = $serviceRequest->hasPublicAccess()
        ? route('public.technical-visit.dossier.show', $serviceRequest->public_access_token)
        : null;
    $publicPaymentUrl = $serviceRequest->hasPublicAccess()
        ? route('public.technical-visit.dossier.payment', $serviceRequest->public_access_token)
        : null;
    $serviceRequestRouteKey = request()->route('serviceRequest') ?? request()->route('request') ?? $serviceRequest->getRouteKey();
    $serviceRequestRouteKey = $serviceRequestRouteKey instanceof \App\Models\ServiceRequest
        ? $serviceRequestRouteKey->getRouteKey()
        : $serviceRequestRouteKey;
    $assignUrl = route('admin.requests.assign', ['serviceRequest' => $serviceRequestRouteKey]);
    $quoteUrl = route('admin.requests.quote', ['serviceRequest' => $serviceRequestRouteKey]);
    $remindPaymentUrl = route('admin.requests.remind-payment', ['serviceRequest' => $serviceRequestRouteKey]);
    $completeUrl = route('admin.requests.complete', ['serviceRequest' => $serviceRequestRouteKey]);
    $destroyUrl = route('admin.requests.destroy', ['serviceRequest' => $serviceRequestRouteKey]);
    $requestedSlot = trim(collect([
        $publicSource?->requested_date?->format('d/m/Y'),
        $publicSource?->requested_time?->format('H:i'),
    ])->filter()->implode(' · '));
    $publicSourceReference = $publicSource?->referenceNumber();
    if ($publicSourceReference === null && $serviceRequest->public_service_request_id !== null) {
        $publicSourceReference = 'PUB-' . str_pad((string) $serviceRequest->public_service_request_id, 6, '0', STR_PAD_LEFT);
    }
    $pickupShortLabels = [
        \App\Models\PublicServiceRequest::PICKUP_DROPOFF => __('Dépôt'),
        \App\Models\PublicServiceRequest::PICKUP_AUTOSUR => __('Récupération AutoSûr'),
        \App\Models\PublicServiceRequest::PICKUP_CALLBACK => __('Rappel d’abord'),
    ];
    $latestPayment = $serviceRequest->payments->first();
    $paymentStatusLabels = [
        'pending' => __('Paiement en attente'),
        'approved' => __('Paiement confirmé'),
        'failed' => __('Paiement en échec'),
        'cancelled' => __('Paiement annulé'),
        'refunded' => __('Paiement remboursé'),
    ];
    $paymentStatusLabel = $latestPayment
        ? ($paymentStatusLabels[$latestPayment->status] ?? $latestPayment->status)
        : __('Aucun paiement initié');
    $paymentContext = $latestPayment?->paid_at?->format('d/m/Y à H:i')
        ?? $latestPayment?->created_at?->format('d/m/Y à H:i')
        ?? __('Aucune activité paiement');
    $assignmentContext = $serviceRequest->partner
        ? __('Le dossier est actuellement transmis à :name.', ['name' => $serviceRequest->partner->name])
        : __('Le dossier reste géré en interne tant qu’aucun partenaire n’est assigné.');
@endphp

@if(session('success'))
    <x-ui.flash class="mb-4" type="success" :message="session('success')" />
@endif

@if(session('error'))
    <x-ui.flash class="mb-4" type="error" :message="session('error')" />
@endif

<div class="card content-card autosur-public-request-workbench border-0 shadow-sm">
    <div class="card-body p-0">
        <div class="autosur-public-request-head">
            <div class="autosur-public-request-summary">
                <p class="autosur-request-kicker mb-2">{{ __('Prestations') }}</p>
                <h2 class="autosur-public-request-title">{{ __('Demande') . ' ' . $serviceRequest->referenceNumber() }}</h2>
                <p class="autosur-public-request-copy">
                    {{ __('Le dossier est porté par :name.', ['name' => $contactName]) }}
                    {{ $nextStep }}
                </p>
            </div>

            <div class="autosur-public-request-pills">
                <x-request.status-badge :status="$serviceRequest->status" />
                <span class="autosur-public-request-pill">
                    <x-request.type-label :type="$serviceRequest->type_prestation" />
                </span>
                <span class="autosur-public-request-pill autosur-public-request-pill--strong">{{ $amountLabel }}</span>
                <span class="autosur-public-request-pill">{{ $createdLabel }}</span>
                <span class="autosur-public-request-pill">{{ $partnerLabel }}</span>
                @if($publicSourceReference)
                    <span class="autosur-public-request-pill">{{ $publicSourceReference }}</span>
                @endif
            </div>
        </div>

        <div class="autosur-public-request-grid">
            <div class="autosur-public-request-main">
                <section class="autosur-public-request-section">
                    <div class="autosur-public-request-section__head">
                        <h3 class="autosur-public-request-section__title">{{ __('Contact et rattachement') }}</h3>
                        <p class="autosur-public-request-section__copy">{{ __('Les informations utiles pour savoir qui est concerné, sur quel véhicule et par quel partenaire le dossier doit avancer.') }}</p>
                    </div>

                    <dl class="autosur-public-request-facts">
                        <div class="autosur-public-request-fact">
                            <dt>{{ __('Demandeur') }}</dt>
                            <dd>{{ $contactName }}</dd>
                        </div>

                        <div class="autosur-public-request-fact">
                            <dt>{{ __('Coordonnées') }}</dt>
                            <dd>{{ $contactDetails !== '' ? $contactDetails : __('Sans contact numérique') }}</dd>
                        </div>

                        <div class="autosur-public-request-fact">
                            <dt>{{ __('Partenaire en charge') }}</dt>
                            <dd>{{ $partnerLabel }}</dd>
                        </div>

                        <div class="autosur-public-request-fact">
                            <dt>{{ __('Créée le') }}</dt>
                            <dd>{{ $createdLabel }}</dd>
                        </div>

                        <div class="autosur-public-request-fact">
                            <dt>{{ __('Immatriculation') }}</dt>
                            <dd>{{ $serviceRequest->vehicle?->immatriculation ?? __('Non rattachée') }}</dd>
                        </div>

                        <div class="autosur-public-request-fact autosur-public-request-fact--full">
                            <dt>{{ __('Véhicule concerné') }}</dt>
                            <dd>{{ $vehicleSummary !== '' ? $vehicleSummary : __('Le dossier n’est pas encore relié à un véhicule AutoSûr.') }}</dd>
                        </div>
                    </dl>
                </section>

                @if($publicSource)
                    <section class="autosur-public-request-section">
                        <div class="autosur-public-request-section__head">
                            <h3 class="autosur-public-request-section__title">{{ __('Origine publique du besoin') }}</h3>
                            <p class="autosur-public-request-section__copy">{{ __('Les données initiales restent visibles ici pour éviter de perdre le créneau souhaité, la logistique et les clarifications prises pendant la qualification.') }}</p>
                        </div>

                        <dl class="autosur-public-request-facts">
                            <div class="autosur-public-request-fact">
                                <dt>{{ __('Référence publique') }}</dt>
                                <dd>{{ $publicSourceReference }}</dd>
                            </div>

                            <div class="autosur-public-request-fact">
                                <dt>{{ __('Créneau demandé') }}</dt>
                                <dd>{{ $requestedSlot !== '' ? $requestedSlot : __('À confirmer') }}</dd>
                            </div>

                            <div class="autosur-public-request-fact">
                                <dt>{{ __('Prise en charge') }}</dt>
                                <dd>{{ $pickupShortLabels[$publicSource->pickup_mode] ?? __('À confirmer') }}</dd>
                            </div>

                            <div class="autosur-public-request-fact">
                                <dt>{{ __('Statut côté qualification') }}</dt>
                                <dd>{{ __('Dossier converti depuis la file publique') }}</dd>
                            </div>

                            @if($publicSource->pickup_address)
                                <div class="autosur-public-request-fact autosur-public-request-fact--full">
                                    <dt>{{ __('Adresse de récupération') }}</dt>
                                    <dd>{{ $publicSource->pickup_address }}</dd>
                                </div>
                            @endif

                            @if($publicSource->admin_notes)
                                <div class="autosur-public-request-fact autosur-public-request-fact--full">
                                    <dt>{{ __('Note de qualification') }}</dt>
                                    <dd>{{ $publicSource->admin_notes }}</dd>
                                </div>
                            @endif
                        </dl>
                    </section>
                @endif

                <section class="autosur-public-request-section">
                    <div class="autosur-public-request-section__head">
                        <h3 class="autosur-public-request-section__title">{{ __('Demande formulée') }}</h3>
                        <p class="autosur-public-request-section__copy">{{ __('Le besoin exprimé par le client ou le visiteur, sans dilution dans des sous-blocs secondaires.') }}</p>
                    </div>

                    <div class="autosur-public-request-message">
                        {{ $serviceRequest->description }}
                    </div>
                </section>
            </div>

            <aside class="autosur-public-request-rail">
                <section class="autosur-public-request-rail-section">
                    <div class="autosur-public-request-section__head">
                        <p class="autosur-request-kicker mb-2">{{ __('Décision opérationnelle') }}</p>
                        <h3 class="autosur-public-request-section__title">{{ __('Pilotage actuel') }}</h3>
                        <p class="autosur-public-request-section__copy">{{ __('Posez ici le prochain mouvement utile : chiffrer, attendre le règlement, exécuter ou clôturer.') }}</p>
                    </div>

                    <div class="autosur-public-request-state">
                        <span class="autosur-public-request-state__label">{{ __('Statut suivi') }}</span>
                        <strong class="autosur-public-request-state__value">{{ $amountLabel }}</strong>
                        <p class="mb-0">{{ $nextStep }}</p>
                    </div>

                    @can('assign', $serviceRequest)
                        <form action="{{ $assignUrl }}" method="POST" class="autosur-public-request-form">
                            @csrf
                            @method('PATCH')

                            <div class="autosur-public-request-field">
                                <label for="partner_id" class="form-label fw-semibold">{{ __('Partenaire en charge') }}</label>
                                <select id="partner_id" name="partner_id" class="form-select @error('partner_id') is-invalid @enderror">
                                    <option value="">{{ __('Gestion interne AutoSûr') }}</option>
                                    @foreach($availablePartners as $partner)
                                        <option value="{{ $partner->id }}" @selected(old('partner_id', $serviceRequest->partner_id) == $partner->id)>
                                            {{ $partner->name }}{{ $partner->email ? ' · ' . $partner->email : '' }}
                                        </option>
                                    @endforeach
                                </select>
                                <x-input-error :messages="$errors->get('partner_id')" />
                            </div>

                            <div class="autosur-request-note">
                                {{ $assignmentContext }}
                            </div>

                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-outline-primary fw-semibold">
                                    {{ __('Enregistrer l’affectation') }}
                                </button>

                                @if($serviceRequest->partner_id !== null)
                                    <button type="submit" name="partner_id" value="" class="btn btn-light border fw-semibold">
                                        {{ __('Reprendre ce dossier en interne') }}
                                    </button>
                                @endif
                            </div>
                        </form>
                    @endcan

                    @can('quote', $serviceRequest)
                        @if($serviceRequest->status === \App\Models\ServiceRequest::STATUS_PENDING)
                            <form action="{{ $quoteUrl }}" method="POST" class="autosur-public-request-form">
                                @csrf

                                <div class="autosur-public-request-field">
                                    <label for="amount" class="form-label fw-semibold">{{ __('Montant du devis (FCFA)') }}</label>
                                    <input
                                        id="amount"
                                        type="number"
                                        name="amount"
                                        class="form-control @error('amount') is-invalid @enderror"
                                        required
                                        min="100"
                                        step="1"
                                        value="{{ old('amount') }}"
                                        placeholder="{{ __('Ex : 15 000') }}"
                                    >
                                    <x-input-error :messages="$errors->get('amount')" />
                                </div>

                                <button type="submit" class="btn btn-warning fw-bold shadow-sm">
                                    {{ __('Émettre le devis') }}
                                </button>
                            </form>
                        @endif
                    @endcan

                    @can('remindPayment', $serviceRequest)
                        @if($serviceRequest->status === \App\Models\ServiceRequest::STATUS_QUOTED)
                            <form action="{{ $remindPaymentUrl }}" method="POST" class="d-grid gap-2">
                                @csrf

                                <button type="submit" class="btn btn-outline-warning fw-semibold">
                                    {{ __('Relancer le paiement') }}
                                </button>

                                @if($publicPaymentUrl)
                                    <a href="{{ $publicPaymentUrl }}" target="_blank" rel="noopener" class="btn btn-light border fw-semibold">
                                        {{ __('Ouvrir la page de paiement publique') }}
                                    </a>
                                @endif
                            </form>
                        @endif
                    @endcan

                    @can('complete', $serviceRequest)
                        @if($serviceRequest->status === \App\Models\ServiceRequest::STATUS_IN_PROGRESS)
                            <form action="{{ $completeUrl }}" method="POST" class="d-grid">
                                @csrf

                                <button class="btn btn-success fw-bold shadow-sm">
                                    {{ __('Clôturer la prestation') }}
                                </button>
                            </form>
                        @endif
                    @endcan
                </section>

                @if($publicDossierUrl)
                    <section class="autosur-public-request-rail-section autosur-public-request-rail-section--divided">
                        <div class="autosur-public-request-section__head">
                            <p class="autosur-request-kicker mb-2">{{ __('Accès invité') }}</p>
                            <h3 class="autosur-public-request-section__title">{{ __('Lien public du dossier') }}</h3>
                            <p class="autosur-public-request-section__copy">{{ __('Utilisez ces accès quand le suivi doit continuer sans portail client complet, notamment pour le devis et le paiement.') }}</p>
                        </div>

                        <div class="autosur-request-note">
                            <div class="mb-2 fw-semibold text-dark">{{ __('Dossier invité actif') }}</div>
                            <a href="{{ $publicDossierUrl }}" target="_blank" rel="noopener">{{ __('Ouvrir le dossier public') }}</a>
                            @if($publicPaymentUrl)
                                <div class="mt-2">
                                    <a href="{{ $publicPaymentUrl }}" target="_blank" rel="noopener">{{ __('Ouvrir la page de paiement') }}</a>
                                </div>
                            @endif
                        </div>
                    </section>
                @endif

                <section class="autosur-public-request-rail-section autosur-public-request-rail-section--divided">
                    <div class="autosur-public-request-section__head">
                        <p class="autosur-request-kicker mb-2">{{ __('Paiement') }}</p>
                        <h3 class="autosur-public-request-section__title">{{ __('Situation de règlement') }}</h3>
                        <p class="autosur-public-request-section__copy">{{ __('Visualisez ici si un lien a déjà été ouvert, si un règlement est en cours, ou si tout reste encore à lancer.') }}</p>
                    </div>

                    <div class="autosur-public-request-state">
                        <span class="autosur-public-request-state__label">{{ __('Dernier état') }}</span>
                        <strong class="autosur-public-request-state__value">{{ $paymentStatusLabel }}</strong>
                        <p class="mb-0">{{ $paymentContext }}</p>
                    </div>

                    @if($latestPayment)
                        <dl class="autosur-public-request-facts">
                            <div class="autosur-public-request-fact">
                                <dt>{{ __('Référence paiement') }}</dt>
                                <dd>{{ $latestPayment->reference }}</dd>
                            </div>

                            <div class="autosur-public-request-fact">
                                <dt>{{ __('Canal choisi') }}</dt>
                                <dd>{{ $latestPayment->payment_method ?: __('Non précisé') }}</dd>
                            </div>
                        </dl>
                    @endif
                </section>

                <section class="autosur-public-request-rail-section autosur-public-request-rail-section--divided">
                    <div class="autosur-public-request-section__head">
                        <p class="autosur-request-kicker mb-2">{{ __('Suivi du parcours') }}</p>
                        <h3 class="autosur-public-request-section__title">{{ __('Lecture rapide de l’avancement') }}</h3>
                        <p class="autosur-public-request-section__copy">{{ __('Le chemin reste visible sans multiplier les surfaces. Une lecture suffit pour savoir où le dossier se trouve.') }}</p>
                    </div>

                    <x-request.progress :status="$serviceRequest->status" />
                </section>

                @can('delete', $serviceRequest)
                    <section class="autosur-public-request-rail-section autosur-public-request-rail-section--divided">
                        <div class="autosur-public-request-section__head">
                            <p class="autosur-request-kicker text-danger mb-2">{{ __('Correction') }}</p>
                            <h3 class="autosur-public-request-section__title">{{ __('Supprimer cette prestation') }}</h3>
                            <p class="autosur-public-request-section__copy">{{ __('Réservez cette action aux créations erronées. Les dossiers avec paiement ou déjà en exécution restent volontairement protégés.') }}</p>
                        </div>

                        <form action="{{ $destroyUrl }}" method="POST" class="d-grid" onsubmit="return confirm('{{ __('Supprimer cette prestation de la file de pilotage ?') }}');">
                            @csrf
                            @method('DELETE')

                            <button type="submit" class="btn btn-outline-danger fw-semibold">
                                {{ __('Supprimer la prestation') }}
                            </button>
                        </form>
                    </section>
                @endcan
            </aside>
        </div>
    </div>
</div>
@endsection
