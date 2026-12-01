<?php

namespace App\Console\Commands;

use App\Services\ReminderService;
use Illuminate\Console\Command;

class ProcessReminders extends Command
{
    protected $signature = 'reminders:process';

    protected $description = 'Traite les rappels dus et met a jour leur statut';

    public function handle(ReminderService $reminderService): int
    {
        $processed = $reminderService->processDueReminders();

        $this->info("Rappels traites : {$processed}");

        return self::SUCCESS;
    }
}
