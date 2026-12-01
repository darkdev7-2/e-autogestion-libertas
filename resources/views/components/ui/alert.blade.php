@props(['type' => 'info', 'title' => null])

@php
    $bsType = match($type) {
        'warning' => 'warning',
        'danger'  => 'danger',
        'success' => 'success',
        default   => 'info',
    };
    $icons = [
        'info'    => 'bi-info-circle-fill',
        'warning' => 'bi-exclamation-triangle-fill',
        'danger'  => 'bi-x-circle-fill',
        'success' => 'bi-check-circle-fill',
    ];
    $icon = $icons[$type] ?? $icons['info'];
@endphp

<div {{ $attributes->merge(['class' => "alert alert-{$bsType} d-flex gap-2"]) }} role="alert">
    <i class="bi {{ $icon }} flex-shrink-0 mt-1"></i>
    <div>
        @if($title)
            <strong class="d-block">{{ $title }}</strong>
        @endif
        {{ $slot }}
    </div>
</div>
