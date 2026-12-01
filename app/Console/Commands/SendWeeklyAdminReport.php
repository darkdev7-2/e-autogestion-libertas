<?php

namespace App\Console\Commands;

use App\Services\WeeklyAdminReportService;
use Illuminate\Console\Command;

class SendWeeklyAdminReport extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:send-weekly-report';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Send weekly summary report to administrators';

    /**
     * Execute the console command.
     */
    public function handle(WeeklyAdminReportService $weeklyAdminReportService): int
    {
        $this->info('Generating Weekly Admin Report...');

        $result = $weeklyAdminReportService->send();

        if ($result['admins'] === 0) {
            $this->warn('No administrators found.');

            return self::SUCCESS;
        }

        $this->info("Queued reports: {$result['queued']}");

        if ($result['failed'] > 0) {
            $this->warn("Failed deliveries: {$result['failed']}");
        }

        $this->info('Weekly reporting completed.');

        return self::SUCCESS;
    }
}
