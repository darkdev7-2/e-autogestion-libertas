@props([
    'type'    => 'success',
    'message',
    'title'   => null,
])

@php
    $bsType = match($type) {
        'error', 'danger' => 'danger',
        'warning'         => 'warning',
        default           => 'success',
    };
    $icons = [
        'success' => 'bi-check-circle-fill',
        'warning' => 'bi-exclamation-triangle-fill',
        'danger'  => 'bi-x-circle-fill',
    ];
    $icon = $icons[$bsType] ?? 'bi-info-circle-fill';
    $defaultTitle = match($type) {
        'error', 'danger' => __('Action impossible'),
        'warning'         => __('Attention'),
        default           => __('Action réussie'),
    };
    $flashTitle = $title ?? $defaultTitle;
@endphp

<div {{ $attributes->merge(['class' => "alert alert-{$bsType} d-flex gap-2"]) }} role="alert">
    <i class="bi {{ $icon }} flex-shrink-0 mt-1"></i>
    <div>
        <strong class="d-block">{{ $flashTitle }}</strong>
        <span>{{ $message }}</span>
    </div>
</div>
