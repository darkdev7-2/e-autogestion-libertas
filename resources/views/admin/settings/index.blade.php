@extends('layouts.admin')

@section('title', __('Paramètres'))
@section('header', __('Paramètres'))

@section('breadcrumb')
    <x-breadcrumb :items="[
        ['label' => __('Paramètres'), 'url' => $focusSection === 'overview' ? null : route('admin.settings.index')],
        ...($focusSection === 'overview' ? [] : [['label' => __('admin_settings.sections.'.$focusSection)]]),
    ]" />
@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/admin-settings.css') }}?v={{ filemtime(public_path('assets/css/admin-settings.css')) }}">
@endpush

@section('content')
    @php
        $icons = [
            'overview' => 'grid',
            'payments' => 'credit-card',
            'subscriptions' => 'layers',
            'notifications' => 'bell',
            'application' => 'window',
            'seo' => 'search',
            'storage' => 'hdd-stack',
            'execution' => 'cpu',
            'maintenance' => 'tools',
            'warnings' => 'exclamation-triangle',
        ];
        $warningCount = count($settings['warnings']);
        $payment = $settings['payments'];
        $paymentEnvironment = __('admin_settings.environment_'.$payment['fedapay_environment']);
        $paymentBadge = !$payment['fedapay_ready']
            ? ['warning', __('admin_settings.not_ready')]
            : ($payment['fedapay_enabled'] ? ['active', __('admin_settings.payment_on')] : ['secondary', __('admin_settings.payment_off')]);
        $sectionView = in_array($focusSection, ['application', 'storage', 'execution'], true) ? 'hosting' : $focusSection;
    @endphp

    <div class="settings-workspace">
        <nav class="admin-card settings-menu" aria-label="{{ __('admin_settings.navigation') }}">
            @foreach ($sectionOptions as $section)
                <a href="{{ route('admin.settings.index', $section === 'overview' ? [] : ['section' => $section]) }}"
                   @if ($focusSection === $section) aria-current="page" @endif>
                    <i class="bi bi-{{ $icons[$section] }}" aria-hidden="true"></i>
                    <span>{{ __('admin_settings.sections.'.$section) }}</span>
                    @if ($section === 'warnings' && $warningCount)
                        <span class="settings-alert-count">{{ $warningCount }}</span>
                    @endif
                </a>
            @endforeach
        </nav>

        <div class="settings-content">
            @if ($focusSection === 'overview')
                @include('admin.settings.sections.overview')
            @else
                <section id="{{ $focusSection }}" class="admin-card settings-panel" aria-labelledby="settings-section-title">
                    <div class="admin-record-summary settings-panel-heading">
                        <span class="admin-record-icon"><i class="bi bi-{{ $icons[$focusSection] }}" aria-hidden="true"></i></span>
                        <h2 id="settings-section-title">{{ __('admin_settings.sections.'.$focusSection) }}</h2>
                    </div>
                    @include('admin.settings.sections.'.$sectionView)
                </section>
            @endif
        </div>
    </div>
@endsection
