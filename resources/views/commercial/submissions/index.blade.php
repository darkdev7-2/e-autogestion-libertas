@extends('layouts.admin')

@php
    $title = __($review ? 'commercial.review_submissions' : 'commercial.my_submissions');
    $route = $review ? 'admin.commercials.submissions' : 'commercial.submissions';
@endphp

@section('header', $title)

@section('breadcrumb')
    <x-breadcrumb :home-url="$review ? null : route('commercial.dashboard')" :items="$review ? [
        ['label' => __('commercial.admin_title'), 'url' => route('admin.commercials.index')], ['label' => $title],
    ] : [['label' => $title]]" />
@endsection

@section('page-actions')
    @unless ($review)
        @can('registerReferredClient', \App\Models\User::class)
            <a class="btn btn-outline-secondary" href="{{ route('commercial.clients.import.create') }}">
                <i class="bi bi-upload" aria-hidden="true"></i> {{ __('client_import.title') }}
            </a>
            <a class="btn btn-primary" href="{{ route('commercial.clients.create') }}">
                <i class="bi bi-person-plus" aria-hidden="true"></i> {{ __('commercial.register_client') }}
            </a>
        @endcan
    @endunless
@endsection

@section('content')
    <x-admin.table-panel :label="$title" :paginator="$submissions" class="mb-4">
        <x-slot:filters>
            <nav class="admin-status-links" aria-label="{{ __('Statut') }}">
                @foreach (['pending', 'approved', 'all'] as $filter)
                    <a class="btn btn-sm {{ $filter === $status ? 'btn-primary' : 'btn-outline-secondary' }}"
                       href="{{ route($route.'.index', ['status' => $filter]) }}"
                       @if ($filter === $status) aria-current="page" @endif>{{ __('commercial.status_'.$filter) }}</a>
                @endforeach
            </nav>
        </x-slot:filters>

        @if ($submissions->isEmpty())
            <x-ui.empty-state class="py-4" :title="__('commercial.no_submissions')" icon="bi-clipboard-check" />
        @else
            <table class="table admin-table table-hover mb-0" aria-label="{{ $title }}">
                <thead>
                    <tr>
                        <th scope="col">{{ __('commercial.client') }}</th>
                        @if ($review)<th scope="col">{{ __('commercial.sidebar_role') }}</th>@endif
                        <th scope="col">{{ __('Véhicule') }}</th>
                        <th scope="col">{{ __('Statut') }}</th>
                        <th scope="col">{{ __('commercial.submitted_at') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($submissions as $submission)
                        <tr>
                            <th scope="row">
                                <a href="{{ route($route.'.show', $submission) }}" class="fw-semibold">{{ $submission->fullName() }}</a>
                            </th>
                            @if ($review)<td>{{ $submission->commercial->name }}</td>@endif
                            <td>
                                {{ __(\App\Models\CommercialClientSubmission::VEHICLE_TYPES[$submission->type_vehicule]) }}
                                <span class="admin-record-meta d-block">{{ $submission->immatriculation }}</span>
                            </td>
                            <td>@include('commercial.submissions.status')</td>
                            <td>{{ $submission->created_at->tz(config('libertas.timezone_display'))->format('d/m/Y') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </x-admin.table-panel>
@endsection
