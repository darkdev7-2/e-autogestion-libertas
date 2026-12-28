@extends('layouts.admin')

@section('header', __('Prestation :reference', ['reference' => $serviceRequest->referenceNumber()]))

@section('breadcrumb')
    <x-breadcrumb :items="[
        ['label' => __('Prestations'), 'url' => route('admin.requests.index')],
        ['label' => $serviceRequest->referenceNumber()],
    ]" />
@endsection

@section('page-actions')
    <x-request.status-badge :status="$serviceRequest->status" :no-charge="$serviceRequest->hasNoChargeQuote()" />
    @if ($serviceRequest->partner_started_at)
        <span class="admin-record-meta">{{ __('partner_requests.started_on', ['date' => $serviceRequest->partner_started_at->timezone(config('libertas.timezone_display'))->format('d/m/Y H:i')]) }}</span>
    @endif
@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/admin-request-record.css') }}?v={{ filemtime(public_path('assets/css/admin-request-record.css')) }}">
@endpush

@section('content')
    @php
        $publicSource = $serviceRequest->publicServiceRequest;
        $client = $serviceRequest->client;
        $vehicle = $serviceRequest->vehicle;
        $status = $serviceRequest->status;
        $awaitingCustomer = $status === \App\Models\ServiceRequest::STATUS_QUOTED;
        $hasQuote = $serviceRequest->amount !== null;
        $noCharge = $serviceRequest->hasNoChargeQuote();
        $payable = $serviceRequest->hasPayableQuote();
        $canQuote = auth()->user()->can('quote', $serviceRequest);
        $canComplete = auth()->user()->can('complete', $serviceRequest);
        $hasPublicAccess = $serviceRequest->hasPublicAccess();
        $actionTitle = match (true) {
            $canQuote => __('Émettre un devis'),
            $awaitingCustomer && !$noCharge => __('Paiement du devis'),
            $canComplete => __('Traitement de la prestation'),
            $hasQuote => __('Devis enregistré'),
            default => null,
        };

        $contactName = $serviceRequest->publicContactName()
            ?? ($serviceRequest->user_id === null ? __('Visiteur public') : __('Demandeur indisponible'));
        $email = $serviceRequest->publicContactEmail();
        $phone = $serviceRequest->publicContactPhone();
        $model = trim(($vehicle?->make ?? $publicSource?->vehicle_make).' '.($vehicle?->model ?? $publicSource?->vehicle_model));
        $registration = $vehicle?->immatriculation ?? $publicSource?->immatriculation;
        $vehicleLabel = collect([$serviceRequest->vehicleTypeLabel(), $registration, $model])->filter()->implode(' · ') ?: __('Non rattaché');
        $partnerLabel = $serviceRequest->partner?->name ?? __('Gestion interne AutoSûr');
        $requestedSlot = collect([
            $publicSource?->requested_date?->format('d/m/Y'),
            $publicSource?->requested_time?->format('H:i'),
        ])->filter()->implode(' · ');
        $pickupLabel = match ($publicSource?->pickup_mode) {
            \App\Models\PublicServiceRequest::PICKUP_DROPOFF => __('Dépôt'),
            \App\Models\PublicServiceRequest::PICKUP_AUTOSUR => __('Récupération AutoSûr'),
            \App\Models\PublicServiceRequest::PICKUP_CALLBACK => __('Rappel d’abord'),
            default => __('À confirmer'),
        };

        $latestPayment = $serviceRequest->payments->first();
        $paymentDate = $latestPayment?->paid_at ?? $latestPayment?->created_at;
        $paymentStatusLabel = match ($latestPayment?->status) {
            'pending' => __('Paiement en attente'),
            'approved' => __('Paiement confirmé'),
            'failed' => __('Paiement en échec'),
            'cancelled' => __('Paiement annulé'),
            'refunded' => __('Paiement remboursé'),
            null => __('Aucun paiement initié'),
            default => __('État du paiement indisponible'),
        };
        $selectedPartner = old('partner_id', $serviceRequest->partner_id);
    @endphp

    <div class="request-record">
        @if(session('success'))
            <x-ui.flash class="mb-3" type="success" :message="session('success')" />
        @endif
        @if(session('error'))
            <x-ui.flash class="mb-3" type="error" :message="session('error')" />
        @endif

        <div class="request-record-grid">
            @if($actionTitle)
                <section class="admin-card request-record-panel request-record-action" aria-labelledby="request-next-title">
                    <h2 id="request-next-title">
                        <span class="admin-record-icon"><i class="bi bi-{{ $canQuote ? 'file-earmark-text' : ($payable ? 'credit-card' : 'check2-square') }}" aria-hidden="true"></i></span>
                        {{ $actionTitle }}
                    </h2>

                    @if($canQuote)
                        <x-input-error :messages="$errors->get('catalog_version')" />
                        @if($quoteOptions === [] && $requiresCatalog)
                            <p class="alert alert-warning mb-0">{{ __('Aucun tarif publié pour cette démarche.') }}</p>
                        @else
                            <form action="{{ route('admin.requests.quote', $serviceRequest) }}" method="POST" class="request-record-form">
                                @csrf
                                <input type="hidden" name="catalog_version" value="{{ $quoteCatalogVersion }}">

                                @if($quoteOptions !== [])
                                    <x-request.quote-fields :options="$quoteOptions" :request-type="$serviceRequest->type_prestation" />
                                @else
                                    <div>
                                        <label for="amount" class="form-label">{{ __('Montant du devis (FCFA)') }}</label>
                                        <input id="amount" type="number" name="amount" required min="1" step="1"
                                               value="{{ is_scalar(old('amount')) ? old('amount') : '' }}"
                                               class="form-control @error('amount') is-invalid @enderror">
                                        <x-input-error :messages="$errors->get('amount')" />
                                    </div>
                                @endif

                                <div class="request-record-buttons">
                                    <button type="submit" class="btn btn-primary">{{ __('Émettre le devis') }}</button>
                                </div>
                            </form>
                        @endif
                    @else
                        @if($hasQuote)
                            <x-request.quote-breakdown :service-request="$serviceRequest" />
                        @endif

                        @if($awaitingCustomer && $noCharge)
                            <p class="request-record-note">{{ __('En attente de confirmation de la prestation par le client.') }}</p>
                        @elseif($awaitingCustomer && !$payable)
                            <p class="alert alert-warning mb-0">{{ __('Le montant du devis est indisponible.') }}</p>
                        @endif

                        @if($payable)
                            <x-input-error :messages="array_merge($errors->get('payment'), $errors->get('status'), $errors->get('amount'))" />
                            <div class="request-record-buttons">
                                @can('remindPayment', $serviceRequest)
                                    <form action="{{ route('admin.requests.remind-payment', $serviceRequest) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="btn btn-primary">{{ __('Relancer le paiement') }}</button>
                                    </form>
                                @endcan

                                @if($hasPublicAccess)
                                    <a href="{{ route('public.technical-visit.dossier.payment', $serviceRequest->public_access_token) }}"
                                       target="_blank" rel="noopener" class="btn btn-outline-secondary">
                                        {{ __('Ouvrir la page de paiement') }}
                                    </a>
                                @endif
                            </div>
                        @endif

                        @if($canComplete)
                            <form action="{{ route('admin.requests.complete', $serviceRequest) }}" method="POST" class="request-record-buttons">
                                @csrf
                                <button type="submit" class="btn btn-primary">{{ __('Clôturer la prestation') }}</button>
                            </form>
                        @endif
                    @endif
                </section>
            @endif

            <section class="admin-card request-record-panel" aria-labelledby="request-context-title">
                <h2 id="request-context-title">
                    <span class="admin-record-icon"><i class="bi bi-person-vcard" aria-hidden="true"></i></span>
                    {{ __('Demandeur et véhicule') }}
                </h2>

                <dl class="request-record-facts">
                    <div>
                        <dt>{{ __('Prestation') }}</dt>
                        <dd><x-request.type-label :type="$serviceRequest->type_prestation" /></dd>
                    </div>
                    <div>
                        <dt>{{ __('Demandeur') }}</dt>
                        <dd>
                            @if($client && auth()->user()->can('viewClient', $client))
                                <a href="{{ route('admin.clients.show', $client) }}">{{ $contactName }}</a>
                            @else
                                {{ $contactName }}
                            @endif
                        </dd>
                        @if($email || $phone)
                            <dd class="request-record-links">
                                @if($email)
                                    <a href="mailto:{{ $email }}">{{ $email }}</a>
                                @endif
                                @if($phone)
                                    <a href="tel:{{ $phone }}">{{ $phone }}</a>
                                @endif
                            </dd>
                        @endif
                    </div>
                    <div>
                        <dt>{{ __('Véhicule') }}</dt>
                        <dd>
                            @if($vehicle && auth()->user()->can('view', $vehicle))
                                <a href="{{ route('admin.vehicles.show', $vehicle) }}">{{ $vehicleLabel }}</a>
                            @else
                                {{ $vehicleLabel }}
                            @endif
                        </dd>
                    </div>
                    <div>
                        <dt>{{ __('Courtier en charge') }}</dt>
                        <dd>{{ $partnerLabel }}</dd>
                    </div>
                </dl>

                @can('assign', $serviceRequest)
                    <details class="request-record-assignment" @if($errors->has('partner_id')) open @endif>
                        <summary>{{ __('Modifier l’affectation') }}</summary>
                        <form action="{{ route('admin.requests.assign', $serviceRequest) }}" method="POST" class="request-record-form">
                            @csrf
                            @method('PATCH')

                            <div>
                                <label for="partner_id" class="form-label">{{ __('Courtier en charge') }}</label>
                                <select id="partner_id" name="partner_id" class="form-select @error('partner_id') is-invalid @enderror">
                                    <option value="">{{ __('Gestion interne AutoSûr') }}</option>
                                    @foreach($availablePartners as $partner)
                                        <option value="{{ $partner->id }}" @selected(is_scalar($selectedPartner) && (string) $selectedPartner === (string) $partner->id)>
                                            {{ $partner->name }}{{ $partner->email ? ' · ' . $partner->email : '' }}
                                        </option>
                                    @endforeach
                                </select>
                                <x-input-error :messages="$errors->get('partner_id')" />
                            </div>

                            <div class="request-record-buttons">
                                <button type="submit" class="btn btn-outline-primary">{{ __('Enregistrer l’affectation') }}</button>
                            </div>
                        </form>
                    </details>
                @endcan
            </section>
        </div>

        <div class="admin-card request-record-details">
            <details class="request-record-disclosure">
                <summary>
                    <i class="bi bi-card-text" aria-hidden="true"></i>
                    {{ __('Détails de la demande') }}
                </summary>

                <div class="request-record-disclosure-body">
                    @if(filled($serviceRequest->description))
                        <p class="request-record-description">{{ $serviceRequest->description }}</p>
                    @endif

                    <dl class="request-record-facts request-record-detail-facts">
                        @if($serviceRequest->created_at)
                            <div>
                                <dt>{{ __('Créée le') }}</dt>
                                <dd><time datetime="{{ $serviceRequest->created_at->toIso8601String() }}">{{ $serviceRequest->created_at->format('d/m/Y à H:i') }}</time></dd>
                            </div>
                        @endif
                        @if($serviceRequest->isRenewal())
                            <div>
                                <dt>{{ __('Pièce à renouveler') }}</dt>
                                <dd>
                                    {{ $serviceRequest->renewalDocument?->vehicleDocumentLabel() ?? __('Document') }} ·
                                    <time datetime="{{ $serviceRequest->renewal_expires_on->toDateString() }}">{{ $serviceRequest->renewal_expires_on->format('d/m/Y') }}</time>
                                </dd>
                            </div>
                        @endif
                        @if($publicSource)
                            <div>
                                <dt>{{ __('Référence publique') }}</dt>
                                <dd>{{ $publicSource->referenceNumber() }}</dd>
                            </div>
                            <div>
                                <dt>{{ __('Créneau demandé') }}</dt>
                                <dd>{{ $requestedSlot ?: __('À confirmer') }}</dd>
                            </div>
                            <div>
                                <dt>{{ __('Prise en charge') }}</dt>
                                <dd>{{ $pickupLabel }}</dd>
                            </div>
                            @if($publicSource->pickup_address)
                                <div>
                                    <dt>{{ __('Adresse de récupération') }}</dt>
                                    <dd>{{ $publicSource->pickup_address }}</dd>
                                </div>
                            @endif
                            @if($publicSource->admin_notes)
                                <div>
                                    <dt>{{ __('Note de qualification') }}</dt>
                                    <dd>{{ $publicSource->admin_notes }}</dd>
                                </div>
                            @endif
                        @endif
                    </dl>

                    @if($hasPublicAccess)
                        <a href="{{ route('public.technical-visit.dossier.show', $serviceRequest->public_access_token) }}"
                           target="_blank" rel="noopener">
                            {{ __('Ouvrir le dossier public') }} <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i>
                        </a>
                    @endif
                </div>
            </details>

            @if($hasQuote || $latestPayment)
                <details class="request-record-disclosure">
                    <summary>
                        <i class="bi bi-credit-card" aria-hidden="true"></i>
                        {{ __('Paiement') }}
                    </summary>
                    <div class="request-record-disclosure-body">
                        <dl class="request-record-facts request-record-detail-facts">
                            <div>
                                <dt>{{ __('Dernier état') }}</dt>
                                <dd>{{ !$latestPayment && $noCharge ? __('Frais de service inclus') : $paymentStatusLabel }}</dd>
                            </div>
                            @if($latestPayment)
                                <div>
                                    <dt>{{ __('Référence paiement') }}</dt>
                                    <dd>{{ $latestPayment->reference }}</dd>
                                </div>
                                <div>
                                    <dt>{{ __('Canal choisi') }}</dt>
                                    <dd>{{ $latestPayment->payment_method ?: __('Non précisé') }}</dd>
                                </div>
                                @if($paymentDate)
                                    <div>
                                        <dt>{{ __('Date') }}</dt>
                                        <dd><time datetime="{{ $paymentDate->toIso8601String() }}">{{ $paymentDate->format('d/m/Y à H:i') }}</time></dd>
                                    </div>
                                @endif
                            @endif
                        </dl>
                    </div>
                </details>
            @endif

            @can('delete', $serviceRequest)
                <details class="request-record-disclosure">
                    <summary>
                        <i class="bi bi-gear" aria-hidden="true"></i>
                        {{ __('Gestion du dossier') }}
                    </summary>
                    <div class="request-record-disclosure-body">
                        <x-admin.list-action :action="route('admin.requests.destroy', $serviceRequest)"
                            :label="__('Supprimer la prestation')"
                            :confirmation="__('Supprimer cette prestation de la file de pilotage ?')" icon="bi-trash" />
                    </div>
                </details>
            @endcan
        </div>
    </div>
@endsection
