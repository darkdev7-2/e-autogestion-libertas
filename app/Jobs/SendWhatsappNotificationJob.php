<?php

namespace App\Jobs;

use App\Models\Document;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SendWhatsappNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    /**
     * @param  array<string, mixed>  $context
     * @param  string[]  $channels
     */
    public function __construct(
        public readonly int $userId,
        public readonly int $documentId,
        public readonly int $daysRemaining,
        public readonly array $context,
        public readonly array $channels,
        public readonly int $channelIndex,
        public readonly int $notificationLogId
    ) {}

    public function handle(NotificationService $notificationService): void
    {
        $user = User::query()->find($this->userId);
        $document = Document::query()->find($this->documentId);

        if (!$user || !$document) {
            $notificationService->markNotificationFailed($this->notificationLogId, 'notification_resource_missing');

            return;
        }

        try {
            $providerData = $notificationService->deliverWhatsapp($user, 'document_reminder_processed', $this->context);
            $notificationService->markNotificationSent($this->notificationLogId, $providerData);
        } catch (\Throwable $exception) {
            $notificationService->handleDeliveryFailure(
                $this->notificationLogId,
                $exception->getMessage(),
                $user,
                $document,
                $this->daysRemaining,
                $this->context,
                $this->channels,
                $this->channelIndex
            );
        }
    }
}
