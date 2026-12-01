<?php

namespace App\Jobs;

use App\Services\NotificationService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SendManualEmailNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public function __construct(
        public readonly string $recipientEmail,
        public readonly string $subjectLine,
        public readonly string $contentText,
        public readonly int $notificationLogId
    ) {}

    public function handle(NotificationService $notificationService): void
    {
        try {
            $providerData = $notificationService->deliverManualEmail(
                $this->recipientEmail,
                $this->subjectLine,
                $this->contentText
            );

            $notificationService->markNotificationSent($this->notificationLogId, $providerData);
        } catch (\Throwable $exception) {
            $notificationService->markNotificationFailed($this->notificationLogId, $exception->getMessage());
        }
    }
}
