<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use App\Services\NotificationService;
use App\Models\User;
use App\Models\Document;

class SendNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $user;
    protected $document;
    protected $daysRemaining;

    /**
     * Create a new job instance.
     */
    public function __construct(User $user, Document $document, int $daysRemaining)
    {
        $this->user = $user;
        $this->document = $document;
        $this->daysRemaining = $daysRemaining;
    }

    /**
     * Execute the job.
     */
    public function handle(NotificationService $notificationService): void
    {
        $notificationService->sendDocumentReminder(
            $this->user,
            $this->document,
            $this->daysRemaining
        );
    }
}
