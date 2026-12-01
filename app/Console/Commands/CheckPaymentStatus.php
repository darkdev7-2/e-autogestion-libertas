<?php

namespace App\Console\Commands;

use App\Models\Payment;
use App\Services\Payment\PaymentService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class CheckPaymentStatus extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'payments:check-status';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Verify pending payments via Provider API (Recover missed webhooks)';

    /**
     * Execute the console command.
     */
    public function handle(PaymentService $paymentService)
    {
        $this->info('Checking pending payments...');

        // Find payments pending for more than 5 minutes (give user time to complete)
        // and less than 24 hours (don't check ancient ones forever)
        $payments = Payment::where('status', 'pending')
            ->where('provider', 'fedapay')
            ->where('created_at', '<=', now()->subMinutes(5))
            ->where('created_at', '>=', now()->subHours(24))
            ->get();

        $count = $payments->count();
        $this->info("Found {$count} pending payments.");

        foreach ($payments as $payment) {
            if (!$payment->transaction_ref) {
                continue; // Can't verify without ref
            }

            try {
                $this->line("Verifying Payment ID: {$payment->id} (Ref: {$payment->transaction_ref})");

                $result = $paymentService->driver($payment->provider)->verifyPayment($payment->transaction_ref);

                if ($result['status'] === 'completed') {
                    $payment->update([
                        'status' => 'completed',
                        'paid_at' => now(),
                        'metadata' => array_merge($payment->metadata ?? [], ['recovered_by_cron' => true])
                    ]);
                    $this->info("Payment {$payment->id} marked as COMPLETED.");
                } elseif ($result['status'] === 'failed') {
                    $payment->update(['status' => 'failed']);
                    $this->error("Payment {$payment->id} marked as FAILED.");
                } else {
                    $this->line("Payment {$payment->id} still PENDING.");
                }

            } catch (\Exception $e) {
                Log::error("Cron Payment Check Error ID {$payment->id}: " . $e->getMessage());
                $this->error("Error checking payment {$payment->id}: " . $e->getMessage());
            }
        }

        $this->info('Done.');
    }
}
