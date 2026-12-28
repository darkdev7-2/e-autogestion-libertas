@extends('layouts.admin')

@php
    $editing = $serviceFee->exists;
    $title = $editing ? __('Modifier le tarif') : __('Ajouter un tarif');
    $types = [
        \App\Models\ServiceRequest::TYPE_IMMATRICULATION => __('Immatriculation'),
        \App\Models\ServiceRequest::TYPE_VISITE_TECHNIQUE => __('Visite technique'),
        \App\Models\ServiceRequest::TYPE_ASSURANCE => __('Assurance'),
        \App\Models\ServiceRequest::TYPE_TVM => __('TVM'),
        \App\Models\ServiceRequest::TYPE_AUTRE => __('Autre demande'),
    ];
@endphp

@section('title', $title)
@section('header', $title)

@section('breadcrumb')
    <x-breadcrumb :items="[
        ['label' => __('Coûts des prestations'), 'url' => route('admin.service-fees.index')],
        ['label' => $title],
    ]" />
@endsection

@section('content')
    <div class="row">
        <div class="col-xl-8">
            <form method="POST" class="card content-card" @if ($editing) data-admin-edit-form @endif
                  action="{{ $editing ? route('admin.service-fees.update', $serviceFee) : route('admin.service-fees.store') }}">
                @csrf
                @if ($editing)
                    @method('PATCH')
                @endif

                <div class="card-body d-grid gap-3">
                    <div>
                        <label for="label" class="form-label fw-semibold">{{ __('Nom de la prestation') }}</label>
                        <input id="label" name="label" type="text" value="{{ old('label', $serviceFee->label) }}"
                               required maxlength="160" class="form-control @error('label') is-invalid @enderror"
                               @error('label') aria-invalid="true" aria-describedby="label-error" @enderror>
                        <x-input-error id="label-error" :messages="$errors->get('label')" />
                    </div>

                    <div>
                        <label for="request_type" class="form-label fw-semibold">{{ __('Type de prestation') }}</label>
                        <select id="request_type" name="request_type" required aria-describedby="type-help @error('request_type') type-error @enderror"
                                class="form-select @error('request_type') is-invalid @enderror"
                                @error('request_type') aria-invalid="true" @enderror>
                            <option value="">{{ __('Choisissez un type') }}</option>
                            @foreach ($types as $value => $label)
                                <option value="{{ $value }}" @selected(old('request_type', $serviceFee->request_type) === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <div id="type-help" class="form-text">{{ __('Pour l’assurance, la prime est ajoutée lors du devis.') }}</div>
                        <x-input-error id="type-error" :messages="$errors->get('request_type')" />
                    </div>

                    <div>
                        <label for="fee" class="form-label fw-semibold">{{ __('Prix de la prestation (FCFA)') }}</label>
                        <input id="fee" name="fee" type="number" value="{{ old('fee', $serviceFee->fee) }}"
                               required min="1" step="1" max="{{ \App\Services\ServiceQuotePricing::MAX_TOTAL }}"
                               class="form-control @error('fee') is-invalid @enderror"
                               @error('fee') aria-invalid="true" aria-describedby="fee-error" @enderror>
                        <x-input-error id="fee-error" :messages="$errors->get('fee')" />
                    </div>

                    <div class="form-check">
                        <input type="hidden" name="is_published" value="0">
                        <input id="is_published" class="form-check-input @error('is_published') is-invalid @enderror"
                               name="is_published" type="checkbox" value="1" @checked(old('is_published', $serviceFee->is_published))
                               aria-describedby="publication-help @error('is_published') publication-error @enderror">
                        <label for="is_published" class="form-check-label fw-semibold">{{ __('Publier le tarif') }}</label>
                        <div id="publication-help" class="form-text">{{ __('Publie le tarif sur la page Tarifs et le rend disponible pour les nouveaux devis.') }}</div>
                        <x-input-error id="publication-error" :messages="$errors->get('is_published')" />
                    </div>
                </div>
                <div class="card-footer bg-white d-flex flex-wrap gap-2">
                    <button type="submit" class="btn btn-primary fw-semibold">{{ __('Enregistrer') }}</button>
                    <a href="{{ route('admin.service-fees.index') }}" class="btn btn-light border">{{ __('Annuler') }}</a>
                </div>
            </form>

            @if ($editing)
                <details class="border rounded-3 bg-white p-3 mt-3">
                    <summary class="text-danger fw-semibold">{{ __('Supprimer le tarif') }}</summary>
                    <form method="POST" action="{{ route('admin.service-fees.destroy', $serviceFee) }}" class="mt-3">
                        @csrf
                        @method('DELETE')
                        <p class="text-muted">{{ __('Ce tarif sera retiré du catalogue et des pages publiques.') }}</p>
                        <button type="submit" class="btn btn-outline-danger">{{ __('Confirmer la suppression') }}</button>
                    </form>
                </details>
            @endif
        </div>
    </div>
@endsection
