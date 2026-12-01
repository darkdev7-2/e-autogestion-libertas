<?php

namespace App\Console\Commands;

use App\Services\ReminderService;
use Illuminate\Console\Command;

class SendDocumentReminders extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'echeances:send-reminders';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Send daily document expiry reminders (J-30, J-7, J0, J+3)';

    /**
     * Execute the console command.
     */
    public function handle(ReminderService $reminderService): int
    {
        $processed = $reminderService->processDueReminders();

        $this->info("Legacy alias processed reminders: {$processed}");

        return self::SUCCESS;
    }
}
