@extends('layouts.public')

@section('title', __('Suivi de votre demande AutoSûr'))
@section('meta_description', __("Consultez l'avancement de votre demande de visite technique, retrouvez votre devis et payez en ligne sans créer de compte."))

@push('styles')
<style>
    .technical-visit-dossier-shell {
        padding: 5rem 0;
        background:
            radial-gradient(circle at top left, rgba(59, 130, 246, 0.08), transparent 26%),
            linear-gradient(180deg, #f7f9ff 0%, #ffffff 100%);
    }

    .technical-visit-dossier-grid {
        display: grid;
        gap: 1.5rem;
    }

    .technical-visit-dossier-card {
        border-radius: 1.5rem;
        border: 1px solid rgba(203, 213, 225, 0.75);
        background: rgba(255, 255, 255, 0.94);
        box-shadow: 0 20px 48px rgba(15, 23, 42, 0.06);
    }

    .technical-visit-dossier-hero {
        display: grid;
        gap: 1.25rem;
        padding: 2rem;
    }

    .technical-visit-dossier-hero h1 {
        margin: 0;
        font-size: clamp(2rem, 4vw, 3.3rem);
        line-height: 1;
        letter-spacing: -0.05em;
        color: var(--autosur-ink);
        text-wrap: balance;
    }

    .technical-visit-dossier-kicker {
        margin: 0;
        color: var(--autosur-blue);
        font-size: .82rem;
        font-weight: 800;
        letter-spacing: .09em;
        text-transform: uppercase;
    }

    .technical-visit-dossier-meta {
        display: flex;
        flex-wrap: wrap;
        gap: .75rem;
        align-items: center;
    }

    .technical-visit-dossier-pill {
        display: inline-flex;
        align-items: center;
        gap: .45rem;
        padding: .45rem .8rem;
        border-radius: 999px;
        border: 1px solid rgba(148, 163, 184, 0.4);
        background: rgba(248, 250, 252, 0.92);
        color: var(--autosur-ink-soft);
        font-size: .92rem;
        font-weight: 700;
    }

    .technical-visit-dossier-pill--primary {
        color: var(--autosur-blue);
        border-color: rgba(59, 130, 246, 0.18);
        background: rgba(59, 130, 246, 0.08);
    }

    .technical-visit-dossier-copy {
        margin: 0;
        max-width: 54rem;
        color: var(--autosur-muted);
        font-size: 1.02rem;
        line-height: 1.75;
    }

    .technical-visit-dossier-panels {
        display: grid;
        gap: 1.5rem;
    }

    .technical-visit-dossier-body {
        display: grid;
        gap: 1rem;
        padding: 1.75rem;
    }

    .technical-visit-dossier-section-title {
        margin: 0;
        color: var(--autosur-ink);
        font-size: 1.15rem;
        font-weight: 800;
    }

    .technical-visit-dossier-section-copy {
        margin: 0;
        color: var(--autosur-muted);
        line-height: 1.7;
    }

    .technical-visit-dossier-detail-grid {
        display: grid;
        gap: 1rem;
    }

    .technical-visit-dossier-detail {
        padding: 1rem 1.05rem;
        border-radius: 1rem;
        background: rgba(248, 250, 252, 0.9);
        border: 1px solid rgba(226, 232, 240, 0.95);
    }

    .technical-visit-dossier-detail__label {
        display: block;
        margin-bottom: .3rem;
        color: var(--autosur-muted);
        font-size: .78rem;
        font-weight: 800;
        letter-spacing: .05em;
        text-transform: uppercase;
    }

    .technical-visit-dossier-detail__value {
        color: var(--autosur-ink);
        font-size: 1rem;
        font-weight: 700;
        line-height: 1.55;
    }

    .technical-visit-dossier-action {
        display: grid;
        gap: 1rem;
        padding: 1.75rem;
    }

    .technical-visit-dossier-amount {
        font-size: clamp(2rem, 4vw, 2.8rem);
        line-height: 1;
        letter-spacing: -0.05em;
        font-weight: 800;
        color: var(--autosur-ink);
    }

    .technical-visit-dossier-note {
        padding: 1rem 1.05rem;
        border-radius: 1rem;
        background: rgba(59, 130, 246, 0.06);
        border: 1px solid rgba(59, 130, 246, 0.1);
        color: var(--autosur-muted);
        line-height: 1.65;
    }

    @media (min-width: 992px) {
        .technical-visit-dossier-grid {
            grid-template-columns: minmax(0, 1.15fr) minmax(0, .85fr);
            align-items: start;
        }

        .technical-visit-dossier-detail-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .technical-visit-dossier-detail--full {
            grid-column: 1 / -1;
        }
    }
</style>
@endpush

@section('content')
@php
    $publicRequest = $serviceRequest->publicServiceRequest;
    $statusLabel = match ($serviceRequest->status) {
        \App\Models\ServiceRequest::STATUS_PENDING => __('En cours de confirmation'),
        \App\Models\ServiceRequest::STATUS_QUOTED => __('Devis prêt'),
        \App\Models\ServiceRequest::STATUS_IN_PROGRESS => __('Paiement confirmé'),
        \App\Models\ServiceRequest::STATUS_COMPLETED => __('Mission terminée'),
        default => __('Suivi en attente'),
    };

    $statusCopy = match ($serviceRequest->status) {
        \App\Models\ServiceRequest::STATUS_PENDING => __('Votre demande est bien reçue. L’équipe finalise encore la prise en charge et le chiffrage avant de vous faire avancer.'),
        \App\Models\ServiceRequest::STATUS_QUOTED => __('Le devis est disponible. Vous pouvez maintenant choisir le moyen de paiement qui vous convient pour ouvrir le traitement.'),
        \App\Models\ServiceRequest::STATUS_IN_PROGRESS => __('Le règlement est confirmé. AutoSûr peut maintenant faire avancer la visite technique selon l’organisation validée avec vous.'),
        \App\Models\ServiceRequest::STATUS_COMPLETED => __('La prestation est clôturée. Si vous avez encore besoin d’un appui, vous pouvez refaire une demande ponctuelle depuis le site.'),
        default => __('Le dossier reste visible ici tant que son traitement n’est pas terminé.'),
    };

    $pickupCopy = match ($publicRequest?->pickup_mode) {
        \App\Models\PublicServiceRequest::PICKUP_DROPOFF => __('Vous aviez indiqué que vous pouviez déposer le véhicule.'),
        \App\Models\PublicServiceRequest::PICKUP_AUTOSUR => __('Vous aviez demandé qu’AutoSûr récupère le véhicule.'),
        \App\Models\PublicServiceRequest::PICKUP_CALLBACK => __('Vous aviez demandé un rappel avant toute organisation.'),
        default => __('Mode de prise en charge à confirmer.'),
    };
@endphp

<section class="technical-visit-dossier-shell">
    <div class="container">
        @if(session('success'))
            <div class="alert alert-success rounded-4 border-0 shadow-sm mb-4">{{ session('success') }}</div>
        @endif

        @if(session('error'))
            <div class="alert alert-warning rounded-4 border-0 shadow-sm mb-4">{{ session('error') }}</div>
        @endif

        <div class="technical-visit-dossier-card technical-visit-dossier-hero mb-4">
            <p class="technical-visit-dossier-kicker">{{ __('Suivi public AutoSûr') }}</p>
            <div class="technical-visit-dossier-meta">
                <span class="technical-visit-dossier-pill technical-visit-dossier-pill--primary">{{ $statusLabel }}</span>
                <span class="technical-visit-dossier-pill">{{ __('Dossier :number', ['number' => $serviceRequest->referenceNumber()]) }}</span>
                @if($serviceRequest->vehicle?->immatriculation)
                    <span class="technical-visit-dossier-pill">{{ $serviceRequest->vehicle->immatriculation }}</span>
                @elseif($publicRequest?->immatriculation)
                    <span class="technical-visit-dossier-pill">{{ $publicRequest->immatriculation }}</span>
                @endif
            </div>
            <h1>{{ __('Votre demande de visite technique reste suivie ici') }}</h1>
            <p class="technical-visit-dossier-copy">{{ $statusCopy }}</p>
        </div>

        <div class="technical-visit-dossier-grid">
            <div class="technical-visit-dossier-panels">
                <div class="technical-visit-dossier-card technical-visit-dossier-body">
                    <h2 class="technical-visit-dossier-section-title">{{ __('Ce que nous suivons pour vous') }}</h2>
                    <p class="technical-visit-dossier-section-copy">{{ __('Retrouvez les informations utiles transmises au départ. Elles servent de base au pilotage du rendez-vous et de la prise en charge du véhicule.') }}</p>

                    <div class="technical-visit-dossier-detail-grid">
                        <div class="technical-visit-dossier-detail">
                            <span class="technical-visit-dossier-detail__label">{{ __('Demandeur') }}</span>
                            <div class="technical-visit-dossier-detail__value">{{ $serviceRequest->publicContactName() ?? __('Nom à confirmer') }}</div>
                        </div>

                        <div class="technical-visit-dossier-detail">
                            <span class="technical-visit-dossier-detail__label">{{ __('Téléphone') }}</span>
                            <div class="technical-visit-dossier-detail__value">{{ $serviceRequest->publicContactPhone() ?? __('Numéro à confirmer') }}</div>
                        </div>

                        <div class="technical-visit-dossier-detail">
                            <span class="technical-visit-dossier-detail__label">{{ __('Email') }}</span>
                            <div class="technical-visit-dossier-detail__value">{{ $serviceRequest->publicContactEmail() ?? __('Non renseigné') }}</div>
                        </div>

                        <div class="technical-visit-dossier-detail">
                            <span class="technical-visit-dossier-detail__label">{{ __('Créneau souhaité') }}</span>
                            <div class="technical-visit-dossier-detail__value">
                                {{ optional($publicRequest?->requested_date)->format('d/m/Y') ?? __('À confirmer') }}
                                @if($publicRequest?->requested_time)
                                    · {{ $publicRequest->requested_time->format('H:i') }}
                                @endif
                            </div>
                        </div>

                        <div class="technical-visit-dossier-detail technical-visit-dossier-detail--full">
                            <span class="technical-visit-dossier-detail__label">{{ __('Mode de prise en charge') }}</span>
                            <div class="technical-visit-dossier-detail__value">{{ $pickupCopy }}</div>
                        </div>

                        @if($publicRequest?->pickup_address)
                            <div class="technical-visit-dossier-detail technical-visit-dossier-detail--full">
                                <span class="technical-visit-dossier-detail__label">{{ __('Adresse de récupération') }}</span>
                                <div class="technical-visit-dossier-detail__value">{{ $publicRequest->pickup_address }}</div>
                            </div>
                        @endif

                        @if($serviceRequest->description)
                            <div class="technical-visit-dossier-detail technical-visit-dossier-detail--full">
                                <span class="technical-visit-dossier-detail__label">{{ __('Contexte suivi par l’équipe') }}</span>
                                <div class="technical-visit-dossier-detail__value">{!! nl2br(e($serviceRequest->description)) !!}</div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <div class="technical-visit-dossier-panels">
                <div class="technical-visit-dossier-card technical-visit-dossier-action">
                    <h2 class="technical-visit-dossier-section-title">{{ __('Prochaine étape') }}</h2>
                    <p class="technical-visit-dossier-section-copy">{{ __('Ce bloc vous montre ce qui peut être fait maintenant, sans ouvrir un espace client complet.') }}</p>

                    @if($serviceRequest->status === \App\Models\ServiceRequest::STATUS_QUOTED && $serviceRequest->amount !== null)
                        <div class="technical-visit-dossier-amount">{{ number_format((float) $serviceRequest->amount, 0, ',', ' ') }} FCFA</div>
                        <div class="technical-visit-dossier-note">{{ __('Le devis est prêt. Vous pouvez lancer le paiement FedaPay avec MTN Mobile Money, Moov Money ou carte bancaire.') }}</div>
                        <a href="{{ route('public.technical-visit.dossier.payment', $serviceRequest->public_access_token) }}" class="ud-main-btn">
                            {{ __('Payer ce devis') }}
                        </a>
                    @elseif($serviceRequest->status === \App\Models\ServiceRequest::STATUS_IN_PROGRESS)
                        <div class="technical-visit-dossier-note">{{ __('Le paiement est déjà confirmé. AutoSûr peut maintenant traiter la prestation et vous recontactera si une coordination reste nécessaire.') }}</div>
                    @elseif($serviceRequest->status === \App\Models\ServiceRequest::STATUS_COMPLETED)
                        <div class="technical-visit-dossier-note">{{ __('La prestation est terminée. Conservez ce lien si vous souhaitez relire le contexte ou le montrer à la personne concernée.') }}</div>
                    @else
                        <div class="technical-visit-dossier-note">{{ __('Rien n’est attendu de votre part pour l’instant. L’équipe prépare encore la suite du dossier avant de vous faire avancer.') }}</div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
