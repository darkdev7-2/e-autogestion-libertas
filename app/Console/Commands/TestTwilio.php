<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\NotificationService;

class TestTwilio extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:test-twilio {phone} {message} {--type=sms}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Test Twilio SMS/WhatsApp sending';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $phone = $this->argument('phone');
        $message = $this->argument('message');
        $type = $this->option('type');

        $this->info("Sending {$type} to {$phone}...");

        // Access protected methods via reflection for testing, or better yet, just make them public temporarily? 
        // No, let's use the service naturally if possible. 
        // But the methods sendSms and sendWhatsApp are protected in NotificationService!
        // I need to use reflection or modify the service to be public, or add a public wrapper.
        // Wait, sendDocumentExpiryReminder uses sendSms internally.

        // Let's modify NotificationService to make them public?
        // Or I can use reflection. Reflection is cleaner for a test command without changing API surface permanently, 
        // BUT these methods might be useful publicly anyway.
        // For now, I'll use reflection to test the specific protected method.

        $service = new NotificationService();
        $reflection = new \ReflectionClass($service);

        $methodName = $type === 'whatsapp' ? 'sendWhatsApp' : 'sendSms';

        if (!$reflection->hasMethod($methodName)) {
            $this->error("Method {$methodName} not found.");
            return;
        }

        $method = $reflection->getMethod($methodName);
        $method->setAccessible(true);

        try {
            $method->invoke($service, $phone, $message);
            $this->info("Method invoked. Check logs for result.");
        } catch (\Exception $e) {
            $this->error("Error: " . $e->getMessage());
        }
    }
}
