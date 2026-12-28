@extends('layouts.admin')

@section('header', $client->name)
@section('inline-feedback', '1')

@section('breadcrumb')
    <x-breadcrumb :home-url="route('commercial.dashboard')" :items="[
        ['label' => __('commercial.dashboard'), 'url' => route('commercial.clients.index')],
        ['label' => $client->name],
    ]" />
@endsection

@section('page-actions')
    <a class="btn btn-outline-secondary" href="{{ route('commercial.clients.index') }}">
        <i class="bi bi-arrow-left" aria-hidden="true"></i> {{ __('commercial.back_to_clients') }}
    </a>
@endsection

@section('content')
    @if (session('success'))
        <x-ui.flash :message="session('success')" />
    @endif
    @if (session('warning'))
        <x-ui.flash type="warning" :message="session('warning')" />
    @endif

    <div class="row g-3 pb-4">
        <div class="col-lg-7">
            <section class="card admin-form-card" aria-labelledby="commercial-contact-title">
                <header class="card-header">
                    <h2 class="mb-0" id="commercial-contact-title">{{ __('commercial.contact_details') }}</h2>
                </header>
                <div class="card-body">
                    <dl class="row g-3 mb-0">
                        <div class="col-sm-6">
                            <dt class="admin-record-meta">{{ __('E-mail') }}</dt>
                            <dd class="mb-0 text-break">{{ $client->email ?? __('Non renseigné') }}</dd>
                        </div>
                        <div class="col-sm-6">
                            <dt class="admin-record-meta">{{ __('Téléphone') }}</dt>
                            <dd class="mb-0 text-break">{{ $client->phone ?: __('Non renseigné') }}</dd>
                        </div>
                        @foreach ([__('Ville') => $client->client?->ville, __('Adresse') => $client->client?->adresse] as $label => $value)
                            @if (filled($value))
                                <div class="col-sm-6">
                                    <dt class="admin-record-meta">{{ $label }}</dt>
                                    <dd class="mb-0 text-break">{{ $value }}</dd>
                                </div>
                            @endif
                        @endforeach
                    </dl>
                </div>
            </section>
        </div>
        <div class="col-lg-5">
            <section class="card admin-form-card" aria-labelledby="commercial-registration-title">
                <header class="card-header">
                    <h2 class="mb-0" id="commercial-registration-title">{{ __('commercial.registration_details') }}</h2>
                </header>
                <dl class="card-body d-grid gap-2 mb-0">
                    <div>
                        <dt class="admin-record-meta">{{ __('commercial.progress') }}</dt>
                        <dd class="mb-0">@include('commercial.client-progress')</dd>
                    </div>
                    <div>
                        <dt class="admin-record-meta">{{ __('commercial.registered_at') }}</dt>
                        @php($registeredAt = $attribution->registered_at->tz(config('libertas.timezone_display')))
                        <dd class="mb-0"><time datetime="{{ $registeredAt->toDateString() }}">{{ $registeredAt->format('d/m/Y') }}</time></dd>
                    </div>
                    <div>
                        <dt class="admin-record-meta">{{ __('commercial.source') }}</dt>
                        <dd class="mb-0">{{ __('commercial.sources.'.$attribution->source) }}</dd>
                    </div>
                </dl>
            </section>
        </div>
    </div>

    @if ($submission)
        <div class="col-lg-7 pb-4">
            @include('commercial.submissions.vehicle-details')
        </div>
    @endif
@endsection
