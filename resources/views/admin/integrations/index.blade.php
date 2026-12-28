@extends('layouts.admin')

@section('title', __('Intégrations & API'))
@section('header', __('Intégrations & API'))
@section('inline-feedback', 'yes')

@section('breadcrumb')
    <x-breadcrumb :items="[
        ['label' => __('Paramètres'), 'url' => route('admin.settings.index')],
        ['label' => __('Intégrations & API')],
    ]" />
@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/admin-integrations.css') }}?v={{ filemtime(public_path('assets/css/admin-integrations.css')) }}">
@endpush

@section('content')
    <div class="integrations-workspace">
        <nav class="integration-nav" aria-label="{{ __('Intégrations & API') }}">
            @foreach ([
                'payments' => ['credit-card', 'FedaPay'],
                'notifications' => ['chat-dots', __('admin_integrations.channels')],
                'storage' => ['hdd-stack', __('admin_integrations.hosting')],
            ] as $tab => [$icon, $label])
                <a href="{{ route('admin.integrations.index', ['section' => $tab]) }}"
                   @if ($activeTab === $tab) aria-current="page" @endif>
                    <i class="bi bi-{{ $icon }}" aria-hidden="true"></i>{{ $label }}
                </a>
            @endforeach
        </nav>

        @if (!session('tested_channel') && session('success'))
            <x-ui.flash class="mb-0" type="success" :message="session('success')" />
        @endif
        @if (!session('tested_channel') && session('error'))
            <x-ui.flash class="mb-0" type="error" :message="session('error')" />
        @endif

        @if ($activeTab === 'payments')
            @include('admin.integrations.fedapay')
        @elseif ($activeTab === 'notifications')
            @include('admin.integrations.messaging')
        @else
            <section class="admin-card integration-section" aria-labelledby="integration-hosting-title">
                <div class="admin-record-summary">
                    <span class="admin-record-icon"><i class="bi bi-hdd-stack" aria-hidden="true"></i></span>
                    <h2 id="integration-hosting-title">{{ __('admin_settings.hosting_settings') }}</h2>
                </div>
                <div class="integration-panel">
                    <p class="text-body-secondary">{{ __('admin_settings.hosting_storage_mail') }}</p>
                    <div class="d-flex flex-wrap gap-2">
                        <a class="btn btn-outline-primary" href="{{ route('admin.settings.index', ['section' => 'storage']) }}">
                            {{ __('admin_settings.sections.storage') }}
                        </a>
                        <a class="btn btn-outline-primary" href="{{ route('admin.settings.index', ['section' => 'execution']) }}">
                            {{ __('admin_settings.sections.execution') }}
                        </a>
                    </div>
                </div>
            </section>
        @endif
    </div>
@endsection
