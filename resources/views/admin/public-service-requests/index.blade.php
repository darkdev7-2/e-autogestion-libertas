@extends('layouts.admin')

@section('title', __('Demandes publiques'))
@section('header', __('Demandes publiques'))
@section('page-summary', trans_choice(':count demande|:count demandes', $summary['all'], ['count' => $summary['all']]))

@section('content')
@php
    $statusLabels = [
        \App\Models\PublicServiceRequest::STATUS_NEW => __('Nouveau'),
        \App\Models\PublicServiceRequest::STATUS_CONTACTED => __('Contacté'),
        \App\Models\PublicServiceRequest::STATUS_QUALIFIED => __('Qualifié'),
        \App\Models\PublicServiceRequest::STATUS_CONVERTED => __('Converti'),
        \App\Models\PublicServiceRequest::STATUS_CANCELLED => __('Annulé'),
    ];

    $pickupLabels = [
        \App\Models\PublicServiceRequest::PICKUP_DROPOFF => __('Dépôt'),
        \App\Models\PublicServiceRequest::PICKUP_AUTOSUR => __('Récupération AutoSûr'),
        \App\Models\PublicServiceRequest::PICKUP_CALLBACK => __('Rappel d’abord'),
    ];

    $statusBadgeClasses = [
        \App\Models\PublicServiceRequest::STATUS_NEW => 'autosur-status-badge autosur-status-badge--primary',
        \App\Models\PublicServiceRequest::STATUS_CONTACTED => 'autosur-status-badge autosur-status-badge--info',
        \App\Models\PublicServiceRequest::STATUS_QUALIFIED => 'autosur-status-badge autosur-status-badge--success',
        \App\Models\PublicServiceRequest::STATUS_CONVERTED => 'autosur-status-badge autosur-status-badge--secondary',
        \App\Models\PublicServiceRequest::STATUS_CANCELLED => 'autosur-status-badge autosur-status-badge--warning',
    ];
@endphp

@if(session('success'))
    <x-ui.flash class="mb-4" type="success" :message="session('success')" />
@endif

@if(session('error'))
    <x-ui.flash class="mb-4" type="error" :message="session('error')" />
@endif

<x-admin.metric-grid class="mb-4" :items="[
    [__('Nouvelles'), $summary[\App\Models\PublicServiceRequest::STATUS_NEW] ?? 0, 'inbox'],
    [__('Contactées'), $summary[\App\Models\PublicServiceRequest::STATUS_CONTACTED] ?? 0, 'telephone'],
    [__('Qualifiées'), $summary[\App\Models\PublicServiceRequest::STATUS_QUALIFIED] ?? 0, 'clipboard-check'],
    [__('Converties'), $summary[\App\Models\PublicServiceRequest::STATUS_CONVERTED] ?? 0, 'check2-circle'],
]" />

<div class="card content-card border-0 shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" action="{{ route('admin.public-service-requests.index') }}" class="row g-3 align-items-end">
            <div class="col-lg-6">
                <label for="search" class="form-label fw-semibold text-muted">{{ __('Recherche') }}</label>
                <input
                    type="text"
                    id="search"
                    name="search"
                    value="{{ $search }}"
                    class="form-control"
                    placeholder="{{ __('Nom, téléphone, email, immatriculation') }}"
                >
            </div>
            <div class="col-lg-3">
                <label for="status" class="form-label fw-semibold text-muted">{{ __('Statut') }}</label>
                <select id="status" name="status" class="form-select">
                    <option value="">{{ __('Tous les statuts') }}</option>
                    @foreach($statusLabels as $statusValue => $statusLabel)
                        <option value="{{ $statusValue }}" @selected($status === $statusValue)>{{ $statusLabel }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-lg-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary flex-fill fw-semibold">{{ __('Appliquer') }}</button>
                <a href="{{ route('admin.public-service-requests.index') }}" class="btn btn-light border flex-fill fw-semibold">{{ __('Réinitialiser') }}</a>
            </div>
        </form>
    </div>
</div>

<div class="card content-card table-card border-0 shadow-sm overflow-hidden">
    <div class="card-header autosur-section-head bg-white border-bottom-0 pt-4 px-4">
        <div>
            <h5 class="card-title mb-1 fw-bold">{{ __('File à qualifier') }}</h5>
        </div>
        <span class="badge text-bg-light border text-dark autosur-client-path-count">
            {{ trans_choice(':count ligne active|:count lignes actives', $requests->total(), ['count' => $requests->total()]) }}
        </span>
    </div>

    @if($requests->isEmpty())
        <div class="autosur-client-path-empty">
            <div class="autosur-client-path-empty__icon">
                <i class="bi bi-clipboard2-heart"></i>
            </div>
            <h3 class="h5 fw-bold text-dark mb-2">{{ __('Aucune demande publique pour le moment') }}</h3>
            <p class="autosur-client-path-empty__copy mb-0">{{ __('Les demandes de visite technique envoyées depuis le site public apparaîtront ici dès qu’un visiteur sollicitera l’équipe AutoSûr.') }}</p>
        </div>
    @else
        <div class="admin-table-region" role="region" aria-label="{{ __('Demandes publiques') }}">
            <table class="table admin-table table-hover align-middle autosur-request-table mb-0">
                <thead class="bg-light">
                    <tr>
                        <th class="ps-4 text-secondary fw-semibold">{{ __('Demandeur') }}</th>
                        <th class="text-secondary fw-semibold">{{ __('Véhicule') }}</th>
                        <th class="text-secondary fw-semibold">{{ __('Créneau souhaité') }}</th>
                        <th class="text-secondary fw-semibold">{{ __('Prise en charge') }}</th>
                        <th class="text-secondary fw-semibold">{{ __('Statut') }}</th>
                        <th class="text-secondary fw-semibold pe-4 text-end">{{ __('Action') }}</th>
                    </tr>
                </thead>
                <tbody class="border-top-0">
                    @foreach($requests as $publicRequest)
                        <tr>
                            <td class="ps-4">
                                <div class="autosur-request-table__title">{{ $publicRequest->referenceNumber() }} · {{ $publicRequest->full_name }}</div>
                                <span class="autosur-request-table__meta">
                                    {{ $publicRequest->phone }}
                                    @if($publicRequest->email)
                                        · {{ $publicRequest->email }}
                                    @endif
                                </span>
                            </td>
                            <td>
                                <div class="fw-semibold text-dark">{{ $publicRequest->immatriculation }}</div>
                                <div class="small text-muted">
                                    {{ implode(' · ', array_filter([
                                        \App\Models\Vehicle::typeLabel($publicRequest->type_vehicule),
                                        trim($publicRequest->vehicle_make.' '.$publicRequest->vehicle_model),
                                    ])) ?: __('À préciser') }}
                                </div>
                            </td>
                            <td>
                                <div class="fw-semibold text-dark">{{ optional($publicRequest->requested_date)->format('d/m/Y') }}</div>
                                <div class="small text-muted">{{ optional($publicRequest->requested_time)->format('H:i') }}</div>
                            </td>
                            <td>
                                <span class="autosur-request-next">{{ $pickupLabels[$publicRequest->pickup_mode] ?? __('À confirmer') }}</span>
                            </td>
                            <td>
                                <span class="{{ $statusBadgeClasses[$publicRequest->status] ?? 'autosur-status-badge autosur-status-badge--secondary' }}">
                                    {{ $statusLabels[$publicRequest->status] ?? $publicRequest->status }}
                                </span>
                                @if($publicRequest->convertedServiceRequest)
                                    <span class="autosur-request-next">{{ __('Convertie en prestation :number', ['number' => $publicRequest->convertedServiceRequest->referenceNumber()]) }}</span>
                                @endif
                            </td>
                            <td class="pe-4 text-end">
                                <div class="admin-cell-actions">
                                    <a href="{{ route('admin.public-service-requests.show', $publicRequest) }}" class="btn btn-sm btn-light border text-primary fw-semibold rounded-pill px-3">
                                        {{ __('Traiter') }}
                                    </a>
                                    @can('delete', $publicRequest)
                                        <x-admin.list-action :action="route('admin.public-service-requests.destroy', ['publicServiceRequest' => $publicRequest, 'from_list' => 1] + request()->only(['search', 'status', 'page']))"
                                            :label="__('Supprimer')"
                                            :confirmation="__('Supprimer definitivement cette demande publique de la file de qualification ?')" />
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

    @endif
    @if($requests->hasPages())
        <div class="card-footer bg-white">{{ $requests->links('pagination::bootstrap-5') }}</div>
    @endif
</div>
@endsection
