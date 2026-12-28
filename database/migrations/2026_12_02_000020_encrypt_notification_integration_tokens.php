<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const KEYS = ['notification.sms.twilio_token', 'notification.whatsapp.token'];

    public function up(): void
    {
        $this->transform(encrypt: true);
    }

    public function down(): void
    {
        $this->transform(encrypt: false);
    }

    private function transform(bool $encrypt): void
    {
        DB::transaction(function () use ($encrypt): void {
            $settings = DB::table('settings')->whereIn('key', self::KEYS)->whereNotNull('value')
                ->where('type', $encrypt ? '!=' : '=', 'encrypted')->lockForUpdate()->get();

            foreach ($settings as $setting) {
                DB::table('settings')->where('id', $setting->id)->update([
                    'value' => $encrypt ? Crypt::encryptString($setting->value) : Crypt::decryptString($setting->value),
                    'type' => $encrypt ? 'encrypted' : 'string',
                ]);
            }
        });

        foreach (self::KEYS as $key) {
            Cache::forget('setting.'.$key);
        }
    }
};
