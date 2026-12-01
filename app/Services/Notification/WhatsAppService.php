<?php

namespace App\Services\Notification;

use App\Interfaces\WhatsAppServiceInterface;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\Models\Setting;

class WhatsAppService implements WhatsAppServiceInterface
{
    protected mixed $phoneId;
    protected mixed $token;
    protected mixed $version;

    public function __construct()
    {
        $this->phoneId = Setting::get('notification.whatsapp.phone_id');
        $this->token = Setting::get('notification.whatsapp.token');
        $this->version = 'v17.0';
    }

    public function send(string $to, string $message): bool
    {
        if (empty($this->phoneId) || empty($this->token)) {
            Log::warning("Meta WhatsApp credentials missing. Message simulated to {$to}: {$message}");
            return true;
        }

        try {
            $url = "https://graph.facebook.com/{$this->version}/{$this->phoneId}/messages";

            $response = Http::withToken($this->token)
                ->post($url, [
                    'messaging_product' => 'whatsapp',
                    'to' => $to,
                    'type' => 'text',
                    'text' => [
                        'body' => $message
                    ]
                ]);

            if ($response->successful()) {
                Log::info("WhatsApp sent to {$to} via Meta API.");
                return true;
            } else {
                Log::error("Meta WhatsApp failed.", ['response' => $response->body()]);
                return false;
            }
        } catch (\Exception $e) {
            Log::error("Meta WhatsApp Exception: " . $e->getMessage());
            return false;
        }
    }
}
