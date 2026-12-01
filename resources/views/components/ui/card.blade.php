@props(['title' => null])

<div {{ $attributes->merge(['class' => 'card content-card']) }}>
    @if($title || isset($header))
        <div class="card-header d-flex justify-content-between align-items-center">
            @if($title)
                <h5 class="card-title mb-0 fw-bold">{{ $title }}</h5>
            @else
                {{ $header }}
            @endif
        </div>
    @endif

    <div class="card-body">
        {{ $slot }}
    </div>

    @if(isset($footer))
        <div class="card-footer bg-white border-top">
            {{ $footer }}
        </div>
    @endif
</div>
