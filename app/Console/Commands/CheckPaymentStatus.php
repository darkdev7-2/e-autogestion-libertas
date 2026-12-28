<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class CheckPaymentStatus extends Command
{
    protected $signature = 'payments:check-status';

    protected $description = 'Alias de payments:check-pending';

    public function handle(): int
    {
        return $this->call('payments:check-pending');
    }
}
