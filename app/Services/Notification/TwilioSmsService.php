<?php

namespace App\Services\Notification;

use App\Interfaces\SmsServiceInterface;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\Models\Setting;

class TwilioSmsService implements SmsServiceInterface
{
    protected mixed $sid;
    protected mixed $token;
    protected mixed $from;

    public function __construct()
    {
        $this->sid = Setting::get('notification.sms.twilio_sid', config('services.twilio.sid'));
        $this->token = Setting::get('notification.sms.twilio_token', config('services.twilio.token'));
        $this->from = Setting::get('notification.sms.twilio_from', config('services.twilio.from'));
    }

    public function send(string $to, string $message): bool
    {
        if (empty($this->sid) || empty($this->token)) {
            Log::warning("Twilio credentials missing. SMS simulated to {$to}: {$message}");
            return true; // Simulate success in dev/missing config
        }

        try {
            $url = "https://api.twilio.com/2010-04-01/Accounts/{$this->sid}/Messages.json";

            $response = Http::withBasicAuth($this->sid, $this->token)
                ->asForm()
                ->post($url, [
                    'From' => $this->from,
                    'To' => $to,
                    'Body' => $message,
                ]);

            if ($response->successful()) {
                Log::info("SMS sent to {$to} via Twilio.");
                return true;
            } else {
                Log::error("Twilio SMS failed.", ['response' => $response->body()]);
                return false;
            }
        } catch (\Exception $e) {
            Log::error("Twilio SMS Exception: " . $e->getMessage());
            return false;
        }
    }
}
