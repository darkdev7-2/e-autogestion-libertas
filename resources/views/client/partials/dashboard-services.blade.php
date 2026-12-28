@php
    $serviceIcons = [
        \App\Models\ServiceRequest::TYPE_ASSURANCE => 'shield-check',
        \App\Models\ServiceRequest::TYPE_VISITE_TECHNIQUE => 'clipboard-check',
        \App\Models\ServiceRequest::TYPE_TVM => 'receipt',
        \App\Models\ServiceRequest::TYPE_IMMATRICULATION => 'card-heading',
    ];
@endphp

<section id="client-services" class="client-services mb-4" aria-labelledby="client-services-title">
    <header class="client-services-header">
        <h2 id="client-services-title">{{ __('client_portal.request_service') }}</h2>
        <a href="{{ route('client.requests.index') }}">{{ __('client_portal.my_requests') }} <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
    </header>

    <ul class="client-service-cards">
        @foreach ($serviceIcons as $type => $icon)
            @php($vehicleForRequest = $type === \App\Models\ServiceRequest::TYPE_IMMATRICULATION ? null : $serviceVehicle)
            <li>
                <a class="client-service-card" href="{{ route('client.requests.create', ['type_prestation' => $type, 'vehicle_id' => $vehicleForRequest?->id]) }}">
                    <span class="client-service-icon"><i class="bi bi-{{ $icon }}" aria-hidden="true"></i></span>
                    <i class="bi bi-arrow-up-right client-service-arrow" aria-hidden="true"></i>
                    <strong>{{ __("client_portal.service_types.$type") }}</strong>
                    <span>{{ __("client_portal.service_descriptions.$type") }}</span>
                </a>
            </li>
        @endforeach
    </ul>

    @if ($ongoingRequests->isNotEmpty())
        <div class="client-services-ongoing">
            <h3>{{ __('client_portal.ongoing_requests') }}</h3>
            <ul>
                @foreach ($ongoingRequests as $request)
                    <li>
                        <a href="{{ route('client.requests.show', $request) }}">
                            <span class="client-services-record">
                                <x-request.type-label :type="$request->type_prestation" />
                                <small>{{ $request->referenceNumber() }}</small>
                            </span>
                            <x-request.status-badge :status="$request->status" :no-charge="$request->hasNoChargeQuote()" />
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif
</section>
