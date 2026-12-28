@props(['vehicle', 'deadlineDocuments', 'heading' => null])

@php
    $plate = strtoupper($vehicle->immatriculation);
    $titleId = 'vehicle-summary-' . $vehicle->id;
    $typeLabel = ['auto' => __('Voiture'), 'moto' => __('Moto'), 'tricycle' => __('Tricycle'), 'camion' => __('Camion')];
    $deadlineLabels = [
        'assurance' => __('Assurance'),
        'tvm' => __('TVM'),
        'visite_technique' => __('Visite technique'),
    ];
    if (in_array($vehicle->type_vehicule, ['moto', 'tricycle'], true) && ! $deadlineDocuments->has('visite_technique')) {
        unset($deadlineLabels['visite_technique']);
    }
@endphp

<article class="card content-card autosur-vehicle-card h-100" aria-labelledby="{{ $titleId }}">
    <div class="card-body d-flex flex-column gap-3 p-3 p-sm-4">
        <header>
            @if ($heading)
                <p class="small fw-semibold text-primary mb-1">{{ $heading }}</p>
            @endif
            <h3 id="{{ $titleId }}" class="h5 fw-bold text-dark text-break mb-1">{{ $vehicle->make }} {{ $vehicle->model }}</h3>
            <p class="font-monospace fw-semibold text-dark text-break mb-1">
                <span class="visually-hidden">{{ __('Immatriculation') }}</span>
                {{ $plate }}
            </p>
            <p class="small text-muted text-break mb-0">
                {{ $typeLabel[$vehicle->type_vehicule] ?? __('Véhicule') }} @if ($vehicle->year) · {{ $vehicle->year }} @endif
            </p>
        </header>

        <dl class="autosur-vehicle-meta border-top pt-3 mb-0">
            @foreach ($deadlineLabels as $type => $label)
                @php
                    $document = $deadlineDocuments->get($type);
                    $date = $document?->expiry_date;
                @endphp
                <div>
                    <dt>{{ $label }}</dt>
                    <dd class="d-flex flex-wrap justify-content-end align-items-center gap-1 text-end">
                        @if ($date)
                            <time datetime="{{ $date->toDateString() }}" class="text-nowrap">{{ $date->format('d/m/Y') }}</time>
                            @if (in_array($document->computed_status, ['expired', 'expiring_soon'], true))
                                <x-ui.badge :status="$document->computed_status" />
                            @endif
                        @else
                            <span class="small fw-normal text-muted">{{ __('À renseigner') }}</span>
                        @endif
                    </dd>
                </div>
            @endforeach
        </dl>

        <div class="mt-auto border-top pt-3">
            <a href="{{ route('vehicles.show', $vehicle) }}" class="btn btn-outline-primary fw-semibold">
                {{ __('Voir la fiche') }} <span class="visually-hidden">{{ $plate }}</span>
            </a>
        </div>
    </div>
</article>
