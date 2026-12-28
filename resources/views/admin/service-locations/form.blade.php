@extends('layouts.admin')

@php
    $editing = $location->exists;
    $title = __($editing ? 'nearby.edit' : 'nearby.add');
    $savedServices = $editing ? $location->offerings->groupBy('service')->map->pluck('vehicle_type')->toArray() : [];
    $selectedServices = session()->hasOldInput() ? (array) old('services', []) : $savedServices;
    $fields = [
        'name' => ['nearby.name', 'text', 140, true, 'col-12'],
        'commune' => ['nearby.commune', 'text', 100, true, 'col-sm-6'],
        'neighborhood' => ['nearby.neighborhood', 'text', 100, false, 'col-sm-6'],
        'address' => ['nearby.address', 'text', 240, true, 'col-12'],
        'phone' => ['Téléphone', 'tel', 32, true, 'col-sm-6'],
    ];
@endphp

@section('title', $title)
@section('header', $title)

@section('breadcrumb')
    <x-breadcrumb :items="[
        ['label' => __('nearby.admin_title'), 'url' => route('admin.service-locations.index')],
        ['label' => $title],
    ]" />
@endsection

@section('content')
    <form class="card content-card" method="POST" @if ($editing) data-admin-edit-form @endif
          action="{{ $editing ? route('admin.service-locations.update', $location) : route('admin.service-locations.store') }}">
        @csrf
        @if ($editing)
            @method('PATCH')
        @endif
        <div class="card-body d-grid gap-4">
            <div class="row g-3">
                @foreach ($fields as $field => [$label, $type, $length, $required, $width])
                    <div class="{{ $width }}">
                        <label class="form-label fw-semibold" for="{{ $field }}">{{ __($label) }}</label>
                        <input id="{{ $field }}" name="{{ $field }}" type="{{ $type }}" maxlength="{{ $length }}"
                               @if ($required) required @endif value="{{ old($field, $location->$field) }}"
                               class="form-control @error($field) is-invalid @enderror"
                               @error($field) aria-invalid="true" aria-describedby="{{ $field }}-error" @enderror>
                        <x-input-error :id="$field.'-error'" :messages="$errors->get($field)" />
                    </div>
                @endforeach
                <div class="col-sm-6">
                    <label class="form-label fw-semibold" for="opening_hours">{{ __('nearby.hours') }}</label>
                    <textarea id="opening_hours" name="opening_hours" maxlength="500" rows="2"
                              class="form-control @error('opening_hours') is-invalid @enderror"
                              @error('opening_hours') aria-invalid="true" aria-describedby="opening-hours-error" @enderror>{{ old('opening_hours', $location->opening_hours) }}</textarea>
                    <x-input-error id="opening-hours-error" :messages="$errors->get('opening_hours')" />
                </div>
            </div>

            <fieldset aria-describedby="services-help services-error">
                <legend class="h6 mb-1">{{ __('nearby.compatibility') }}</legend>
                <p class="form-text mt-0" id="services-help">{{ __('nearby.services_required') }}</p>
                <div class="row g-3">
                    @foreach (\App\Models\ServiceLocation::SERVICES as $service)
                        <div class="col-sm-6">
                            <fieldset class="border rounded-3 px-3 py-2 h-100">
                                <legend class="float-none w-auto px-1 fs-6 mb-0 fw-semibold">{{ __("nearby.services.$service") }}</legend>
                                <div class="d-flex flex-wrap gap-3">
                                    @foreach (\App\Models\Vehicle::TYPES as $type => $label)
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" id="service-{{ $service }}-{{ $type }}"
                                                   name="services[{{ $service }}][]" value="{{ $type }}"
                                                   @checked(in_array($type, (array) ($selectedServices[$service] ?? []), true))>
                                            <label class="form-check-label" for="service-{{ $service }}-{{ $type }}">{{ __($label) }}</label>
                                        </div>
                                    @endforeach
                                </div>
                            </fieldset>
                        </div>
                    @endforeach
                </div>
                <x-input-error id="services-error" :messages="array_merge($errors->get('services'), ...array_values($errors->get('services.*')))" />
            </fieldset>

            <fieldset aria-describedby="coordinates-help">
                <legend class="h6 mb-1">{{ __('nearby.coordinates') }}</legend>
                <p class="form-text mt-0" id="coordinates-help">{{ __('nearby.coordinates_help') }}</p>
                <div class="row g-3">
                    @foreach (['latitude' => 90, 'longitude' => 180] as $coordinate => $limit)
                        <div class="col-sm-6">
                            <label class="form-label fw-semibold" for="{{ $coordinate }}">{{ ucfirst($coordinate) }}</label>
                            <input id="{{ $coordinate }}" name="{{ $coordinate }}" type="number" step="any" inputmode="decimal"
                                   min="{{ -$limit }}" max="{{ $limit }}" value="{{ old($coordinate, $location->$coordinate) }}"
                                   class="form-control @error($coordinate) is-invalid @enderror"
                                   @error($coordinate) aria-invalid="true" aria-describedby="{{ $coordinate }}-error" @enderror>
                            <x-input-error :id="$coordinate.'-error'" :messages="$errors->get($coordinate)" />
                        </div>
                    @endforeach
                </div>
            </fieldset>
            <div class="form-check">
                <input type="hidden" name="is_published" value="0">
                <input id="is_published" name="is_published" class="form-check-input" type="checkbox"
                       value="1" @checked(old('is_published', $location->is_published))>
                <label class="form-check-label fw-semibold" for="is_published">{{ __('nearby.publish') }}</label>
                <x-input-error :messages="$errors->get('is_published')" />
            </div>
        </div>
        <div class="card-footer bg-white d-flex flex-wrap gap-2">
            <button class="btn btn-primary" type="submit">{{ __('Enregistrer') }}</button>
            <a class="btn btn-light border" href="{{ route('admin.service-locations.index') }}">{{ __('Annuler') }}</a>
        </div>
    </form>
@endsection
