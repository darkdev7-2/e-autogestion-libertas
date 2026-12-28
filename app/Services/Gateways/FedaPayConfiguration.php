<?php

namespace App\Services\Gateways;

use App\Models\Setting;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FedaPayConfiguration
{
    public const ENVIRONMENTS = ['sandbox', 'live'];

    public const SECRET_INPUTS = ['fedapay_public_key', 'fedapay_secret_key', 'fedapay_webhook_secret'];

    private const KEY = 'payment.fedapay.configuration';

    private const FIELDS = ['public_key', 'secret_key', 'webhook_secret'];

    public function active(): array
    {
        $settings = $this->settings();
        $environment = $settings['environment'] ?? $this->environmentFromConfig();
        $profile = $this->resolveProfile($environment, $settings);
        $ready = $this->configured($profile);

        return [
            ...$profile,
            'environment' => $environment,
            'enabled' => $settings['enabled'] ?? $ready,
            'ready' => $ready,
        ];
    }

    public function credentials(string $environment): array
    {
        return $this->resolveProfile($environment, $this->settings());
    }

    public function overview(): array
    {
        $active = $this->active();
        $profiles = [];
        foreach (self::ENVIRONMENTS as $environment) {
            $profiles[$environment] = array_map(fn (string $value): bool => $value !== '', $this->credentials($environment));
        }

        return [
            'environment' => $active['environment'],
            'enabled' => $active['enabled'],
            'ready' => $active['ready'],
            'allows_checkout' => $this->allowsCheckout($active),
            'profiles' => $profiles,
        ];
    }

    public function allowsCheckout(array $profile): bool
    {
        return $profile['enabled'] && $profile['ready']
            && (! app()->isProduction() || $profile['environment'] === 'live');
    }

    public function update(string $environment, bool $enabled, #[\SensitiveParameter] array $values): void
    {
        if ($enabled && app()->isProduction() && $environment === 'sandbox') {
            throw ValidationException::withMessages([
                'fedapay_enabled' => __('L’activation des paiements en mode Test est réservée aux environnements de recette.'),
            ]);
        }

        DB::transaction(function () use ($environment, $enabled, $values): void {
            Setting::query()->insertOrIgnore([
                'key' => self::KEY, 'group' => 'payment', 'type' => 'encrypted', 'value' => null,
                'created_at' => now(), 'updated_at' => now(),
            ]);
            $setting = Setting::where('key', self::KEY)->lockForUpdate()->firstOrFail();
            $settings = $this->decrypt($setting->value);
            $settings['environment'] = $environment;
            $settings['enabled'] = $enabled;
            foreach (self::FIELDS as $field) {
                if (filled($values[$field] ?? null)) {
                    $settings['profiles'][$environment][$field] = $values[$field];
                }
            }

            if ($enabled && ! $this->configured($this->resolveProfile($environment, $settings))) {
                throw ValidationException::withMessages([
                    'fedapay_enabled' => __('Renseignez la clé secrète et le secret webhook de cet environnement avant d’activer FedaPay.'),
                ]);
            }

            $setting->update(['value' => Crypt::encryptString(json_encode($settings, JSON_THROW_ON_ERROR))]);
        }, 3);
    }

    private function settings(): array
    {
        return $this->decrypt(Setting::where('key', self::KEY)->value('value'));
    }

    private function decrypt(?string $value): array
    {
        return $value === null ? [] : json_decode(Crypt::decryptString($value), true, 512, JSON_THROW_ON_ERROR);
    }

    private function resolveProfile(string $environment, array $settings): array
    {
        $profile = [];
        foreach (self::FIELDS as $field) {
            $fallback = $environment === $this->environmentFromConfig() ? config('services.fedapay.'.$field) : '';
            $profile[$field] = (string) ($settings['profiles'][$environment][$field] ?? $fallback ?? '');
        }

        return $profile;
    }

    private function configured(array $profile): bool
    {
        return $profile['secret_key'] !== '' && $profile['webhook_secret'] !== '';
    }

    private function environmentFromConfig(): string
    {
        return config('services.fedapay.environment') === 'live' ? 'live' : 'sandbox';
    }
}
