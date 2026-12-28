<div class="settings-panel-body">
    @if ($maintenanceResult = session('maintenance_result'))
        <x-ui.flash class="mb-3"
            :type="match ($maintenanceResult['status'] ?? null) {
                'success' => 'success',
                'warning' => 'warning',
                default => 'error',
            }"
            :title="__('admin_settings.maintenance_result')"
            :message="$maintenanceResult['message'] ?? __('Exécution terminée.')" />
    @endif

    @unless ($settings['maintenance']['scheduler_available'])
        <p>{{ __('admin_settings.manual_processing') }}</p>
    @endunless

    <div class="settings-maintenance-grid">
        @foreach ($maintenanceActions as $action => $card)
            @php
                $history = $card['history'];
                [$status, $label] = match ($history['status']) {
                    'success' => ['success', __('Succès')],
                    'warning' => ['warning', __('Avertissement')],
                    'failed' => ['failed', __('Échec')],
                    default => ['secondary', __('Jamais exécuté')],
                };
                $lastRun = $history['executed_at']
                    ? \Illuminate\Support\Carbon::parse($history['executed_at'])->timezone(config('libertas.timezone_display'))->format('d/m/Y H:i')
                    : null;
            @endphp
            <article class="settings-maintenance-card">
                <h3>{{ $card['label'] }}</h3>
                <p>{{ $card['description'] }}</p>
                <div class="settings-run-history">
                    <x-ui.badge :status="$status" :label="$label" />
                    @if ($lastRun)
                        <p>{{ __('Dernière exécution : :date', ['date' => $lastRun]) }} · {{ $history['triggered_by'] }}</p>
                        <p>{{ __('Éléments traités : :count', ['count' => $history['processed_count']]) }}</p>
                    @endif
                    @if ($history['message'])
                        <p>{{ $history['message'] }}</p>
                    @endif
                </div>
                <x-admin.list-action method="POST" variant="outline-primary"
                    :action="route('admin.settings.maintenance.run', ['action' => $action])"
                    :label="$card['button']" :confirmation="__('admin_settings.confirm_action')" />
            </article>
        @endforeach
    </div>

    <details class="settings-maintenance-details">
        <summary>{{ __('admin_settings.hosting_details') }}</summary>
        @include('admin.settings.sections.values', ['values' => [
            __('Mode de déploiement') => $settings['maintenance']['deployment_mode'],
            __('Racine du disque public') => $settings['maintenance']['public_disk_root'],
            __('File d’attente recommandée') => $settings['maintenance']['recommended_queue'],
            __('Cache recommandé') => $settings['maintenance']['recommended_cache'],
            __('Stockage de session recommandé') => $settings['maintenance']['recommended_session'],
            __('Lien symbolique de stockage requis') => $settings['maintenance']['public_disk_requires_symlink'] ? __('Oui') : __('Non'),
        ]])
    </details>
</div>
