<?php

namespace App\Services\Notification;

use App\Models\Setting;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

class MessagingConfiguration
{
    public const SECRET_INPUTS = ['twilio_token', 'whatsapp_token'];

    private const SMS = [
        'twilio_sid' => ['notification.sms.twilio_sid', 'services.twilio.sid'],
        'twilio_token' => ['notification.sms.twilio_token', 'services.twilio.token'],
        'twilio_from' => ['notification.sms.twilio_from', 'services.twilio.from'],
    ];

    private const WHATSAPP = [
        'whatsapp_phone_id' => ['notification.whatsapp.phone_id', 'services.meta_whatsapp.phone_id'],
        'whatsapp_token' => ['notification.whatsapp.token', 'services.meta_whatsapp.token'],
    ];

    public function sms(): array
    {
        return $this->resolve(self::SMS);
    }

    public function whatsapp(): array
    {
        return $this->resolve(self::WHATSAPP);
    }

    public static function ready(array $profile): bool
    {
        return ! in_array('', $profile, true);
    }

    public function overview(): array
    {
        $sms = $this->sms();
        $whatsapp = $this->whatsapp();

        return [
            'sms' => [
                'ready' => self::ready($sms),
                'has_token' => filled($sms['twilio_token']),
                'fields' => [
                    'twilio_sid' => $sms['twilio_sid'],
                    'twilio_from' => $sms['twilio_from'],
                ],
            ],
            'whatsapp' => [
                'ready' => self::ready($whatsapp),
                'has_token' => filled($whatsapp['whatsapp_token']),
                'fields' => [
                    'whatsapp_phone_id' => $whatsapp['whatsapp_phone_id'],
                ],
            ],
        ];
    }

    public function save(#[\SensitiveParameter] array $values): void
    {
        DB::transaction(function () use ($values): void {
            foreach (self::SMS + self::WHATSAPP as $input => [$key]) {
                if (! filled($values[$input] ?? null)) {
                    continue;
                }

                $encrypted = in_array($input, self::SECRET_INPUTS, true);
                Setting::set($key, $encrypted ? Crypt::encryptString($values[$input]) : $values[$input],
                    'notification', $encrypted ? 'encrypted' : 'string');
            }
        }, 3);
    }

    private function resolve(array $fields): array
    {
        $stored = Setting::query()->whereIn('key', array_column($fields, 0))->get(['key', 'value', 'type'])->keyBy('key');
        $profile = [];
        foreach ($fields as $input => [$key, $config]) {
            $setting = $stored->get($key);
            $value = $setting?->value;

            if ($setting?->type === 'encrypted' && $value !== null) {
                $value = Crypt::decryptString($value);
            }

            $profile[$input] = filled($value) ? (string) $value : trim((string) config($config));
        }

        return $profile;
    }
}
