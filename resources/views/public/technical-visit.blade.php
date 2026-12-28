@extends('layouts.public')

@section('title', __('seo.technical_visit.title'))
@section('meta_description', __('seo.technical_visit.description'))

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/technical-visit.css') }}">
@endpush

@push('scripts')
    <script src="{{ asset('assets/js/technical-visit.js') }}" defer></script>
@endpush

@section('content')
@php
    $pickupOptions = [
        \App\Models\PublicServiceRequest::PICKUP_DROPOFF => [
            'icon' => 'bi-car-front',
            'label' => __('Je dépose le véhicule'),
            'detail' => __('Présentez votre véhicule au lieu convenu une fois le créneau confirmé.'),
        ],
        \App\Models\PublicServiceRequest::PICKUP_AUTOSUR => [
            'icon' => 'bi-geo-alt',
            'label' => __('Je demande la récupération'),
            'detail' => __('Indiquez l’adresse. L’équipe confirme si elle peut y récupérer le véhicule.'),
        ],
        \App\Models\PublicServiceRequest::PICKUP_CALLBACK => [
            'icon' => 'bi-telephone',
            'label' => __('Je veux d’abord être rappelé'),
            'detail' => __('Échangez avec l’équipe avant de choisir le mode de prise en charge.'),
        ],
    ];
@endphp

<div class="visit-page">
    <section class="visit-hero" aria-labelledby="visit-title">
        <div class="container visit-hero-grid">
            <div class="visit-hero-copy">
                <p class="visit-kicker">{{ __('Sans création de compte') }}</p>
                <h1 id="visit-title">{{ __('Organisez votre visite technique') }}</h1>
                <p class="visit-lead">{{ __('Proposez un créneau et choisissez comment confier votre véhicule. L’équipe AutoSûr vous rappelle pour confirmer les détails.') }}</p>
                <a href="#demande-visite" class="visit-button">
                    {{ __('Demander de l’aide') }} <i class="bi bi-arrow-down" aria-hidden="true"></i>
                </a>
            </div>

            <img class="visit-hero-image"
                 src="{{ asset('assets/images/autosur-visite-technique.webp') }}"
                 srcset="{{ asset('assets/images/autosur-visite-technique-640.webp') }} 640w, {{ asset('assets/images/autosur-visite-technique.webp') }} 1200w"
                 sizes="(min-width: 992px) 48vw, 92vw"
                 width="1200" height="800" alt="" fetchpriority="high" decoding="async">
        </div>
    </section>

    <section class="visit-request" id="demande-visite" tabindex="-1" aria-labelledby="visit-request-title">
        <div class="container visit-request-grid">
            <div class="visit-form-panel">
                <header class="visit-form-heading">
                    <h2 id="visit-request-title">{{ __('Votre demande de visite technique') }}</h2>
                    <p>{{ __('Les champs marqués d’un astérisque sont obligatoires.') }}</p>
                </header>

                @if (session('success'))
                    <div class="alert alert-success" role="status" tabindex="-1" data-visit-feedback>
                        <strong>{{ __('Demande envoyée') }}</strong>
                        <p class="mb-0">{{ session('success') }}</p>
                    </div>
                @endif

                @if ($errors->any())
                    <div class="alert alert-danger" role="alert" tabindex="-1" data-visit-feedback>
                        <strong>{{ __('Le formulaire contient des erreurs.') }}</strong>
                        <p class="mb-0">{{ __('Vérifiez les champs signalés, puis renvoyez votre demande.') }}</p>
                    </div>
                @endif

                <form class="visit-form" action="{{ route('public.technical-visit.submit') }}" method="POST">
                    @csrf
                    <div hidden>
                        <input type="text" name="website_url" tabindex="-1" autocomplete="off">
                    </div>

                    <fieldset>
                        <legend>{{ __('Mode de prise en charge') }} <span class="visit-required" aria-hidden="true">*</span></legend>
                        <div class="visit-options">
                            @foreach ($pickupOptions as $value => $option)
                                <label class="visit-option" for="visit-mode-{{ $value }}">
                                    <input type="radio" name="pickup_mode" id="visit-mode-{{ $value }}" value="{{ $value }}"
                                           @checked(old('pickup_mode') === $value) required
                                           aria-labelledby="visit-mode-label-{{ $value }}"
                                           aria-describedby="visit-mode-detail-{{ $value }}{{ $errors->has('pickup_mode') ? ' pickup_mode-error' : '' }}"
                                           @error('pickup_mode') aria-invalid="true" @enderror>
                                    <span class="visit-option-icon" aria-hidden="true"><i class="bi {{ $option['icon'] }}"></i></span>
                                    <span>
                                        <strong id="visit-mode-label-{{ $value }}">{{ $option['label'] }}</strong>
                                        <span class="visit-option-detail" id="visit-mode-detail-{{ $value }}">{{ $option['detail'] }}</span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                        <x-input-error id="pickup_mode-error" :messages="$errors->get('pickup_mode')" />

                        <div class="visit-address" data-visit-address="{{ \App\Models\PublicServiceRequest::PICKUP_AUTOSUR }}">
                            <label for="pickup_address" class="form-label">
                                {{ __('Adresse de récupération') }} <span class="visit-required" aria-hidden="true">*</span>
                            </label>
                            <textarea id="pickup_address" name="pickup_address" rows="2" autocomplete="street-address"
                                      class="form-control @error('pickup_address') is-invalid @enderror"
                                      @error('pickup_address') aria-invalid="true" @enderror
                                      aria-describedby="pickup-address-help{{ $errors->has('pickup_address') ? ' pickup_address-error' : '' }}">{{ old('pickup_address') }}</textarea>
                            <p class="visit-field-help" id="pickup-address-help">{{ __('Ce champ est requis seulement si vous souhaitez une récupération du véhicule par AutoSûr.') }}</p>
                            <x-input-error id="pickup_address-error" :messages="$errors->get('pickup_address')" />
                        </div>
                    </fieldset>

                    <fieldset>
                        <legend>{{ __('Votre créneau souhaité') }}</legend>
                        <div class="visit-fields">
                            <div>
                                <label for="requested_date" class="form-label">{{ __('Jour souhaité') }} <span class="visit-required" aria-hidden="true">*</span></label>
                                <input type="date" id="requested_date" name="requested_date" required min="{{ now()->toDateString() }}"
                                       value="{{ old('requested_date') }}" class="form-control @error('requested_date') is-invalid @enderror"
                                       @error('requested_date') aria-invalid="true" aria-describedby="requested_date-error" @enderror>
                                <x-input-error id="requested_date-error" :messages="$errors->get('requested_date')" />
                            </div>
                            <div>
                                <label for="requested_time" class="form-label">{{ __('Heure souhaitée') }} <span class="visit-required" aria-hidden="true">*</span></label>
                                <input type="time" id="requested_time" name="requested_time" required value="{{ old('requested_time') }}"
                                       class="form-control @error('requested_time') is-invalid @enderror"
                                       @error('requested_time') aria-invalid="true" aria-describedby="requested_time-error" @enderror>
                                <x-input-error id="requested_time-error" :messages="$errors->get('requested_time')" />
                            </div>
                        </div>
                    </fieldset>

                    <fieldset>
                        <legend>{{ __('Le véhicule') }}</legend>
                        <div class="visit-fields">
                            <div class="visit-field-wide">
                                <label for="visit-vehicle-type" class="form-label">{{ __('Type de véhicule') }} <span class="visit-required" aria-hidden="true">*</span></label>
                                <x-vehicle.type-select id="visit-vehicle-type" :selected="old('type_vehicule')" required
                                    :types="\App\Models\PublicServiceRequest::technicalVisitVehicleTypes()"
                                    :empty-label="__('Sélectionnez un type de véhicule')"
                                    :class="$errors->has('type_vehicule') ? 'is-invalid' : null"
                                    :aria-invalid="$errors->has('type_vehicule') ? 'true' : null"
                                    :aria-describedby="$errors->has('type_vehicule') ? 'visit-vehicle-type-error' : null" />
                                <x-input-error id="visit-vehicle-type-error" :messages="$errors->get('type_vehicule')" />
                            </div>
                            <div class="visit-field-wide">
                                <label for="immatriculation" class="form-label">{{ __('Immatriculation') }} <span class="visit-required" aria-hidden="true">*</span></label>
                                <input type="text" id="immatriculation" name="immatriculation" required value="{{ old('immatriculation') }}"
                                       autocapitalize="characters" spellcheck="false" placeholder="BZ 1234 RB"
                                       class="form-control @error('immatriculation') is-invalid @enderror"
                                       @error('immatriculation') aria-invalid="true" aria-describedby="immatriculation-error" @enderror>
                                <x-input-error id="immatriculation-error" :messages="$errors->get('immatriculation')" />
                            </div>
                            <div>
                                <label for="vehicle_make" class="form-label">{{ __('Marque') }}</label>
                                <input type="text" id="vehicle_make" name="vehicle_make" value="{{ old('vehicle_make') }}" placeholder="Toyota"
                                       class="form-control @error('vehicle_make') is-invalid @enderror"
                                       @error('vehicle_make') aria-invalid="true" aria-describedby="vehicle_make-error" @enderror>
                                <x-input-error id="vehicle_make-error" :messages="$errors->get('vehicle_make')" />
                            </div>
                            <div>
                                <label for="vehicle_model" class="form-label">{{ __('Modèle') }}</label>
                                <input type="text" id="vehicle_model" name="vehicle_model" value="{{ old('vehicle_model') }}" placeholder="Corolla"
                                       class="form-control @error('vehicle_model') is-invalid @enderror"
                                       @error('vehicle_model') aria-invalid="true" aria-describedby="vehicle_model-error" @enderror>
                                <x-input-error id="vehicle_model-error" :messages="$errors->get('vehicle_model')" />
                            </div>
                        </div>
                    </fieldset>

                    <fieldset>
                        <legend>{{ __('Vos coordonnées') }}</legend>
                        <div class="visit-fields">
                            <div>
                                <label for="full_name" class="form-label">{{ __('Nom complet') }} <span class="visit-required" aria-hidden="true">*</span></label>
                                <input type="text" id="full_name" name="full_name" autocomplete="name" required value="{{ old('full_name') }}"
                                       class="form-control @error('full_name') is-invalid @enderror"
                                       @error('full_name') aria-invalid="true" aria-describedby="full_name-error" @enderror>
                                <x-input-error id="full_name-error" :messages="$errors->get('full_name')" />
                            </div>
                            <div>
                                <label for="phone" class="form-label">{{ __('Téléphone') }} <span class="visit-required" aria-hidden="true">*</span></label>
                                <input type="tel" id="phone" name="phone" autocomplete="tel" required value="{{ old('phone') }}"
                                       placeholder="+229 01 97 00 00 00" class="form-control @error('phone') is-invalid @enderror"
                                       @error('phone') aria-invalid="true" aria-describedby="phone-error" @enderror>
                                <x-input-error id="phone-error" :messages="$errors->get('phone')" />
                            </div>
                            <div class="visit-field-wide">
                                <label for="email" class="form-label">{{ __('Email') }}</label>
                                <input type="email" id="email" name="email" autocomplete="email" value="{{ old('email') }}"
                                       class="form-control @error('email') is-invalid @enderror"
                                       @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                                <x-input-error id="email-error" :messages="$errors->get('email')" />
                            </div>
                        </div>
                    </fieldset>

                    <div>
                        <label for="notes" class="form-label">{{ __('Note complémentaire') }}</label>
                        <textarea id="notes" name="notes" rows="3" class="form-control @error('notes') is-invalid @enderror"
                                  @error('notes') aria-invalid="true" aria-describedby="notes-error" @enderror>{{ old('notes') }}</textarea>
                        <x-input-error id="notes-error" :messages="$errors->get('notes')" />
                    </div>

                    <div class="visit-form-footer">
                        <p>{{ __('En envoyant cette demande, vous acceptez que l’équipe AutoSûr vous recontacte pour confirmer le créneau et la prise en charge.') }}</p>
                        <button type="submit" class="visit-button">
                            {{ __('Envoyer ma demande') }} <i class="bi bi-arrow-right" aria-hidden="true"></i>
                        </button>
                    </div>
                </form>
            </div>

            <aside class="visit-next" aria-labelledby="visit-next-title">
                <h2 id="visit-next-title">{{ __('Après l’envoi') }}</h2>
                <ol class="visit-next-steps" role="list">
                    <li>
                        <i class="bi bi-telephone" aria-hidden="true"></i>
                        <div>
                            <strong>{{ __('AutoSûr vous rappelle') }}</strong>
                            <p>{{ __('L’équipe fait le point avec vous sur le véhicule et le mode de prise en charge.') }}</p>
                        </div>
                    </li>
                    <li>
                        <i class="bi bi-calendar-check" aria-hidden="true"></i>
                        <div>
                            <strong>{{ __('Vous confirmez le rendez-vous ensemble') }}</strong>
                            <p>{{ __('Le jour, l’heure et le lieu sont convenus avant le dépôt ou la récupération.') }}</p>
                        </div>
                    </li>
                </ol>
                <a href="{{ route('public.contact') }}">{{ __('Parler à l’équipe') }} <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
            </aside>
        </div>
    </section>
</div>
@endsection
