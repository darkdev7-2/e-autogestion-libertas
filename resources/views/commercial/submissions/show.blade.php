@extends('layouts.admin')

@php
    $index = $review ? 'admin.commercials.submissions.index' : 'commercial.submissions.index';
    $listTitle = __($review ? 'commercial.review_submissions' : 'commercial.my_submissions');
@endphp

@section('header', $submission->fullName())
@section('page-summary', __('commercial.submission_details'))
@section('inline-feedback', '1')

@section('breadcrumb')
    <x-breadcrumb :home-url="$review ? null : route('commercial.dashboard')" :items="[
        ['label' => $listTitle, 'url' => route($index)], ['label' => $submission->fullName()],
    ]" />
@endsection

@section('content')
    @if (session('success'))
        <x-ui.flash :message="session('success')" />
    @endif
    @if (session('warning'))
        <x-ui.flash type="warning" :message="session('warning')" />
    @endif

    <div class="row g-3 pb-4">
        <div class="col-lg-7 d-grid align-content-start gap-3">
            <section class="card admin-form-card" aria-labelledby="submitted-contact-title">
                <header class="card-header">
                    <h2 class="mb-0" id="submitted-contact-title">{{ __('commercial.contact_details') }}</h2>
                </header>
                <div class="card-body">
                    <dl class="row g-3 mb-0">
                        @foreach ([__('E-mail') => $submission->email, __('Téléphone') => $submission->phone, __('Ville') => $submission->city, __('Adresse') => $submission->address] as $label => $value)
                            <div class="col-sm-6">
                                <dt class="admin-record-meta">{{ $label }}</dt>
                                <dd class="mb-0 text-break">{{ $value ?? __('Non renseigné') }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </div>
            </section>
            @include('commercial.submissions.vehicle-details')
        </div>
        <div class="col-lg-5">
            <section class="card admin-form-card" aria-labelledby="submitted-status-title">
                <header class="card-header">
                    <h2 class="mb-2" id="submitted-status-title">{{ __('commercial.registration_details') }}</h2>
                    @include('commercial.submissions.status')
                </header>
                @if ($review && ! $submission->approved_at)
                    <form method="POST" action="{{ route('admin.commercials.submissions.approve', $submission) }}">
                        @csrf
                        <div class="card-body">
                            <p class="small text-body-secondary">{{ __('commercial.sidebar_role') }} · <strong>{{ $submission->commercial->name }}</strong></p>
                            <p>{{ __('commercial.approval_help') }}</p>
                            <label for="approval-email" class="form-label fw-semibold">{{ __('client_phone.optional_email') }}</label>
                            <input type="email" name="email" id="approval-email" maxlength="255"
                                   value="{{ is_scalar(old('email', $submission->email)) ? old('email', $submission->email) : '' }}"
                                   @class(['form-control', 'is-invalid' => $errors->has('email')])
                                   @if ($errors->has('email')) aria-invalid="true" aria-describedby="approval-email-error" @endif>
                            @error('email')<div class="invalid-feedback" id="approval-email-error">{{ $message }}</div>@enderror
                            <x-input-error :messages="array_merge($errors->get('phone'), $errors->get('submission'))" />
                        </div>
                        <div class="card-footer bg-white">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-check2-circle" aria-hidden="true"></i> {{ __('commercial.approve_submission') }}
                            </button>
                        </div>
                    </form>
                @else
                    <div class="card-body">
                        <dl class="mb-3">
                            <dt class="admin-record-meta">{{ __('commercial.submitted_at') }}</dt>
                            <dd>{{ $submission->created_at->tz(config('libertas.timezone_display'))->format('d/m/Y') }}</dd>
                            @if ($submission->approved_at)
                                <dt class="admin-record-meta">{{ __('commercial.approved_at') }}</dt>
                                <dd>{{ $submission->approved_at->tz(config('libertas.timezone_display'))->format('d/m/Y') }}</dd>
                            @endif
                            @if ($review && $submission->reviewer)
                                <dt class="admin-record-meta">{{ __('commercial.approved_by') }}</dt>
                                <dd>{{ $submission->reviewer->name }}</dd>
                            @endif
                        </dl>
                        <div class="d-flex flex-wrap gap-2">
                            @if ($submission->client)
                                @if ($review)
                                    <a class="btn btn-outline-primary" href="{{ route('admin.clients.show', $submission->client) }}">{{ __('commercial.open_client') }}</a>
                                @elseif ($canViewClient)
                                    <a class="btn btn-outline-primary" href="{{ route('commercial.clients.show', $submission->client) }}">{{ __('commercial.open_client') }}</a>
                                @endif
                            @endif
                            @if ($review && $submission->vehicle)
                                <a class="btn btn-outline-secondary" href="{{ route('admin.vehicles.show', $submission->vehicle) }}">{{ __('commercial.open_vehicle') }}</a>
                            @endif
                        </div>
                    </div>
                @endif
            </section>
        </div>
    </div>
@endsection
