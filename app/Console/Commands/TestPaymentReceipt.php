<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Payment;
use App\Models\User;
use App\Services\NotificationService;
use App\Mail\PaymentReceipt;
use Illuminate\Support\Facades\Mail;

class TestPaymentReceipt extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:test-receipt {email?}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Test Payment Receipt Email';

    /**
     * Execute the console command.
     */
    public function handle(NotificationService $notificationService)
    {
        $email = $this->argument('email') ?? 'test@example.com';

        $this->info("Sending test receipt to {$email}...");

        // Create a fake user and payment in memory (not saved to DB)
        $user = new User(['name' => 'Jean Test', 'email' => $email, 'id' => 999]);

        $payment = new Payment([
            'reference' => 'PAY-TEST-' . time(),
            'amount' => 15000,
            'provider' => 'fedapay',
            'created_at' => now(),
        ]);

        // Mock Mail Facade? No, let's try to render it first or send to log (configured in .env)
        // Since MAIL_MAILER=log, it will write to laravel.log

        try {
            // Test 1: Render View Only
            $mailable = new PaymentReceipt($user, $payment);
            $render = $mailable->render();
            $this->info("Mail Rendered Successfully. Length: " . strlen($render));

            // Test 2: Send via Service
            $notificationService->sendPaymentReceipt($user, $payment);
            $this->info("Mail Sent via Service (Check logs).");

        } catch (\Exception $e) {
            $this->error("Error: " . $e->getMessage());
        }
    }
}
