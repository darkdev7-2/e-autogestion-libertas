<?php

namespace App\Console\Commands;

use App\Services\PaymentService;
use Illuminate\Console\Command;

class CheckPendingPayments extends Command
{
    protected $signature = 'payments:check-pending';

    protected $description = 'Verifie les paiements pending bloques sans webhook';

    public function handle(PaymentService $paymentService): int
    {
        $synced = $paymentService->syncPendingPayments();

        $this->info("Paiements synchronises : {$synced}");

        return self::SUCCESS;
    }
}
