@extends('layouts.public')

@section('title', __('Demander une aide visite technique'))
@section('meta_description', __("Demandez à AutoSûr de vous aider pour votre visite technique, sans créer de compte : créneau souhaité, prise en charge du véhicule et rappel de confirmation."))

@push('styles')
<style>
    .technical-visit-banner {
        padding: 5.4rem 0 3.1rem;
        background:
            radial-gradient(circle at top left, oklch(96.8% 0.028 262) 0, transparent 34%),
            radial-gradient(circle at top right, oklch(97.3% 0.021 38) 0, transparent 24%),
            linear-gradient(180deg, oklch(98.8% 0.008 264) 0%, oklch(97.7% 0.014 264) 100%);
        border-bottom: 1px solid oklch(91.5% 0.014 264);
    }

    .technical-visit-banner .ud-banner-content {
        max-width: 50rem;
        margin: 0 auto;
        text-align: center;
    }

    .technical-visit-banner .ud-banner-content h1 {
        font-size: clamp(2.15rem, 4.4vw, 3.75rem);
        line-height: 1.02;
        letter-spacing: -0.05em;
        font-weight: 800;
        margin: 0 auto 1.1rem;
        max-width: 19ch;
        text-wrap: pretty;
    }

    .technical-visit-page-shell {
        padding: 1.5rem 0 5rem;
        background: linear-gradient(180deg, oklch(98.9% 0.01 264) 0%, oklch(99.4% 0.004 264) 100%);
    }

    .technical-visit-grid {
        display: grid;
        gap: 2rem;
        align-items: start;
    }

    .technical-visit-rail {
        display: grid;
        gap: 1.6rem;
        padding: 1.85rem;
        border-radius: 1.65rem;
        background: linear-gradient(180deg, oklch(96.9% 0.024 264) 0%, oklch(98.4% 0.012 264) 100%);
        border: 1px solid oklch(90.8% 0.016 264);
        box-shadow: 0 20px 44px rgba(47, 85, 212, 0.06);
    }

    .technical-visit-rail h2 {
        font-size: clamp(1.86rem, 2.5vw, 2.3rem);
        line-height: 1.08;
        letter-spacing: -0.038em;
        margin-bottom: .8rem;
        color: var(--autosur-ink);
        text-wrap: balance;
    }

    .technical-visit-steps {
        display: grid;
        gap: 1rem;
    }

    .technical-visit-step {
        display: grid;
        grid-template-columns: auto minmax(0, 1fr);
        gap: .95rem;
        padding-bottom: 1rem;
        border-bottom: 1px solid rgba(47, 85, 212, 0.12);
    }

    .technical-visit-step:last-child {
        border-bottom: 0;
        padding-bottom: 0;
    }

    .technical-visit-step__index {
        color: var(--autosur-blue);
        font-size: .82rem;
        font-weight: 800;
        letter-spacing: .08em;
        text-transform: uppercase;
        padding-top: .14rem;
    }

    .technical-visit-step h3 {
        font-size: 1rem;
        line-height: 1.28;
        margin-bottom: .25rem;
        font-weight: 700;
        color: var(--autosur-ink);
    }

    .technical-visit-step p,
    .technical-visit-rail-note p {
        margin: 0;
        color: var(--autosur-muted);
        line-height: 1.65;
    }

    .technical-visit-mode-grid {
        display: grid;
        gap: .85rem;
    }

    .technical-visit-mode-card {
        padding: 1rem 1.05rem;
        border-radius: 1.05rem;
        background: rgba(255, 255, 255, 0.8);
        border: 1px solid rgba(47, 85, 212, 0.1);
    }

    .technical-visit-mode-card h3 {
        font-size: .98rem;
        font-weight: 700;
        margin-bottom: .3rem;
        color: var(--autosur-ink);
    }

    .technical-visit-form-panel {
        border-radius: 1.65rem;
        padding: 2rem;
        background: linear-gradient(180deg, oklch(99.2% 0.004 264) 0%, oklch(98.1% 0.008 264) 100%);
        border: 1px solid oklch(90.8% 0.013 264);
        box-shadow: 0 22px 52px rgba(17, 24, 39, 0.06);
    }

    .technical-visit-form-heading {
        margin-bottom: 1.5rem;
    }

    .technical-visit-form-heading h2 {
        font-size: clamp(1.78rem, 2.3vw, 2.15rem);
        line-height: 1.08;
        letter-spacing: -0.034em;
        margin-bottom: .45rem;
        color: var(--autosur-ink);
        text-wrap: balance;
    }

    .technical-visit-form-heading p {
        margin: 0;
        color: var(--autosur-muted);
    }

    .technical-visit-form-note {
        display: grid;
        gap: .4rem;
        padding: 1rem 1.1rem;
        margin-bottom: 1.5rem;
        border-radius: 1rem;
        background: rgba(47, 85, 212, 0.04);
        border: 1px solid rgba(47, 85, 212, 0.12);
    }

    .technical-visit-form-note strong {
        color: var(--autosur-ink);
        font-size: .94rem;
    }

    .technical-visit-form-note span {
        color: var(--autosur-muted);
        line-height: 1.6;
    }

    .technical-visit-form-panel .alert {
        border-radius: 1rem;
        border: 1px solid rgba(220, 228, 243, 0.95);
    }

    .technical-visit-form-panel .form-label {
        color: var(--autosur-muted);
        font-size: .86rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .03em;
    }

    .technical-visit-form-panel .form-control,
    .technical-visit-form-panel .form-select {
        border-radius: .95rem;
        border: 1px solid rgba(202, 214, 236, 0.95);
        padding: .9rem 1rem;
        color: var(--autosur-ink-soft);
        background: rgba(246, 247, 251, 0.65);
        box-shadow: none;
    }

    .technical-visit-form-panel .form-control:focus,
    .technical-visit-form-panel .form-select:focus {
        border-color: rgba(47, 85, 212, 0.45);
        box-shadow: 0 0 0 .2rem rgba(47, 85, 212, 0.08);
        background: #fff;
    }

    .technical-visit-form-panel textarea.form-control {
        min-height: 156px;
        resize: vertical;
    }

    .technical-visit-form-help {
        margin-top: .45rem;
        color: var(--autosur-muted);
        font-size: .92rem;
        line-height: 1.55;
    }

    .technical-visit-form-footer {
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: center;
        gap: 1rem;
        margin-top: 2rem;
    }

    .technical-visit-form-footer p {
        margin: 0;
        max-width: 34rem;
        color: var(--autosur-muted);
        font-size: .94rem;
    }

    .technical-visit-form-footer a {
        color: var(--autosur-blue);
    }

    @media (min-width: 992px) {
        .technical-visit-grid {
            grid-template-columns: minmax(0, .92fr) minmax(0, 1.12fr);
            gap: 3rem;
        }
    }

    @media (max-width: 767px) {
        .technical-visit-banner {
            padding: 4.4rem 0 2.5rem;
        }

        .technical-visit-rail,
        .technical-visit-form-panel {
            padding: 1.4rem;
            border-radius: 1.3rem;
        }

        .technical-visit-form-footer {
            align-items: stretch;
        }

        .technical-visit-form-footer .ud-main-btn {
            width: 100%;
            justify-content: center;
        }
    }
</style>
@endpush

@section('content')
@php
    $pickupOptions = [
        \App\Models\PublicServiceRequest::PICKUP_DROPOFF => __('Je dépose le véhicule'),
        \App\Models\PublicServiceRequest::PICKUP_AUTOSUR => __('AutoSûr vient récupérer le véhicule'),
        \App\Models\PublicServiceRequest::PICKUP_CALLBACK => __('Je veux d’abord être rappelé'),
    ];
@endphp

<section class="ud-page-banner technical-visit-banner">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-10">
                <div class="ud-banner-content wow fadeInUp" data-wow-delay=".2s">
                    <span class="public-kicker mb-4">{{ __('Visite technique') }}</span>
                    <h1>{{ __('Demandez une aide ponctuelle, sans créer de compte') }}</h1>
                    <p class="public-lead mx-auto">
                        {{ __('Donnez votre créneau souhaité, le mode de prise en charge et les informations utiles. AutoSûr vous rappelle ensuite pour confirmer l’organisation.') }}
                    </p>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="technical-visit-page-shell">
    <div class="container">
        <div class="technical-visit-grid">
            <aside class="technical-visit-rail wow fadeInLeft" data-wow-delay=".1s">
                <div>
                    <h2>{{ __('Ce parcours sert si vous voulez juste déléguer votre visite technique') }}</h2>
                    <p class="public-lead mb-0">
                        {{ __('Vous ne créez pas forcément un compte. Vous laissez votre demande, puis notre équipe confirme avec vous le bon moment et la bonne logistique.') }}
                    </p>
                </div>

                <div class="technical-visit-steps">
                    <article class="technical-visit-step">
                        <span class="technical-visit-step__index">01</span>
                        <div>
                            <h3>{{ __('Proposez le jour et l’heure qui vous arrangent') }}</h3>
                            <p>{{ __('Le créneau envoyé reste une préférence. Nous le validons ensuite avec vous avant tout déplacement ou dépôt.') }}</p>
                        </div>
                    </article>
                    <article class="technical-visit-step">
                        <span class="technical-visit-step__index">02</span>
                        <div>
                            <h3>{{ __('Choisissez le mode de prise en charge') }}</h3>
                            <p>{{ __('Dépôt du véhicule, récupération par AutoSûr ou simple rappel d’abord : le formulaire nous permet de vous orienter vite.') }}</p>
                        </div>
                    </article>
                    <article class="technical-visit-step">
                        <span class="technical-visit-step__index">03</span>
                        <div>
                            <h3>{{ __('AutoSûr vous rappelle pour confirmer') }}</h3>
                            <p>{{ __('Nous reprenons avec vous le créneau, le lieu et les conditions pratiques avant d’ouvrir le traitement réel.') }}</p>
                        </div>
                    </article>
                </div>

                <div class="technical-visit-mode-grid">
                    <div class="technical-visit-mode-card">
                        <h3>{{ __('Je dépose le véhicule') }}</h3>
                        <p>{{ __('Vous venez directement au rendez-vous une fois le créneau confirmé ensemble.') }}</p>
                    </div>
                    <div class="technical-visit-mode-card">
                        <h3>{{ __('AutoSûr récupère le véhicule') }}</h3>
                        <p>{{ __('Vous précisez l’adresse de récupération, puis l’équipe confirme si cette logistique est possible.') }}</p>
                    </div>
                    <div class="technical-visit-mode-card">
                        <h3>{{ __('Je veux d’abord être rappelé') }}</h3>
                        <p>{{ __('C’est l’option la plus simple si vous voulez parler du besoin avant de fixer les détails.') }}</p>
                    </div>
                </div>
            </aside>

            <div class="technical-visit-form-panel wow fadeInRight" data-wow-delay=".1s">
                @if(session('success'))
                    <div class="alert alert-success d-flex gap-2 align-items-start mb-4">
                        <i class="lni lni-checkmark-circle fs-5 flex-shrink-0 mt-1"></i>
                        <div>
                            <strong>{{ __('Demande envoyée') }}</strong><br>
                            <span class="small">{{ session('success') }}</span>
                        </div>
                    </div>
                @endif

                @if($errors->any())
                    <div class="alert alert-danger d-flex gap-2 align-items-start mb-4">
                        <i class="lni lni-close-circle fs-5 flex-shrink-0 mt-1"></i>
                        <div>
                            <strong>{{ __('Le formulaire contient des erreurs.') }}</strong><br>
                            <span class="small">{{ __('Vérifiez les champs signalés, puis renvoyez votre demande.') }}</span>
                        </div>
                    </div>
                @endif

                <div class="technical-visit-form-heading">
                    <h2>{{ __('Parlez-nous du véhicule et du créneau souhaité') }}</h2>
                    <p>{{ __('Nous avons juste besoin des informations utiles pour vous rappeler correctement.') }}</p>
                </div>

                <div class="technical-visit-form-note">
                    <strong>{{ __('Important') }}</strong>
                    <span>{{ __('Le jour et l’heure demandés sont des préférences à confirmer. AutoSûr vous rappelle ensuite pour valider le créneau et la prise en charge.') }}</span>
                </div>

                <form action="{{ route('public.technical-visit.submit') }}" method="POST">
                    @csrf
                    <div style="display:none;" aria-hidden="true">
                        <input type="text" name="website_url" tabindex="-1" autocomplete="off">
                    </div>

                    <div class="row g-4 mb-4">
                        <div class="col-md-6">
                            <label for="full_name" class="form-label">{{ __('Nom complet') }} <span class="text-danger">*</span></label>
                            <input
                                type="text"
                                id="full_name"
                                name="full_name"
                                required
                                value="{{ old('full_name') }}"
                                placeholder="{{ __('Jean Gbaguidi') }}"
                                class="form-control @error('full_name') is-invalid @enderror"
                            >
                            <x-input-error :messages="$errors->get('full_name')" />
                        </div>

                        <div class="col-md-6">
                            <label for="phone" class="form-label">{{ __('Téléphone') }} <span class="text-danger">*</span></label>
                            <input
                                type="text"
                                id="phone"
                                name="phone"
                                required
                                value="{{ old('phone') }}"
                                placeholder="{{ __('+229 97 00 00 00') }}"
                                class="form-control @error('phone') is-invalid @enderror"
                            >
                            <x-input-error :messages="$errors->get('phone')" />
                        </div>
                    </div>

                    <div class="row g-4 mb-4">
                        <div class="col-md-6">
                            <label for="email" class="form-label">{{ __('Email') }}</label>
                            <input
                                type="email"
                                id="email"
                                name="email"
                                value="{{ old('email') }}"
                                placeholder="{{ __('jean@example.bj') }}"
                                class="form-control @error('email') is-invalid @enderror"
                            >
                            <p class="technical-visit-form-help">{{ __('Optionnel, si vous préférez recevoir un récapitulatif par email.') }}</p>
                            <x-input-error :messages="$errors->get('email')" />
                        </div>

                        <div class="col-md-6">
                            <label for="immatriculation" class="form-label">{{ __('Immatriculation') }} <span class="text-danger">*</span></label>
                            <input
                                type="text"
                                id="immatriculation"
                                name="immatriculation"
                                required
                                value="{{ old('immatriculation') }}"
                                placeholder="{{ __('BZ 1234 RB') }}"
                                class="form-control @error('immatriculation') is-invalid @enderror"
                            >
                            <x-input-error :messages="$errors->get('immatriculation')" />
                        </div>
                    </div>

                    <div class="row g-4 mb-4">
                        <div class="col-md-6">
                            <label for="vehicle_make" class="form-label">{{ __('Marque') }}</label>
                            <input
                                type="text"
                                id="vehicle_make"
                                name="vehicle_make"
                                value="{{ old('vehicle_make') }}"
                                placeholder="{{ __('Toyota') }}"
                                class="form-control @error('vehicle_make') is-invalid @enderror"
                            >
                            <x-input-error :messages="$errors->get('vehicle_make')" />
                        </div>

                        <div class="col-md-6">
                            <label for="vehicle_model" class="form-label">{{ __('Modèle') }}</label>
                            <input
                                type="text"
                                id="vehicle_model"
                                name="vehicle_model"
                                value="{{ old('vehicle_model') }}"
                                placeholder="{{ __('Corolla') }}"
                                class="form-control @error('vehicle_model') is-invalid @enderror"
                            >
                            <x-input-error :messages="$errors->get('vehicle_model')" />
                        </div>
                    </div>

                    <div class="row g-4 mb-4">
                        <div class="col-md-6">
                            <label for="requested_date" class="form-label">{{ __('Jour souhaité') }} <span class="text-danger">*</span></label>
                            <input
                                type="date"
                                id="requested_date"
                                name="requested_date"
                                required
                                min="{{ now()->toDateString() }}"
                                value="{{ old('requested_date') }}"
                                class="form-control @error('requested_date') is-invalid @enderror"
                            >
                            <x-input-error :messages="$errors->get('requested_date')" />
                        </div>

                        <div class="col-md-6">
                            <label for="requested_time" class="form-label">{{ __('Heure souhaitée') }} <span class="text-danger">*</span></label>
                            <input
                                type="time"
                                id="requested_time"
                                name="requested_time"
                                required
                                value="{{ old('requested_time') }}"
                                class="form-control @error('requested_time') is-invalid @enderror"
                            >
                            <x-input-error :messages="$errors->get('requested_time')" />
                        </div>
                    </div>

                    <div class="mb-4">
                        <label for="pickup_mode" class="form-label">{{ __('Mode de prise en charge') }} <span class="text-danger">*</span></label>
                        <select name="pickup_mode" id="pickup_mode" class="form-select @error('pickup_mode') is-invalid @enderror" required>
                            <option value="">{{ __('Choisissez la manière dont vous voulez être accompagné') }}</option>
                            @foreach($pickupOptions as $pickupValue => $pickupLabel)
                                <option value="{{ $pickupValue }}" @selected(old('pickup_mode') === $pickupValue)>{{ $pickupLabel }}</option>
                            @endforeach
                        </select>
                        <p class="technical-visit-form-help">{{ __('Choisissez “rappel d’abord” si vous préférez valider les détails avec l’équipe avant de fixer la logistique.') }}</p>
                        <x-input-error :messages="$errors->get('pickup_mode')" />
                    </div>

                    <div class="mb-4">
                        <label for="pickup_address" class="form-label">{{ __('Adresse de récupération') }}</label>
                        <textarea
                            id="pickup_address"
                            name="pickup_address"
                            rows="3"
                            placeholder="{{ __('À renseigner si AutoSûr doit venir récupérer le véhicule.') }}"
                            class="form-control @error('pickup_address') is-invalid @enderror"
                        >{{ old('pickup_address') }}</textarea>
                        <p class="technical-visit-form-help">{{ __('Ce champ est requis seulement si vous souhaitez une récupération du véhicule par AutoSûr.') }}</p>
                        <x-input-error :messages="$errors->get('pickup_address')" />
                    </div>

                    <div class="mb-4">
                        <label for="notes" class="form-label">{{ __('Note complémentaire') }}</label>
                        <textarea
                            id="notes"
                            name="notes"
                            rows="5"
                            placeholder="{{ __('Précisez ce qui peut aider : urgence, contrainte d’horaire, besoin de rappel avant confirmation, lieu de récupération, etc.') }}"
                            class="form-control @error('notes') is-invalid @enderror"
                        >{{ old('notes') }}</textarea>
                        <x-input-error :messages="$errors->get('notes')" />
                    </div>

                    <div class="technical-visit-form-footer">
                        <p>{{ __('En envoyant cette demande, vous acceptez que l’équipe AutoSûr vous recontacte pour confirmer le créneau et la prise en charge.') }}</p>
                        <button type="submit" class="ud-main-btn ud-base-btn">
                            {{ __('Envoyer ma demande') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</section>
@endsection
