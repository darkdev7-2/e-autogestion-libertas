@php
    $application = $settings['application'];
    $storage = $settings['storage'];
    $execution = $settings['execution'];

    $values = match ($focusSection) {
        'application' => [
            __('Nom de l’application') => $application['name'],
            __('URL de l’application') => $application['url'],
            __('Environnement') => $application['environment'],
            __('Mode de déploiement') => $application['deployment_mode'],
            __('Mode débogage') => $application['debug'] ? __('Activé') : __('Désactivé'),
            __('Fuseau horaire (stockage)') => $application['timezone'],
            __('Fuseau horaire (affichage)') => $application['display_timezone'],
            __('Langue principale') => $application['locale'],
            __('Langue de repli') => $application['fallback_locale'],
            __('Langues disponibles') => implode(', ', $application['available_locales']),
            __('Driver de maintenance') => $application['maintenance_driver'],
            __('Statut maintenance') => $application['maintenance_active'] ? __('Activé') : __('Désactivé'),
        ],
        'storage' => [
            __('Disque par défaut') => $storage['default_disk'],
            __('Disque protégé') => $storage['protected_disk'],
            __('Disponibilité du disque protégé') => __($storage['protected_disk_ready'] ? 'admin_settings.ready' : 'admin_settings.not_ready'),
            __('Configuration S3') => __($storage['s3_ready'] ? 'admin_settings.ready' : 'admin_settings.not_ready'),
            __('Durée des liens sécurisés') => $storage['signed_url_ttl_minutes'].' min',
            __('Taille maximale d’un fichier') => number_format($storage['max_upload_size_kb'], 0, '', ' ').' Ko',
            __('Racine du disque public') => $storage['public_disk_root'],
        ],
        'execution' => [
            __('File d’attente') => $execution['queue_connection'],
            __('Cache') => $execution['cache_store'],
            __('Stockage des sessions') => $execution['session_driver'],
            __('Durée de session') => $execution['session_lifetime'].' min',
            __('Transport des e-mails') => $execution['mail_mailer'],
        ],
    };
@endphp
<div class="settings-note">
    <h3>{{ __('admin_settings.hosting_settings') }}</h3>
    <p>{{ __($focusSection === 'execution' ? 'admin_settings.hosting_storage_mail' : 'admin_settings.hosting_help') }}</p>
</div>
@include('admin.settings.sections.values')
