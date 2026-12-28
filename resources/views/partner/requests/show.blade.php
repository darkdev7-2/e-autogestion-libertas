@extends('layouts.client')

@section('header', __('Demande').' '.$serviceRequest->referenceNumber())

@section('breadcrumb')
    <x-breadcrumb :home-url="route('partner.dashboard')" :items="[
        ['label' => __('partner_requests.title'), 'url' => route('partner.requests.index')],
        ['label' => $serviceRequest->referenceNumber()],
    ]" />
@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/partner-requests.css') }}?v={{ filemtime(public_path('assets/css/partner-requests.css')) }}">
@endpush

@section('content')
    @php
        $startedAt = $serviceRequest->partner_started_at;
        $vehicle = $serviceRequest->vehicle;
        $guest = $serviceRequest->publicServiceRequest;
        $plate = $vehicle?->immatriculation ?? $guest?->immatriculation;
        $vehicleName = implode(' · ', array_filter([
            $serviceRequest->vehicleTypeLabel(),
            trim(($vehicle?->make ?? $guest?->vehicle_make).' '.($vehicle?->model ?? $guest?->vehicle_model)),
        ]));
        $nextStep = match ($serviceRequest->status) {
            \App\Models\ServiceRequest::STATUS_PENDING => __('partner_requests.waiting_quote'),
            \App\Models\ServiceRequest::STATUS_QUOTED => __($serviceRequest->hasNoChargeQuote() ? 'partner_requests.waiting_confirmation' : 'partner_requests.waiting_payment'),
            \App\Models\ServiceRequest::STATUS_IN_PROGRESS => __($startedAt ? 'partner_requests.complete_help' : 'partner_requests.start_help'),
            \App\Models\ServiceRequest::STATUS_COMPLETED => __('partner_requests.completed_help'),
            default => __('partner_requests.cancelled_help'),
        };
    @endphp

    <div class="partner-workspace pb-4">
        <div>
            <a href="{{ route('partner.requests.index') }}" class="btn btn-sm btn-outline-secondary">
                <i class="bi bi-arrow-left" aria-hidden="true"></i> {{ __('partner_requests.back') }}
            </a>
        </div>

        <section class="card content-card partner-queue-card partner-request-state" aria-labelledby="partner-request-action-title">
            <div class="card-body p-3 p-md-4">
                <div>
                    <h2 id="partner-request-action-title" class="h5 fw-bold mb-2"><x-request.type-label :type="$serviceRequest->type_prestation" /></h2>
                    @include('partner.requests.status')
                    <p class="text-muted mt-2 mb-0">{{ $nextStep }}</p>
                    @if ($startedAt)
                        <p class="partner-queue-meta mb-0 mt-1">{{ __('partner_requests.started_on', ['date' => $startedAt->timezone(config('libertas.timezone_display'))->format('d/m/Y H:i')]) }}</p>
                    @endif
                </div>

                <div class="d-flex flex-wrap gap-2">
                    @if (! $startedAt)
                        @can('startPartnerWork', $serviceRequest)
                            <form method="POST" action="{{ route('partner.requests.start', $serviceRequest) }}">
                                @csrf
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-person-check" aria-hidden="true"></i> {{ __('partner_requests.start') }}
                                </button>
                            </form>
                        @endcan
                    @endif
                    @can('complete', $serviceRequest)
                        <form method="POST" action="{{ route('partner.requests.complete', $serviceRequest) }}">
                            @csrf
                            <button type="submit" class="btn {{ $startedAt ? 'btn-primary' : 'btn-outline-secondary' }}">
                                <i class="bi bi-check2-circle" aria-hidden="true"></i> {{ __('Marquer comme terminée') }}
                            </button>
                        </form>
                    @endcan
                </div>
            </div>
        </section>

        <div class="partner-detail-grid">
            <section class="card content-card partner-queue-card" aria-labelledby="partner-contact-title">
                <header class="partner-queue-card-header">
                    <h2 id="partner-contact-title">{{ __('partner_requests.customer_and_vehicle') }}</h2>
                </header>
                <dl class="partner-detail-fields">
                    <div>
                        <dt>{{ __('Client') }}</dt>
                        <dd>{{ $serviceRequest->publicContactName() ?? __('Client inconnu') }}</dd>
                    </div>
                    <div>
                        <dt>{{ __('Véhicule') }}</dt>
                        <dd>
                            {{ $plate ?? __('Non renseigné') }}
                            @if ($vehicleName !== '')<span class="d-block partner-queue-meta">{{ $vehicleName }}</span>@endif
                        </dd>
                    </div>
                    @if ($serviceRequest->publicContactEmail())
                        <div><dt>{{ __('E-mail') }}</dt><dd>{{ $serviceRequest->publicContactEmail() }}</dd></div>
                    @endif
                    @if ($serviceRequest->publicContactPhone())
                        <div><dt>{{ __('Téléphone') }}</dt><dd>{{ $serviceRequest->publicContactPhone() }}</dd></div>
                    @endif
                </dl>
            </section>
            <section class="card content-card partner-queue-card" aria-labelledby="partner-detail-title">
                <header class="partner-queue-card-header">
                    <h2 id="partner-detail-title">{{ __('partner_requests.details') }}</h2>
                </header>
                <dl class="partner-detail-fields">
                    <div>
                        <dt>{{ __('Montant du devis') }}</dt>
                        <dd>{{ $serviceRequest->amount === null ? __('Devis en préparation') : number_format($serviceRequest->amount, 0, ',', ' ').' FCFA' }}</dd>
                    </div>
                    <div>
                        <dt>{{ __('Créée le') }}</dt>
                        <dd>{{ $serviceRequest->created_at?->timezone(config('libertas.timezone_display'))->format('d/m/Y H:i') ?? __('Date indisponible') }}</dd>
                    </div>
                    @if (filled($serviceRequest->description))
                        <div class="partner-detail-description">
                            <dt>{{ __('Demande formulée') }}</dt>
                            <dd>{{ $serviceRequest->description }}</dd>
                        </div>
                    @endif
                </dl>
            </section>
        </div>
    </div>
@endsection
