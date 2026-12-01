@props([
    'title',
    'description' => null,
    'icon' => 'bi-inbox',
    'tone' => 'neutral',
])

@php
    $iconColor = match($tone) {
        'success' => 'text-success',
        'warning' => 'text-warning',
        'danger'  => 'text-danger',
        default   => 'text-muted',
    };
    $bgColor = match($tone) {
        'success' => 'bg-success bg-opacity-10',
        'warning' => 'bg-warning bg-opacity-10',
        'danger'  => 'bg-danger bg-opacity-10',
        default   => 'bg-light',
    };
@endphp

<div {{ $attributes->merge(['class' => 'text-center py-5']) }}>
    <div class="d-inline-flex align-items-center justify-content-center rounded-3 p-3 mb-3 {{ $bgColor }}" style="width:3.5rem;height:3.5rem;">
        <i class="bi {{ $icon }} fs-4 {{ $iconColor }}"></i>
    </div>
    <p class="fw-semibold text-secondary mb-0">{{ $title }}</p>
    @if($description)
        <p class="small text-muted mt-1 mb-0">{{ $description }}</p>
    @endif
    @if(trim((string) $slot) !== '')
        <div class="mt-3">
            {{ $slot }}
        </div>
    @endif
</div>
