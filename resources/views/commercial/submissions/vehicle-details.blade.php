@php
    $vehicleDetails = [
        __('Type de véhicule') => __(\App\Models\CommercialClientSubmission::VEHICLE_TYPES[$submission->type_vehicule]),
        __('Immatriculation') => $submission->immatriculation,
        __('Marque') => $submission->make,
        __('Modèle') => $submission->model,
        __('Année') => $submission->year,
        __('Numéro de châssis') => $submission->vin,
    ];
@endphp

<section class="card admin-form-card" aria-labelledby="submitted-vehicle-title">
    <header class="card-header">
        <h2 class="mb-0" id="submitted-vehicle-title">{{ __('commercial.vehicle_details') }}</h2>
    </header>
    <div class="card-body">
        <dl class="row g-3 mb-0">
            @foreach ($vehicleDetails as $label => $value)
                @if (filled($value))
                    <div class="col-sm-6">
                        <dt class="admin-record-meta">{{ $label }}</dt>
                        <dd class="mb-0 text-break">{{ $value }}</dd>
                    </div>
                @endif
            @endforeach
        </dl>
    </div>
</section>
