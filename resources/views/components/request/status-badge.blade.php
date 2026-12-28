@props(['status', 'label' => null, 'noCharge' => false])

@php
    $normalized = \Illuminate\Support\Str::of((string) $status)
        ->lower()
        ->ascii()
        ->replace(['-', ' '], '_')
        ->toString();

    $config = match ($normalized) {
        'pending' => ['tone' => 'pending', 'label' => __('En attente de devis')],
        'quoted' => ['tone' => 'warning', 'label' => $noCharge ? __('Devis à confirmer') : __('Devis à payer')],
        'in_progress' => ['tone' => 'info', 'label' => __('En cours de traitement')],
        'completed' => ['tone' => 'success', 'label' => __('Terminée')],
        'cancelled' => ['tone' => 'secondary', 'label' => __('Annulée')],
        default => ['tone' => 'secondary', 'label' => \Illuminate\Support\Str::of((string) $status)->replace('_', ' ')->title()->toString()],
    };
@endphp

<x-ui.badge :status="$config['tone']" :label="$label ?? $config['label']" {{ $attributes }} />
