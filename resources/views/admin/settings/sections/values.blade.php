<dl class="settings-values">
    @foreach ($values as $label => $value)
        <div>
            <dt>{{ $label }}</dt>
            <dd>{{ filled($value) ? $value : '—' }}</dd>
        </div>
    @endforeach
</dl>
