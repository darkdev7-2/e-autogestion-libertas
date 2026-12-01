<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use App\Models\User;

class ExportRapportJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $adminUser;
    protected $reportType;
    protected $filters;

    /**
     * Create a new job instance.
     */
    public function __construct(User $adminUser, string $reportType, array $filters)
    {
        $this->adminUser = $adminUser;
        $this->reportType = $reportType;
        $this->filters = $filters;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        // Phase 3: Logic to generate huge report and email link to admin
        \Log::info("Starting background export: {$this->reportType} for User {$this->adminUser->id}");

        // ... Generation logic ...
        // Mail::to($this->adminUser)->send(new ReportReady($link));
    }
}
