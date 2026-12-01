<?php

namespace App\Services\Notification;

use App\Interfaces\WhatsAppServiceInterface;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TwilioWhatsAppService implements WhatsAppServiceInterface
{
    protected mixed $sid;
    protected mixed $token;
    protected mixed $from;

    public function __construct()
    {
        $this->sid = config('services.twilio.sid');
        $this->token = config('services.twilio.token');
        $this->from = config('services.twilio.whatsapp_from'); // e.g., 'whatsapp:+14155238886'
    }

    public function send(string $to, string $message): bool
    {
        if (empty($this->sid) || empty($this->token)) {
            Log::warning("Twilio credentials missing. WhatsApp simulated to {$to}: {$message}");
            return true;
        }

        // Ensure 'to' number has 'whatsapp:' prefix if not present
        if (!str_starts_with($to, 'whatsapp:')) {
            $to = 'whatsapp:' . $to;
        }

        try {
            $url = "https://api.twilio.com/2010-04-01/Accounts/{$this->sid}/Messages.json";

            $response = Http::withBasicAuth($this->sid, $this->token)
                ->asForm()
                ->post($url, [
                    'From' => $this->from, // Must be 'whatsapp:+1415...'
                    'To' => $to,
                    'Body' => $message,
                ]);

            if ($response->successful()) {
                Log::info("WhatsApp sent to {$to} via Twilio.");
                return true;
            } else {
                Log::error("Twilio WhatsApp failed.", ['response' => $response->body()]);
                return false;
            }
        } catch (\Exception $e) {
            Log::error("Twilio WhatsApp Exception: " . $e->getMessage());
            return false;
        }
    }
}
