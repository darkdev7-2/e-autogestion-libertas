<?php

namespace App\Notifications\Channels;

use Illuminate\Notifications\Notification;
use App\Interfaces\WhatsAppServiceInterface;

class WhatsAppChannel
{
    protected WhatsAppServiceInterface $whatsappService;

    public function __construct(WhatsAppServiceInterface $whatsappService)
    {
        $this->whatsappService = $whatsappService;
    }

    /**
     * Send the given notification.
     *
     * @param  mixed  $notifiable
     * @param  \Illuminate\Notifications\Notification  $notification
     * @return void
     */
    public function send($notifiable, Notification $notification)
    {
        if (!$to = $notifiable->routeNotificationFor('whatsapp', $notification)) {
            return;
        }

        if (!method_exists($notification, 'toWhatsApp')) {
            return;
        }

        $message = $notification->toWhatsApp($notifiable);

        if (is_string($message)) {
            $this->whatsappService->send($to, $message);
        }
    }
}
