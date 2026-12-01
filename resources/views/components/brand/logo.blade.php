@props([
    'variant' => 'horizontal',
    'alt' => 'AUTO SUR',
])

@php
    $src = match ($variant) {
        'icon' => asset('assets/brand/autosur-logo-icon.png'),
        'stacked' => asset('assets/brand/autosur-logo-stacked.png'),
        default => asset('assets/brand/autosur-logo-horizontal.png'),
    };
@endphp

<img src="{{ $src }}" alt="{{ $alt }}" {{ $attributes }}>
