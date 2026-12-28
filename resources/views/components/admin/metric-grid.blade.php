@props(['items'])

<dl {{ $attributes->class(['admin-metrics']) }}>
    @foreach ($items as [$label, $value, $icon])
        <div class="admin-card admin-metric">
            <dt>
                <span class="admin-record-icon" aria-hidden="true"><i class="bi bi-{{ $icon }}"></i></span>
                {{ $label }}
            </dt>
            <dd>{{ $value }}</dd>
        </div>
    @endforeach
</dl>
