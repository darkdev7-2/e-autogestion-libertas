<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use SensitiveParameter;

class EmailLoginCode extends Notification
{
    public function __construct(#[SensitiveParameter] private readonly string $code, private readonly string $mailer) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $message = (new MailMessage)
            ->mailer($this->mailer)
            ->subject(__('client_login_code.mail_subject'))
            ->line(__('client_login_code.mail_code', ['code' => $this->code]))
            ->line(__('client_login_code.mail_ignore'));

        if (config('mail.contact_mailer') === 'contact_relay') {
            $from = config('mail.mailers.contact_relay.from');
            $message->from($from['address'], $from['name']);
        }

        return $message;
    }
}
