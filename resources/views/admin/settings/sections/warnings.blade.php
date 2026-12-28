<div class="settings-panel-body">
    @if ($warningCount)
        <ul class="settings-warnings mb-0">
            @foreach ($settings['warnings'] as $warning)
                <li>
                    <i class="bi bi-exclamation-circle" aria-hidden="true"></i>
                    <span>{{ $warning }}</span>
                </li>
            @endforeach
        </ul>
    @else
        <p class="mb-0">
            <i class="bi bi-check-circle text-success me-1" aria-hidden="true"></i>
            {{ trans_choice('admin_settings.warnings_count', 0) }}
        </p>
    @endif
</div>
