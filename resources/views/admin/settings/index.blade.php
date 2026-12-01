@extends('layouts.admin')

@section('header', __('Paramètres système'))

@section('breadcrumb')
    <x-breadcrumb :items="[['label' => __('Paramètres système')]]" />
@endsection

@section('content')
    @php
        $focus = $focusSection;

        $sections = [
            'application'   => ['label' => __('Paramètres application'),  'icon' => 'bi-window-stack', 'color' => 'text-bg-primary'],
            'storage'       => ['label' => __('Paramètres stockage'),      'icon' => 'bi-hdd-network', 'color' => 'text-bg-success'],
            'execution'     => ['label' => __('Paramètres exécution'),    'icon' => 'bi-cpu', 'color' => 'text-bg-info'],
            'notifications' => ['label' => __('Paramètres notifications'), 'icon' => 'bi-bell', 'color' => 'text-bg-warning'],
            'payments'      => ['label' => __('Paramètres paiement'),      'icon' => 'bi-credit-card', 'color' => 'text-bg-secondary'],
            'maintenance'   => ['label' => __('Exploitation mutualisée'),  'icon' => 'bi-tools', 'color' => 'text-bg-dark'],
            'warnings'      => ['label' => __('Avertissements'),           'icon' => 'bi-exclamation-triangle', 'color' => 'text-bg-danger'],
        ];

        $readyBadge = fn (bool $ok) => $ok
            ? ['text-bg-success', __('Configuré')]
            : ['text-bg-danger', __('Incomplet')];
    @endphp

    {{-- En-tête --}}
    <div class="mb-4">
        <h4 class="fw-bold mb-1">{{ __('Paramètres système') }}</h4>
        <p class="text-muted small mb-0">{{ __('Configuration en direct — aucune donnée sensible exposée.') }}</p>
    </div>

    @if(session('maintenance_result'))
        @php
            $maintenanceResult = session('maintenance_result');
            $maintenanceAlertClass = match ($maintenanceResult['status'] ?? null) {
                'success' => 'alert-success',
                'warning' => 'alert-warning',
                default => 'alert-danger',
            };
        @endphp
        <div class="alert {{ $maintenanceAlertClass }} d-flex align-items-start justify-content-between gap-3 shadow-sm">
            <div>
                <div class="fw-bold mb-1">{{ __('Dernière action manuelle') }}</div>
                <div class="mb-0">{{ $maintenanceResult['message'] ?? __('Exécution terminée.') }}</div>
            </div>
            <span class="badge text-bg-light text-dark">
                {{ __('Traité : :count', ['count' => $maintenanceResult['processed_count'] ?? 0]) }}
            </span>
        </div>
    @endif

    {{-- Navigation par section --}}
    <div class="card mb-4 shadow-sm">
        <div class="card-body p-2 d-flex flex-wrap gap-2">
            @foreach($sectionOptions as $section)
                @php $s = $sections[$section] ?? ['label' => \Illuminate\Support\Str::of($section)->replace('_', ' ')->title()->toString(), 'icon' => 'bi-gear', 'color' => 'text-bg-light']; @endphp
                <a href="{{ route('admin.settings.index', ['section' => $section]) }}#{{ $section }}"
                   class="btn btn-sm d-inline-flex align-items-center gap-1 px-3 py-2 rounded-3 {{ $focus === $section ? 'btn-primary fw-bold shadow-sm' : 'btn-light text-muted fw-semibold' }}">
                    <i class="bi {{ $s['icon'] }}"></i> {{ $s['label'] }}
                </a>
            @endforeach
        </div>
    </div>

    {{-- ============================================================
         APPLICATION
         ============================================================ --}}
    <div id="application" class="card mb-4 {{ $focus === 'application' ? 'border-primary shadow' : 'shadow-sm' }}">
        <div class="card-header bg-transparent border-bottom-0 pt-4 pb-0 d-flex align-items-center gap-3">
            <div class="d-flex align-items-center justify-content-center rounded-3 {{ $sections['application']['color'] }} bg-opacity-10" style="width: 2.5rem; height: 2.5rem;">
                <i class="bi {{ $sections['application']['icon'] }} fs-5 {{ str_replace('text-bg-', 'text-', $sections['application']['color']) }}"></i>
            </div>
            <h5 class="fw-bold mb-0">{{ __('Paramètres application') }}</h5>
        </div>
        <div class="card-body">
            <div class="row g-3">
                @foreach([
                    ['label' => __('Nom de l\'application'),      'value' => $settings['application']['name']],
                    ['label' => __('Environnement'),               'value' => $settings['application']['environment']],
                    ['label' => __('Mode débogage'),               'value' => $settings['application']['debug'] ? __('Activé') : __('Désactivé')],
                    ['label' => __('URL de l\'application'),       'value' => $settings['application']['url']],
                    ['label' => __('Fuseau horaire (stockage)'),   'value' => $settings['application']['timezone']],
                    ['label' => __('Fuseau horaire (affichage)'),  'value' => $settings['application']['display_timezone']],
                    ['label' => __('Locale principale'),           'value' => $settings['application']['locale']],
                    ['label' => __('Locale de repli'),             'value' => $settings['application']['fallback_locale']],
                    ['label' => __('Locales disponibles'),         'value' => implode(', ', $settings['application']['available_locales'])],
                    ['label' => __('Mode de déploiement'),         'value' => $settings['application']['deployment_mode']],
                    ['label' => __('Driver de maintenance'),       'value' => $settings['application']['maintenance_driver']],
                    ['label' => __('Statut maintenance'),          'value' => $settings['application']['maintenance_active'] ? __('Activé') : __('Désactivé')],
                ] as $row)
                    <div class="col-12 col-md-6 col-xl-4">
                        <div class="p-3 bg-light rounded-3 h-100">
                            <div class="small text-muted text-uppercase fw-bold mb-1" style="font-size: 0.7rem;">{{ $row['label'] }}</div>
                            <div class="fw-semibold text-dark text-break">{{ $row['value'] }}</div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    {{-- ============================================================
         STOCKAGE
         ============================================================ --}}
    <div id="storage" class="card mb-4 {{ $focus === 'storage' ? 'border-success shadow' : 'shadow-sm' }}">
        <div class="card-header bg-transparent border-bottom-0 pt-4 pb-0 d-flex align-items-center gap-3">
            <div class="d-flex align-items-center justify-content-center rounded-3 {{ $sections['storage']['color'] }} bg-opacity-10" style="width: 2.5rem; height: 2.5rem;">
                <i class="bi {{ $sections['storage']['icon'] }} fs-5 {{ str_replace('text-bg-', 'text-', $sections['storage']['color']) }}"></i>
            </div>
            <h5 class="fw-bold mb-0">{{ __('Paramètres stockage') }}</h5>
        </div>
        <div class="card-body">
            <div class="row g-3">
                @foreach([
                    ['label' => __('Disque par défaut'),    'value' => $settings['storage']['default_disk']],
                    ['label' => __('Disque protégé'),        'value' => $settings['storage']['protected_disk']],
                    ['label' => __('TTL URL signées'),       'value' => $settings['storage']['signed_url_ttl_minutes'] . ' min'],
                    ['label' => __('Taille max. d\'upload'), 'value' => $settings['storage']['max_upload_size_kb'] . ' Ko'],
                    ['label' => __('Racine disque public'),  'value' => $settings['storage']['public_disk_root']],
                ] as $row)
                    <div class="col-12 col-md-6 col-xl-3">
                        <div class="p-3 bg-light rounded-3 h-100">
                            <div class="small text-muted text-uppercase fw-bold mb-1" style="font-size: 0.7rem;">{{ $row['label'] }}</div>
                            <div class="fw-semibold text-dark">{{ $row['value'] }}</div>
                        </div>
                    </div>
                @endforeach

                {{-- Protected disk readiness --}}
                @php [$sCls, $sLabel] = $readyBadge($settings['storage']['protected_disk_ready']); @endphp
                <div class="col-12">
                    <div class="p-3 bg-light rounded-3 d-flex align-items-center justify-content-between">
                        <div class="small text-muted text-uppercase fw-bold" style="font-size: 0.7rem;">{{ __('Disponibilité du disque protégé') }}</div>
                        <span class="badge {{ $sCls }}">{{ $sLabel }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ============================================================
         EXÉCUTION
         ============================================================ --}}
    <div id="execution" class="card mb-4 {{ $focus === 'execution' ? 'border-info shadow' : 'shadow-sm' }}">
        <div class="card-header bg-transparent border-bottom-0 pt-4 pb-0 d-flex align-items-center gap-3">
            <div class="d-flex align-items-center justify-content-center rounded-3 {{ $sections['execution']['color'] }} bg-opacity-10" style="width: 2.5rem; height: 2.5rem;">
                <i class="bi {{ $sections['execution']['icon'] }} fs-5 {{ str_replace('text-bg-', 'text-', $sections['execution']['color']) }}"></i>
            </div>
            <h5 class="fw-bold mb-0">{{ __('Paramètres exécution') }}</h5>
        </div>
        <div class="card-body">
            <div class="row g-3">
                @foreach([
                    ['label' => __('Connexion queue'),  'value' => $settings['execution']['queue_connection']],
                    ['label' => __('Cache'),             'value' => $settings['execution']['cache_store']],
                    ['label' => __('Driver session'),    'value' => $settings['execution']['session_driver']],
                    ['label' => __('Durée de session'),  'value' => $settings['execution']['session_lifetime'] . ' min'],
                    ['label' => __('Mailer'),            'value' => $settings['execution']['mail_mailer']],
                ] as $row)
                    <div class="col-12 col-md-6 col-xl-4">
                        <div class="p-3 bg-light rounded-3 h-100">
                            <div class="small text-muted text-uppercase fw-bold mb-1" style="font-size: 0.7rem;">{{ $row['label'] }}</div>
                            <div class="fw-semibold text-dark">{{ $row['value'] }}</div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    {{-- ============================================================
         NOTIFICATIONS
         ============================================================ --}}
    <div id="notifications" class="card mb-4 {{ $focus === 'notifications' ? 'border-warning shadow' : 'shadow-sm' }}">
        <div class="card-header bg-transparent border-bottom-0 pt-4 pb-0 d-flex align-items-center gap-3">
            <div class="d-flex align-items-center justify-content-center rounded-3 {{ $sections['notifications']['color'] }} bg-opacity-10" style="width: 2.5rem; height: 2.5rem;">
                <i class="bi {{ $sections['notifications']['icon'] }} fs-5 {{ str_replace('text-bg-', 'text-', $sections['notifications']['color']) }}"></i>
            </div>
            <h5 class="fw-bold mb-0">{{ __('Paramètres notifications') }}</h5>
        </div>
        <div class="card-body">
            <div class="row g-3">
                {{-- Canaux configurés --}}
                <div class="col-12">
                    <div class="p-3 bg-light rounded-3">
                        <div class="small text-muted text-uppercase fw-bold mb-2" style="font-size: 0.7rem;">{{ __('Canaux configurés') }}</div>
                        <div class="d-flex flex-wrap gap-2">
                            @foreach($settings['notifications']['channels'] as $channel)
                                <span class="badge text-bg-primary text-uppercase">{{ $channel }}</span>
                            @endforeach
                        </div>
                    </div>
                </div>

                {{-- Disponibilité des providers --}}
                @foreach([
                    ['name' => 'SendGrid',      'key' => 'sendgrid_ready',       'icon' => 'bi-envelope'],
                    ['name' => 'Twilio SMS',    'key' => 'twilio_ready',          'icon' => 'bi-chat-dots'],
                    ['name' => 'Meta WhatsApp', 'key' => 'meta_whatsapp_ready',   'icon' => 'bi-whatsapp'],
                ] as $provider)
                    @php [$pCls, $pLabel] = $readyBadge($settings['notifications'][$provider['key']]); @endphp
                    <div class="col-12 col-md-4">
                        <div class="p-3 bg-light rounded-3 d-flex align-items-center justify-content-between h-100">
                            <div class="d-flex align-items-center gap-2">
                                <i class="bi {{ $provider['icon'] }} text-muted"></i>
                                <span class="fw-semibold text-dark">{{ $provider['name'] }}</span>
                            </div>
                            <span class="badge {{ $pCls }}">{{ $pLabel }}</span>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    {{-- ============================================================
         PAIEMENTS
         ============================================================ --}}
    <div id="payments" class="card mb-4 {{ $focus === 'payments' ? 'border-secondary shadow' : 'shadow-sm' }}">
        <div class="card-header bg-transparent border-bottom-0 pt-4 pb-0 d-flex align-items-center gap-3">
            <div class="d-flex align-items-center justify-content-center rounded-3 {{ $sections['payments']['color'] }} bg-opacity-10" style="width: 2.5rem; height: 2.5rem;">
                <i class="bi {{ $sections['payments']['icon'] }} fs-5 {{ str_replace('text-bg-', 'text-', $sections['payments']['color']) }}"></i>
            </div>
            <h5 class="fw-bold mb-0">{{ __('Paramètres de paiement') }}</h5>
        </div>
        <div class="card-body">
            <div class="row g-3">
                @php [$gCls, $gLabel] = $readyBadge($settings['payments']['fedapay_ready']); @endphp
                <div class="col-12 col-lg-7">
                    <div class="p-3 bg-light rounded-3 h-100">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3">
                            <div>
                                <span class="fw-bold text-dark d-block">FedaPay</span>
                                <span class="small text-muted">{{ __('Passerelle unique activée pour les abonnements et paiements client.') }}</span>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <span class="badge {{ $gCls }}">{{ $gLabel }}</span>
                                <span class="badge text-bg-warning text-uppercase">{{ $settings['payments']['fedapay_environment'] }}</span>
                            </div>
                        </div>
                        <div class="d-flex flex-wrap gap-2">
                            @foreach([__('MTN Mobile Money'), __('Moov Money'), __('Carte de crédit')] as $method)
                                <span class="badge text-bg-light border text-dark">{{ $method }}</span>
                            @endforeach
                        </div>
                    </div>
                </div>
                <div class="col-12 col-lg-5">
                    <div class="p-3 bg-light rounded-3 h-100">
                        <div class="small text-muted text-uppercase fw-bold mb-2" style="font-size: 0.7rem;">{{ __('Rappel opérationnel') }}</div>
                        <p class="mb-2 text-dark fw-semibold">{{ __('Le compte FedaPay marchand doit laisser actifs uniquement MTN, Moov et Visa/MasterCard.') }}</p>
                        <p class="mb-0 text-muted small">{{ __('Les anciens connecteurs ont été retirés des interfaces client et administration.') }}</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ============================================================
         EXPLOITATION MUTUALISÉE
         ============================================================ --}}
    <div id="maintenance" class="card mb-4 {{ $focus === 'maintenance' ? 'border-dark shadow' : 'shadow-sm' }}">
        <div class="card-header bg-transparent border-bottom-0 pt-4 pb-0 d-flex align-items-center gap-3">
            <div class="d-flex align-items-center justify-content-center rounded-3 {{ $sections['maintenance']['color'] }} bg-opacity-10" style="width: 2.5rem; height: 2.5rem;">
                <i class="bi {{ $sections['maintenance']['icon'] }} fs-5 {{ str_replace('text-bg-', 'text-', $sections['maintenance']['color']) }}"></i>
            </div>
            <div>
                <h5 class="fw-bold mb-0">{{ __('Exploitation mutualisée') }}</h5>
                <div class="small text-muted">{{ __('Fallback manuel pour Plesk sans terminal, cron ni worker.') }}</div>
            </div>
        </div>
        <div class="card-body">
            <div class="row g-3 mb-4">
                @foreach([
                    ['label' => __('Mode de déploiement'), 'value' => $settings['maintenance']['deployment_mode']],
                    ['label' => __('Racine disque public'), 'value' => $settings['maintenance']['public_disk_root']],
                    ['label' => __('Queue recommandée'), 'value' => $settings['maintenance']['recommended_queue']],
                    ['label' => __('Cache recommandé'), 'value' => $settings['maintenance']['recommended_cache']],
                    ['label' => __('Session recommandée'), 'value' => $settings['maintenance']['recommended_session']],
                    ['label' => __('Symlink storage requis'), 'value' => $settings['maintenance']['public_disk_requires_symlink'] ? __('Oui') : __('Non')],
                ] as $row)
                    <div class="col-12 col-md-6 col-xl-4">
                        <div class="p-3 bg-light rounded-3 h-100">
                            <div class="small text-muted text-uppercase fw-bold mb-1" style="font-size: 0.7rem;">{{ $row['label'] }}</div>
                            <div class="fw-semibold text-dark text-break">{{ $row['value'] }}</div>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="alert alert-info border-info-subtle d-flex align-items-start gap-3">
                <i class="bi bi-info-circle-fill fs-5 text-info-emphasis mt-1"></i>
                <div>
                    <div class="fw-bold mb-1">{{ __('Mode sans cron détecté') }}</div>
                    <div class="mb-0">{{ __('Utilisez ces actions pour déclencher manuellement les traitements critiques sur l’hébergement mutualisé.') }}</div>
                </div>
            </div>

            <div class="row g-3">
                @foreach($maintenanceActions as $action => $card)
                    @php
                        $history = $card['history'];
                        $statusClass = match ($history['status']) {
                            'success' => 'text-bg-success',
                            'warning' => 'text-bg-warning',
                            'failed' => 'text-bg-danger',
                            default => 'text-bg-secondary',
                        };
                        $statusLabel = match ($history['status']) {
                            'success' => __('Succès'),
                            'warning' => __('Avertissement'),
                            'failed' => __('Échec'),
                            default => __('Jamais exécuté'),
                        };
                    @endphp
                    <div class="col-12 col-xl-6">
                        <div class="border rounded-4 p-4 h-100 bg-light-subtle">
                            <div class="d-flex align-items-start justify-content-between gap-3 mb-3">
                                <div>
                                    <h6 class="fw-bold mb-1">{{ $card['label'] }}</h6>
                                    <p class="text-muted small mb-0">{{ $card['description'] }}</p>
                                </div>
                                <span class="badge {{ $statusClass }}">
                                    {{ $statusLabel }}
                                </span>
                            </div>

                            <div class="small text-muted d-flex flex-column gap-1 mb-3">
                                <span>{{ __('Dernière exécution : :date', ['date' => $history['executed_at'] ? \Illuminate\Support\Carbon::parse($history['executed_at'])->timezone(config('libertas.timezone_display'))->format('d/m/Y H:i') : __('Jamais')]) }}</span>
                                <span>{{ __('Déclenché par : :user', ['user' => $history['triggered_by'] ?? __('N/A')]) }}</span>
                                <span>{{ __('Éléments traités : :count', ['count' => $history['processed_count']]) }}</span>
                            </div>

                            @if($history['message'])
                                <div class="small text-body-secondary mb-3">{{ $history['message'] }}</div>
                            @endif

                            <form method="POST" action="{{ route('admin.settings.maintenance.run', ['action' => $action]) }}">
                                @csrf
                                <button type="submit" class="btn btn-dark">
                                    {{ $card['button'] }}
                                </button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    {{-- ============================================================
         AVERTISSEMENTS
         ============================================================ --}}
    <div id="warnings" class="card mb-4 {{ $focus === 'warnings' ? 'border-danger shadow' : 'shadow-sm' }}">
        <div class="card-header autosur-section-head bg-transparent border-bottom-0 pt-4 pb-0 d-flex align-items-center justify-content-between">
            <div class="d-flex align-items-center gap-3">
                <div class="d-flex align-items-center justify-content-center rounded-3 {{ $sections['warnings']['color'] }} bg-opacity-10" style="width: 2.5rem; height: 2.5rem;">
                    <i class="bi {{ $sections['warnings']['icon'] }} fs-5 {{ str_replace('text-bg-', 'text-', $sections['warnings']['color']) }}"></i>
                </div>
                <h5 class="fw-bold mb-0">{{ __('Avertissements opérationnels') }}</h5>
            </div>
            @if(count($settings['warnings']) > 0)
                <span class="badge text-bg-warning">
                    {{ count($settings['warnings']) === 1 ? __('1 alerte') : __(':count alertes', ['count' => count($settings['warnings'])]) }}
                </span>
            @endif
        </div>
        <div class="card-body">
            <div class="d-flex flex-column gap-3">
                @forelse($settings['warnings'] as $warning)
                    <div class="alert alert-warning d-flex align-items-start gap-3 mb-0 border-warning-subtle">
                        <i class="bi bi-exclamation-triangle-fill fs-5 mt-1 text-warning-emphasis"></i>
                        <div class="fw-medium text-warning-emphasis">{{ $warning }}</div>
                    </div>
                @empty
                    <div class="alert alert-success d-flex align-items-center gap-3 mb-0 border-success-subtle">
                        <i class="bi bi-check-circle-fill fs-5 text-success-emphasis"></i>
                        <div class="fw-medium text-success-emphasis">
                            {{ __('Aucun avertissement bloquant détecté sur la configuration actuelle.') }}
                        </div>
                    </div>
                @endforelse
            </div>
        </div>
    </div>

@endsection
