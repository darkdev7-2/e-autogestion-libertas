@props(['items', 'labelledBy', 'active' => null])

<div {{ $attributes->class(['nav', 'admin-record-tabs']) }} role="tablist" aria-labelledby="{{ $labelledBy }}">
    @foreach ($items as $panel => [$label, $icon, $count])
        @php
            $selected = $panel === ($active ?? array_key_first($items));
        @endphp
        <button @class(['nav-link', 'active' => $selected]) id="{{ $panel }}-tab"
                data-bs-toggle="tab" data-bs-target="#{{ $panel }}" type="button" role="tab"
                aria-controls="{{ $panel }}" aria-selected="{{ $selected ? 'true' : 'false' }}"
                @unless ($selected) tabindex="-1" @endunless>
            <i class="bi bi-{{ $icon }}" aria-hidden="true"></i> {{ $label }}
            <span class="admin-record-tab-count">{{ $count }}</span>
        </button>
    @endforeach
</div>
