<?php

namespace App\Services\Notification;

use App\Interfaces\WhatsAppServiceInterface;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsAppService implements WhatsAppServiceInterface
{
    protected mixed $phoneId;
    protected mixed $token;
    protected mixed $version;

    public function __construct(MessagingConfiguration $configuration)
    {
        $profile = $configuration->whatsapp();
        $this->phoneId = $profile['whatsapp_phone_id'];
        $this->token = $profile['whatsapp_token'];
        $this->version = config('services.meta_whatsapp.api_version');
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
