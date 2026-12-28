@extends('layouts.admin')

@section('uses-edit-dialog', 'yes')
@section('title', __('nearby.admin_title'))
@section('header', __('nearby.admin_title'))

@section('page-actions')
    <a class="btn btn-outline-secondary" href="{{ route('public.nearby.index') }}">
        {{ __('nearby.view_directory') }}
    </a>
    <a class="btn btn-primary" href="{{ route('admin.service-locations.create') }}">
        <i class="bi bi-plus-lg" aria-hidden="true"></i> {{ __('nearby.add') }}
    </a>
@endsection

@section('content')
    @if (session('success'))
        <x-ui.flash class="mb-3" type="success" :message="session('success')" />
    @endif

    @if ($locations->isEmpty())
        <p class="card content-card p-4 text-muted">{{ __('nearby.admin_empty') }}</p>
    @else
        <x-admin.table-panel :label="__('nearby.admin_title')" :paginator="$locations">
            <table class="table admin-table align-middle mb-0">
                <thead>
                    <tr>
                        <th scope="col">{{ __('nearby.name') }}</th>
                        <th scope="col">{{ __('nearby.zone') }}</th>
                        <th scope="col">{{ __('nearby.service') }}</th>
                        <th scope="col">{{ __('Publication') }}</th>
                        <th scope="col" class="text-end">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($locations as $location)
                        <tr>
                            <th scope="row">{{ $location->name }}</th>
                            <td data-label="{{ __('nearby.zone') }}">
                                {{ implode(' · ', array_filter([$location->commune, $location->neighborhood])) }}
                            </td>
                            <td data-label="{{ __('nearby.service') }}">
                                @foreach ($location->offerings->groupBy('service') as $service => $offerings)
                                    <div>
                                        <span class="fw-semibold">{{ __("nearby.services.$service") }}</span>
                                        <span class="d-block small text-muted">{{ $offerings->map(fn ($offering) => \App\Models\Vehicle::typeLabel($offering->vehicle_type))->implode(', ') }}</span>
                                    </div>
                                @endforeach
                            </td>
                            <td data-label="{{ __('Publication') }}">
                                <span @class(['badge', 'text-bg-success' => $location->is_published, 'text-bg-light border' => ! $location->is_published])>
                                    {{ $location->is_published ? __('Publié') : __('Masqué') }}
                                </span>
                            </td>
                            <td data-label="{{ __('Actions') }}" class="text-end">
                                <div class="admin-cell-actions">
                                    <a class="btn btn-sm btn-outline-primary" href="{{ route('admin.service-locations.edit', $location) }}"
                                       data-admin-edit aria-haspopup="dialog" aria-label="{{ __('Modifier :name', ['name' => $location->name]) }}">
                                        {{ __('Modifier') }}
                                    </a>
                                    <details>
                                        <summary class="btn btn-sm btn-outline-danger">{{ __('Supprimer') }}</summary>
                                        <form class="mt-2" method="POST" action="{{ route('admin.service-locations.destroy', $location) }}">
                                            @csrf
                                            @method('DELETE')
                                            <p class="small mb-2">{{ __('nearby.confirm_delete', ['name' => $location->name]) }}</p>
                                            <button type="submit" class="btn btn-sm btn-danger">{{ __('Confirmer la suppression') }}</button>
                                        </form>
                                    </details>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </x-admin.table-panel>
    @endif
@endsection
