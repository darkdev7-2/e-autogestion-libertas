@props(['type'])

@php
    $normalized = \Illuminate\Support\Str::of((string) $type)
        ->lower()
        ->ascii()
        ->replace(['-', ' '], '_')
        ->toString();

    $label = match ($normalized) {
        'immatriculation' => __('Immatriculation'),
        'visite_technique' => __('Visite technique'),
        'assurance' => __('Assurance'),
        'tvm' => __('TVM'),
        'autre' => __('Autre besoin'),
        default => \Illuminate\Support\Str::of((string) $type)->replace('_', ' ')->title()->toString(),
    };
@endphp

<span {{ $attributes->merge(['class' => 'autosur-request-type']) }}>{{ $label }}</span>
