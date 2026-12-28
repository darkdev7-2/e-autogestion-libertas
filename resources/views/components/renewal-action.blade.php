@props(['expiry'])

@php
    $document = $expiry['document'];
    $renewal = $expiry['request'];
@endphp

<a href="{{ $renewal ? route('client.requests.show', $renewal) : route('client.requests.renewal.create', $document) }}"
   {{ $attributes->class(['btn fw-semibold', $renewal ? 'btn-outline-primary' : 'btn-primary']) }}>
    {{ $renewal ? __('Voir la demande') : __('Renouveler') }}
    <span class="visually-hidden"> — {{ $document->vehicleDocumentLabel() }} · {{ $document->vehicle->immatriculation }}</span>
</a>
