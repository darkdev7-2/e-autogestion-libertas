<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;

class VerifyAccountEmail extends VerifyEmail
{
    protected function buildMailMessage($url): MailMessage
    {
        $message = parent::buildMailMessage($url);

        if (config('mail.contact_mailer') === 'contact_relay') {
            $from = config('mail.mailers.contact_relay.from');

            // Plesk's SMTP relay accepts local recipients, while Sendmail can deliver externally.
            $message->mailer('sendmail')->from($from['address'], $from['name']);
        }

        return $message;
    }
}
