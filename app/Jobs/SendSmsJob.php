<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendSmsJob implements ShouldQueue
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
    public function handle(\App\Interfaces\SmsServiceInterface $smsService): void
    {
        $smsService->send($this->to, $this->message);
    }
}
