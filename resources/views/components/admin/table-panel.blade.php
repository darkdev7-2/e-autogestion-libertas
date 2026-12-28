@props(['label', 'paginator' => null])

<div {{ $attributes->class(['admin-card']) }}>
    {{ $filters ?? '' }}

    <div class="admin-table-region" role="region" aria-label="{{ $label }}">
        {{ $slot }}
    </div>

    @if ($paginator?->hasPages())
        <div class="admin-table-pagination">
            {{ $paginator->links('pagination::bootstrap-5') }}
        </div>
    @endif
</div>
