@extends('layouts.admin')

@php
    $entry = $publicServiceRequest;
    $reference = $entry->referenceNumber();
    $title = __('Demande publique').' '.$reference;
    $converted = $entry->convertedServiceRequest;
    $statuses = [
        \App\Models\PublicServiceRequest::STATUS_NEW => ['primary', __('Nouveau')],
        \App\Models\PublicServiceRequest::STATUS_CONTACTED => ['info', __('Contacté')],
        \App\Models\PublicServiceRequest::STATUS_QUALIFIED => ['success', __('Qualifié')],
        \App\Models\PublicServiceRequest::STATUS_CONVERTED => ['secondary', __('Converti')],
        \App\Models\PublicServiceRequest::STATUS_CANCELLED => ['warning', __('Annulé')],
    ];
    [$statusStyle, $statusLabel] = $statuses[$entry->status] ?? ['secondary', __('Statut inconnu')];
    $isConverted = $entry->status === \App\Models\PublicServiceRequest::STATUS_CONVERTED;
    $pickup = match ($entry->pickup_mode) {
        \App\Models\PublicServiceRequest::PICKUP_DROPOFF => __('Dépôt'),
        \App\Models\PublicServiceRequest::PICKUP_AUTOSUR => __('Récupération AutoSûr'),
        \App\Models\PublicServiceRequest::PICKUP_CALLBACK => __('Rappel d’abord'),
        default => __('À confirmer'),
    };
    $slot = collect([$entry->requested_date?->format('d/m/Y'), $entry->requested_time?->format('H:i')])->filter()->implode(' · ');
    $vehicleName = implode(' · ', array_filter([
        \App\Models\Vehicle::typeLabel($entry->type_vehicule),
        trim($entry->vehicle_make.' '.$entry->vehicle_model),
    ]));
    $phoneLink = preg_replace('/[^\d+]/', '', $entry->phone ?? '');
@endphp

@section('title', $title)
@section('inline-feedback', 'yes')

@section('header')
    {{ __('Demande publique') }} <span class="text-nowrap">{{ $reference }}</span>
@endsection

@section('breadcrumb')
    <x-breadcrumb :items="[
        ['label' => __('Demandes publiques'), 'url' => route('admin.public-service-requests.index')],
        ['label' => $reference],
    ]" />
@endsection

@section('page-actions')
    <x-ui.badge :status="$statusStyle" :label="$statusLabel" />
@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/admin-request-record.css') }}?v={{ filemtime(public_path('assets/css/admin-request-record.css')) }}">
    <link rel="stylesheet" href="{{ asset('assets/css/admin-public-request.css') }}?v={{ filemtime(public_path('assets/css/admin-public-request.css')) }}">
@endpush

@section('content')
    <div class="request-record">
        @if (session('success'))
            <x-ui.flash class="mb-3" type="success" :message="session('success')" />
        @endif
        @if (session('error'))
            <x-ui.flash class="mb-3" type="error" :message="session('error')" />
        @endif

        <div class="public-request-top @if ($converted || auth()->user()->can('convert', $entry)) public-request-top-with-action @endif">
            <div class="admin-card public-request-overview">
                <section class="request-record-panel" aria-labelledby="public-request-contact">
                    <h2 id="public-request-contact">
                        <span class="admin-record-icon"><i class="bi bi-person" aria-hidden="true"></i></span>
                        {{ __('Coordonnées') }}
                    </h2>
                    <div class="d-grid gap-1">
                        <strong>{{ $entry->full_name }}</strong>
                        @if ($phoneLink)
                            <a href="tel:{{ $phoneLink }}">{{ $entry->phone }}</a>
                        @elseif ($entry->phone)
                            <span>{{ $entry->phone }}</span>
                        @endif
                        @if ($entry->email)
                            <a href="mailto:{{ $entry->email }}">{{ $entry->email }}</a>
                        @endif
                    </div>
                </section>

                <section class="request-record-panel" aria-labelledby="public-request-vehicle">
                    <h2 id="public-request-vehicle">
                        <span class="admin-record-icon"><i class="bi bi-car-front" aria-hidden="true"></i></span>
                        {{ __('Véhicule') }}
                    </h2>
                    <div class="d-grid gap-1">
                        <strong>{{ $entry->immatriculation ?: __('À préciser') }}</strong>
                        @if ($vehicleName !== '')
                            <span class="text-body-secondary">{{ $vehicleName }}</span>
                        @endif
                    </div>
                </section>
            </div>

            @if ($converted)
                <section class="admin-card request-record-panel" aria-labelledby="public-request-linked">
                    <h2 id="public-request-linked">
                        <span class="admin-record-icon"><i class="bi bi-link-45deg" aria-hidden="true"></i></span>
                        {{ __('Prestation liée') }}
                    </h2>
                    <p class="fw-semibold mb-2">{{ $converted->referenceNumber() }}</p>
                    <div class="request-record-buttons">
                        <a class="btn btn-primary" href="{{ route('admin.requests.show', $converted) }}">{{ __('Ouvrir la prestation') }}</a>
                        @if ($converted->hasPublicAccess())
                            <a class="btn btn-outline-secondary" href="{{ route('public.technical-visit.dossier.show', $converted->public_access_token) }}"
                               target="_blank" rel="noopener">
                                {{ __('Ouvrir le lien public') }}
                            </a>
                        @endif
                    </div>
                </section>
            @else
                @can('convert', $entry)
                    <section class="admin-card request-record-panel request-record-action" aria-labelledby="public-request-action">
                        <h2 id="public-request-action">
                            <span class="admin-record-icon"><i class="bi bi-arrow-right-square" aria-hidden="true"></i></span>
                            {{ __('Conversion') }}
                        </h2>
                        @include('admin.public-service-requests.conversion')
                    </section>
                @endcan
            @endif
        </div>

        <div class="public-request-body">
            <section class="admin-card request-record-panel" aria-labelledby="public-request-details">
                <h2 id="public-request-details">
                    <span class="admin-record-icon"><i class="bi bi-calendar-event" aria-hidden="true"></i></span>
                    {{ __('Détails de la demande') }}
                </h2>
                <dl class="request-record-facts public-request-facts">
                    <div>
                        <dt>{{ __('Créneau souhaité') }}</dt>
                        <dd>{{ $slot ?: __('À confirmer') }}</dd>
                    </div>
                    <div>
                        <dt>{{ __('Mode de prise en charge') }}</dt>
                        <dd>{{ $pickup }}</dd>
                    </div>
                    @if ($entry->pickup_address)
                        <div class="public-request-wide">
                            <dt>{{ __('Adresse de récupération') }}</dt>
                            <dd>{{ $entry->pickup_address }}</dd>
                        </div>
                    @endif
                    @if ($entry->notes)
                        <div class="public-request-wide">
                            <dt>{{ __('Note du demandeur') }}</dt>
                            <dd class="request-record-description">{{ $entry->notes }}</dd>
                        </div>
                    @endif
                </dl>
            </section>

            @if (auth()->user()->can('update', $entry) || filled($entry->admin_notes))
                <section class="admin-card request-record-panel" aria-labelledby="public-request-followup">
                    <h2 id="public-request-followup">
                        <span class="admin-record-icon"><i class="bi bi-pencil-square" aria-hidden="true"></i></span>
                        {{ __('Suivi interne') }}
                    </h2>
                    @can('update', $entry)
                        <form method="POST" action="{{ route('admin.public-service-requests.update', $entry) }}" class="request-record-form">
                            @csrf
                            @method('PATCH')
                            @if ($isConverted)
                                <input type="hidden" name="status" value="{{ $entry->status }}">
                            @else
                                <div>
                                    <label for="status" class="form-label">{{ __('Statut') }}</label>
                                    <select id="status" name="status" class="form-select @error('status') is-invalid @enderror">
                                        @foreach ($statuses as $value => [$style, $label])
                                            @continue($value === \App\Models\PublicServiceRequest::STATUS_CONVERTED)
                                            <option value="{{ $value }}" @selected(old('status', $entry->status) === $value)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            @endif
                            <x-input-error :messages="$errors->get('status')" />
                            <div>
                                <label for="admin_notes" class="form-label">{{ __('Note interne') }}</label>
                                <textarea id="admin_notes" name="admin_notes" rows="2" maxlength="3000"
                                          class="form-control @error('admin_notes') is-invalid @enderror">{{ old('admin_notes', $entry->admin_notes) }}</textarea>
                                <x-input-error :messages="$errors->get('admin_notes')" />
                            </div>
                            <div>
                                <button type="submit" class="btn btn-outline-primary">{{ __('Enregistrer le suivi') }}</button>
                            </div>
                        </form>
                    @else
                        <p class="request-record-description">{{ $entry->admin_notes }}</p>
                    @endcan
                </section>
            @endif
        </div>

        @can('delete', $entry)
            <details class="admin-card request-record-disclosure public-request-delete">
                <summary><i class="bi bi-trash" aria-hidden="true"></i>{{ __('Supprimer la demande') }}</summary>
                <div class="request-record-disclosure-body">
                    <div>
                        <x-admin.list-action
                            :action="route('admin.public-service-requests.destroy', $entry)"
                            :label="__('Supprimer la demande')"
                            :confirmation="__('Supprimer definitivement cette demande publique de la file de qualification ?')" />
                    </div>
                </div>
            </details>
        @endcan
    </div>
@endsection
