<?php

namespace App\Interfaces;

interface WhatsAppServiceInterface
{
    /**
     * Send a WhatsApp message.
     *
     * @param string $to Recipient phone number
     * @param string $message Message content
     * @return bool True if queued/sent successfully
     */
    public function send(string $to, string $message): bool;
}
