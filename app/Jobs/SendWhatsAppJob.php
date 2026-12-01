<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendWhatsAppJob implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public string $to,
        public string $message
    ) {
    }

    /**
     * Execute the job.
     */
    public function handle(\App\Interfaces\WhatsAppServiceInterface $whatsAppService): void
    {
        $whatsAppService->send($this->to, $this->message);
    }
}
