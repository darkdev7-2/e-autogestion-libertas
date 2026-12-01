<?php

namespace App\Services;

use App\Models\Setting;

class SettingsService
{
    /**
     * @return array<string, mixed>
     */
    public function overview(): array
    {
        $defaultDisk = (string) config('filesystems.default');
        $protectedDisk = (string) config('libertas.protected_files_disk');
        $deploymentMode = (string) config('libertas.deployment_mode', 'standard');
        $isPleskHttpdocs = $deploymentMode === 'plesk_httpdocs';
        $recommendedQueue = $isPleskHttpdocs ? 'sync' : 'redis';
        $recommendedCache = $isPleskHttpdocs ? 'file' : 'redis';
        $recommendedSession = $isPleskHttpdocs ? 'file' : (string) config('session.driver');

        $storageReady = $this->isConfigured([
            config('filesystems.disks.s3.key'),
            config('filesystems.disks.s3.secret'),
            config('filesystems.disks.s3.region'),
            config('filesystems.disks.s3.bucket'),
        ]);

        $supportedProtectedDisks = ['local', 'public', 's3'];
        $protectedDiskSupported = in_array($protectedDisk, $supportedProtectedDisks, true);
        $protectedDiskReady = match ($protectedDisk) {
            's3' => $storageReady,
            'local', 'public' => true,
            default => false,
        };

        $sendGridReady = $this->isConfigured([
            config('services.sendgrid.api_key'),
            config('services.sendgrid.from_address'),
        ]);

        $twilioReady = $this->isConfigured([
            config('services.twilio.sid'),
            config('services.twilio.token'),
            config('services.twilio.from'),
        ]);

        $metaWhatsappReady = $this->isConfigured([
            config('services.meta_whatsapp.token'),
            config('services.meta_whatsapp.phone_id'),
        ]);

        $fedapayReady = $this->isConfigured([
            $this->settingOrConfig('payment.fedapay.secret_key', 'services.fedapay.secret_key'),
            $this->settingOrConfig('payment.fedapay.public_key', 'services.fedapay.public_key'),
        ]);

        $warnings = array_values(array_filter([
            !in_array($defaultDisk, $supportedProtectedDisks, true)
                ? __('Disque de fichiers par défaut non supporté.')
                : null,
            !$protectedDiskSupported
                ? __('Disque protégé des documents non supporté.')
                : null,
            $protectedDisk === 's3' && !$storageReady
                ? __('Configuration S3 incomplète.')
                : null,
            config('queue.default') !== $recommendedQueue
                ? ($isPleskHttpdocs
                    ? __('Connexion queue non configurée sur Sync pour le déploiement mutualisé.')
                    : __('Connexion queue non configurée sur Redis.'))
                : null,
            config('cache.default') !== $recommendedCache
                ? ($isPleskHttpdocs
                    ? __('Cache non configuré sur File pour le déploiement mutualisé.')
                    : __('Cache non configuré sur Redis.'))
                : null,
            $isPleskHttpdocs && config('session.driver') !== $recommendedSession
                ? __('Driver de session non configuré sur File pour le déploiement mutualisé.')
                : null,
            config('session.lifetime') > 30
                ? __('Durée de session supérieure à la recommandation de 30 minutes.')
                : null,
            !$sendGridReady
                ? __('SendGrid n\'est pas entièrement configuré.')
                : null,
            !$fedapayReady
                ? __('FedaPay n\'est pas entièrement configuré.')
                : null,
        ]));

        return [
            'application' => [
                'name' => config('app.name'),
                'environment' => config('app.env'),
                'debug' => (bool) config('app.debug'),
                'url' => config('app.url'),
                'timezone' => config('app.timezone'),
                'display_timezone' => config('libertas.timezone_display'),
                'locale' => config('app.locale'),
                'fallback_locale' => config('app.fallback_locale'),
                'available_locales' => config('app.available_locales', ['fr', 'en']),
                'maintenance_driver' => config('app.maintenance.driver'),
                'maintenance_active' => app()->isDownForMaintenance(),
                'deployment_mode' => $deploymentMode,
            ],
            'storage' => [
                'default_disk' => $defaultDisk,
                'protected_disk' => $protectedDisk,
                'signed_url_ttl_minutes' => (int) config('libertas.signed_url_ttl_minutes'),
                'max_upload_size_kb' => (int) config('libertas.max_upload_size_kb'),
                's3_ready' => $storageReady,
                'protected_disk_ready' => $protectedDiskReady,
                'public_disk_root' => (string) config('filesystems.disks.public.root'),
            ],
            'execution' => [
                'queue_connection' => config('queue.default'),
                'cache_store' => config('cache.default'),
                'session_driver' => config('session.driver'),
                'session_lifetime' => (int) config('session.lifetime'),
                'mail_mailer' => config('mail.default'),
            ],
            'notifications' => [
                'channels' => config('libertas.notification_channels', []),
                'sendgrid_ready' => $sendGridReady,
                'twilio_ready' => $twilioReady,
                'meta_whatsapp_ready' => $metaWhatsappReady,
            ],
            'payments' => [
                'fedapay_ready' => $fedapayReady,
                'fedapay_environment' => $this->normalizeFedapayEnvironment(
                    $this->settingOrConfig('payment.fedapay.mode', 'services.fedapay.environment', 'sandbox')
                ),
            ],
            'maintenance' => [
                'deployment_mode' => $deploymentMode,
                'public_disk_root' => (string) config('filesystems.disks.public.root'),
                'public_disk_requires_symlink' => !$isPleskHttpdocs,
                'scheduler_available' => !$isPleskHttpdocs,
                'recommended_queue' => $recommendedQueue,
                'recommended_cache' => $recommendedCache,
                'recommended_session' => $recommendedSession,
            ],
            'warnings' => $warnings,
        ];
    }

    /**
     * @param  array<int, mixed>  $values
     */
    private function isConfigured(array $values): bool
    {
        foreach ($values as $value) {
            if (!filled($value)) {
                return false;
            }
        }

        return true;
    }

    private function settingOrConfig(string $settingKey, string $configKey, mixed $default = null): mixed
    {
        return Setting::get($settingKey, config($configKey, $default));
    }

    private function normalizeFedapayEnvironment(mixed $value): string
    {
        return (string) $value === 'live' ? 'live' : 'sandbox';
    }
}
