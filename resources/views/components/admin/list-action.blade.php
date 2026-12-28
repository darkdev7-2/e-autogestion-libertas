@props([
    'action',
    'label',
    'confirmation',
    'method' => 'DELETE',
    'icon' => null,
    'variant' => 'outline-danger',
    'compact' => false,
])

<form method="POST" action="{{ $action }}" class="d-inline-block" onsubmit="return confirm(@js($confirmation));">
    @csrf
    @method($method)
    {{ $slot }}
    <button type="submit" title="{{ $label }}" aria-label="{{ $label }}"
            @class(['btn', 'btn-'.$variant, 'admin-icon-action' => $compact, 'btn-sm' => ! $compact])>
        @if ($icon)
            <i class="bi {{ $icon }}" aria-hidden="true"></i>
        @endif
        @unless ($compact)
            {{ $label }}
        @endunless
    </button>
</form>
