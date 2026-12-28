@if ($requests->isEmpty())
    <x-ui.empty-state class="py-4" :title="$emptyTitle" icon="bi-clipboard-check" />
@else
    <ul class="partner-queue-list">
        @foreach ($requests as $serviceRequest)
            @php
                $plate = $serviceRequest->vehicle?->immatriculation ?? $serviceRequest->publicServiceRequest?->immatriculation;
            @endphp
            <li class="partner-queue-row">
                <div class="partner-queue-row-main">
                    <span class="partner-queue-reference">
                        {{ $serviceRequest->referenceNumber() }}
                    </span>
                    <span class="fw-semibold"><x-request.type-label :type="$serviceRequest->type_prestation" /></span>
                    <span class="partner-queue-meta">
                        {{ $serviceRequest->publicContactName() ?? __('Client inconnu') }}
                        @if ($type = $serviceRequest->vehicleTypeLabel()) · {{ $type }} @endif
                        @if ($plate) · {{ $plate }} @endif
                    </span>
                </div>
                <div>@include('partner.requests.status')</div>
                <span class="partner-queue-amount">
                    @if ($serviceRequest->amount !== null)
                        {{ number_format($serviceRequest->amount, 0, ',', ' ') }} FCFA
                    @endif
                </span>
                <a class="btn btn-sm btn-outline-primary" href="{{ route('partner.requests.show', $serviceRequest) }}">
                    {{ __('Ouvrir') }} <span class="visually-hidden">{{ $serviceRequest->referenceNumber() }}</span>
                    <i class="bi bi-arrow-right" aria-hidden="true"></i>
                </a>
            </li>
        @endforeach
    </ul>
@endif
