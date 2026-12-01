<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class CheckDocumentDeadlines extends Command
{
    protected $signature = 'app:check-deadlines';

    protected $description = 'Commande legacy qui delegue vers les commandes reminders:*';

    public function handle(): int
    {
        $this->call('reminders:check-expiries');
        $this->call('reminders:process');

        return self::SUCCESS;
    }
}
