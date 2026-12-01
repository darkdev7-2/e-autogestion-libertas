<?php

namespace App\Console\Commands;

use App\Services\ReminderService;
use Illuminate\Console\Command;

class CheckReminderExpiries extends Command
{
    protected $signature = 'reminders:check-expiries';

    protected $description = 'Met a jour les documents et echeances expires';

    public function handle(ReminderService $reminderService): int
    {
        $counts = $reminderService->markExpiredRecords();

        $this->info("Documents expires mis a jour : {$counts['documents']}");
        $this->info("Echeances expirees mises a jour : {$counts['echeances']}");

        return self::SUCCESS;
    }
}
