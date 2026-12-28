<?php

namespace App\Services;

use Illuminate\Mail\Message;
use Illuminate\Support\Arr;
use Illuminate\Support\ConfigurationUrlParser;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class PublicService
{
    private const CONTACT_RECIPIENT = 'contact@myautosur.bj';

    public function isSpamContactSubmission(?string $websiteUrl): bool
    {
        return filled($websiteUrl);
    }

    /**
     * @param  array{name: string, email: string, message: string}  $data
     */
    public function handleContactSubmission(array $data, string $subject): bool
    {
        $mailer = config('mail.contact_mailer') ?: config('mail.default');
        if (! is_string($mailer)) {
            return false;
        }

        $body = $data['name'].' <'.$data['email'].">\n\n".$data['message'];

        try {
            if (! $this->canDeliver($mailer)) {
                return false;
            }

            return Mail::mailer($mailer)->raw($body, function (Message $message) use ($data, $subject): void {
                $message->getSymfonyMessage()
                    ->to(self::CONTACT_RECIPIENT)
                    ->replyTo($data['email'])
                    ->subject('[AutoSûr] '.$subject);
            }) !== null;
        } catch (Throwable $exception) {
            Log::warning('Public contact email delivery failed.', ['exception_class' => $exception::class]);

            return false;
        }
    }

    private function canDeliver(string $mailer, array $parents = []): bool
    {
        $legacyTransport = config('mail.driver');
        $configuration = $legacyTransport ? config('mail') : config("mail.mailers.{$mailer}");
        if (! is_array($configuration) || in_array($mailer, $parents, true)) {
            return false;
        }

        if (isset($configuration['url'])) {
            $configuration = (new ConfigurationUrlParser)->parseConfiguration($configuration);
            $configuration['transport'] = $configuration['driver'] ?? null;
        }

        if ($parents === []) {
            $forcedRecipient = Arr::get($configuration, 'to', config('mail.to'))['address'] ?? null;
            if ($forcedRecipient !== null && strcasecmp($forcedRecipient, self::CONTACT_RECIPIENT) !== 0) {
                return false;
            }
        }

        $transport = $configuration['transport'] ?? $legacyTransport;
        if (! is_string($transport) || in_array($transport, ['array', 'log', 'null'], true)) {
            return false;
        }

        if (! in_array($transport, ['failover', 'roundrobin'], true)) {
            return true;
        }

        $parents[] = $mailer;
        $children = $configuration['mailers'] ?? [];
        foreach ($children as $child) {
            if (! $this->canDeliver($child, $parents)) {
                return false;
            }
        }

        return $children !== [];
    }
}
