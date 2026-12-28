<?php

namespace App\Services;

use App\Jobs\SendEmailNotificationJob;
use App\Jobs\SendManualEmailNotificationJob;
use App\Jobs\SendManualSmsNotificationJob;
use App\Jobs\SendSmsNotificationJob;
use App\Jobs\SendWhatsappNotificationJob;
use App\Mail\DocumentExpiryReminder;
use App\Mail\ManualNotificationMail;
use App\Models\Document;
use App\Models\NotificationLog;
use App\Models\Payment;
use App\Models\Reminder;
use App\Models\User;
use App\Models\UserNotificationPreference;
use App\Services\Notification\MessagingConfiguration;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class NotificationService
{
    public function __construct(
        private readonly NotificationPreferenceService $notificationPreferenceService,
        private readonly SubscriptionService $subscriptionService,
        private readonly MessagingConfiguration $messaging,
    ) {}

    /**
     * Envoie un rappel documentaire en respectant les préférences et les fallbacks.
     */
    public function sendDocumentReminder(
        User $user,
        Document $document,
        int $daysRemaining,
        array $context = []
    ): bool
    {
        $preferences = $this->resolvePreferences($user);
        $allowedChannels = $this->subscriptionService->allowedNotificationChannelsForUser($user);
        $type = 'document_reminder_processed';
        $logContext = array_merge($context, [
            'document_id' => $document->id,
            'days_remaining' => $daysRemaining,
            'preferred_channel' => $preferences->preferred_channel,
        ]);

        if (!$preferences->reminders_enabled) {
            $this->log($user, 'none', 'skipped', $type, $logContext, 'opt_out');

            return false;
        }

        $channels = collect($this->resolveChannels($preferences))
            ->filter(fn (string $channel): bool => in_array($channel, $allowedChannels, true))
            ->filter(fn (string $channel): bool => $this->isChannelAvailable($user, $channel))
            ->values()
            ->all();

        if ($channels === []) {
            $this->log($user, 'none', 'skipped', $type, $logContext, 'no_available_channel');

            return false;
        }

        if (! $this->markReminderStatus($logContext, 'queued')) {
            return false;
        }

        $this->dispatchDocumentReminderChannel($user, $document, $daysRemaining, $logContext, $channels, 0);

        return true;
    }

    /**
     * Journalise une tentative de notification dans notification_logs.
     * Appelé pour chaque tentative, quel que soit le résultat.
     */
    public function log(
        User $user,
        string $channel,
        string $status,
        string $type,
        array $context = [],
        ?string $error = null
    ): NotificationLog {
        return NotificationLog::create(NotificationLog::compatiblePayload([
            'client_id'          => $user->id,
            'type_notification'  => $type,
            'recipient_email'    => $user->email ?? 'not-available',
            'subject'            => $context['subject'] ?? NotificationLog::defaultSubject($type),
            'canal'              => $channel,
            'statut_envoi'       => $status,
            'code_erreur'        => $error,
            'date_programmation' => now(),
            'date_envoi'         => $status === 'sent' ? now() : null,
            'vehicle_id'         => $context['vehicle_id'] ?? null,
            'document_id'        => $context['document_id'] ?? null,
            'data'               => [
                'status'  => $status,
                'channel' => $channel,
                'error'   => $error,
                ...$context,
            ],
        ]));
    }

    private function resolvePreferences(User $user): UserNotificationPreference
    {
        return $this->notificationPreferenceService->getForUser($user);
    }

    /**
     * @return string[]
     */
    private function resolveChannels(UserNotificationPreference $preferences): array
    {
        $enabled = collect([
            'email' => $preferences->email_enabled,
            'sms' => $preferences->sms_enabled,
            'whatsapp' => $preferences->whatsapp_enabled,
        ])
            ->filter()
            ->keys()
            ->all();

        $priority = match ($preferences->preferred_channel) {
            'whatsapp' => ['whatsapp', 'sms', 'email'],
            'sms' => ['sms', 'email', 'whatsapp'],
            default => ['email', 'sms', 'whatsapp'],
        };

        return collect($priority)
            ->filter(fn (string $channel): bool => in_array($channel, $enabled, true))
            ->values()
            ->all();
    }

    private function isChannelAvailable(User $user, string $channel): bool
    {
        return match ($channel) {
            'email' => filled($user->email),
            'sms' => filled($user->phone) && MessagingConfiguration::ready($this->messaging->sms()),
            'whatsapp' => filled($user->phone) && (
                MessagingConfiguration::ready($this->messaging->whatsapp()) || (
                    filled(config('services.twilio.sid'))
                    && filled(config('services.twilio.token'))
                    && filled(config('services.twilio.whatsapp_from'))
                )
            ),
            default => false,
        };
    }

    /**
     * @return array<string, mixed>
     */
    public function deliverReminderEmail(User $user, Document $document, int $daysRemaining): array
    {
        $mailable = new DocumentExpiryReminder($document, $daysRemaining);

        if (filled(config('services.sendgrid.api_key'))) {
            $html = $mailable->render();
            $plainText = Str::of(strip_tags($html))
                ->replaceMatches('/\s+/', ' ')
                ->trim()
                ->value();

            $response = Http::withToken(config('services.sendgrid.api_key'))
                ->acceptJson()
                ->asJson()
                ->timeout(10)
                ->post($this->sendGridMailSendEndpoint(), [
                    'personalizations' => [[
                        'to' => [[
                            'email' => $user->email,
                            'name' => $user->name,
                        ]],
                        'subject' => $mailable->envelope()->subject,
                    ]],
                    'from' => [
                        'email' => config('services.sendgrid.from_address'),
                        'name' => config('services.sendgrid.from_name'),
                    ],
                    'content' => [
                        [
                            'type' => 'text/plain',
                            'value' => $plainText !== '' ? $plainText : $this->buildMessageBody('document_reminder_processed', [
                                'document_title' => $document->title,
                                'vehicle_registration' => $document->vehicle?->immatriculation,
                                'days_remaining' => $daysRemaining,
                            ]),
                        ],
                        [
                            'type' => 'text/html',
                            'value' => $html,
                        ],
                    ],
                ]);

            if (!in_array($response->status(), [200, 202], true)) {
                throw new \RuntimeException('SendGrid email échoué : ' . $response->body());
            }

            return [
                'provider' => 'sendgrid_api',
                'provider_message_id' => $response->header('X-Message-Id'),
                'provider_status_code' => $response->status(),
            ];
        }

        return $this->deliverViaLaravel($user->email, $mailable);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function deliverSms(User $user, string $type, array $data): array
    {
        return $this->deliverManualSms((string) $user->phone, $this->buildMessageBody($type, $data));
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function deliverWhatsapp(User $user, string $type, array $data): array
    {
        $message = $this->buildMessageBody($type, $data);
        $profile = $this->messaging->whatsapp();
        if (MessagingConfiguration::ready($profile)) {
            return $this->sendMetaWhatsapp((string) $user->phone, $message, $profile);
        }

        $response = Http::asForm()
            ->withBasicAuth(config('services.twilio.sid'), config('services.twilio.token'))
            ->timeout(10)
            ->post($this->twilioMessagesEndpoint((string) config('services.twilio.sid')), [
                'To' => 'whatsapp:' . $this->normalizeTwilioPhone($user->phone),
                'From' => config('services.twilio.whatsapp_from'),
                'Body' => $message,
            ]);

        if (!$response->successful()) {
            throw new \RuntimeException('Twilio WhatsApp échoué : HTTP '.$response->status());
        }

        return [
            'provider' => 'twilio_whatsapp',
            'provider_message_id' => $response->json('sid'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function deliverManualEmail(string $email, string $subject, string $content): array
    {
        if (filled(config('services.sendgrid.api_key'))) {
            $html = nl2br(e($content));

            $response = Http::withToken(config('services.sendgrid.api_key'))
                ->acceptJson()
                ->asJson()
                ->timeout(10)
                ->post($this->sendGridMailSendEndpoint(), [
                    'personalizations' => [[
                        'to' => [[
                            'email' => $email,
                        ]],
                        'subject' => $subject,
                    ]],
                    'from' => [
                        'email' => config('services.sendgrid.from_address'),
                        'name' => config('services.sendgrid.from_name'),
                    ],
                    'content' => [
                        [
                            'type' => 'text/plain',
                            'value' => $content,
                        ],
                        [
                            'type' => 'text/html',
                            'value' => $html,
                        ],
                    ],
                ]);

            if (!in_array($response->status(), [200, 202], true)) {
                throw new \RuntimeException('SendGrid email échoué : ' . $response->body());
            }

            return [
                'provider' => 'sendgrid_api',
                'provider_message_id' => $response->header('X-Message-Id'),
                'provider_status_code' => $response->status(),
            ];
        }

        return $this->deliverViaLaravel($email, new ManualNotificationMail($subject, $content));
    }

    /**
     * @return array{provider: string, provider_message_id: string}
     */
    private function deliverViaLaravel(string $recipient, Mailable $mailable): array
    {
        $sent = Mail::to($recipient)->sendNow($mailable);

        if ($sent === null) {
            throw new \RuntimeException('Le transport e-mail n’a accepté aucun message.');
        }

        return [
            'provider' => 'laravel_mail',
            'provider_message_id' => $sent->getSymfonySentMessage()->getMessageId(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function deliverMetaWhatsapp(string $phone, string $message): array
    {
        return $this->sendMetaWhatsapp($phone, $message, $this->messaging->whatsapp());
    }

    private function sendMetaWhatsapp(string $phone, string $message, #[\SensitiveParameter] array $profile): array
    {
        if (! MessagingConfiguration::ready($profile)) {
            throw new \RuntimeException('Configuration WhatsApp incomplète.');
        }

        $version = config('services.meta_whatsapp.api_version');
        $phoneId = rawurlencode($profile['whatsapp_phone_id']);
        $response = Http::withToken($profile['whatsapp_token'])
            ->timeout(10)
            ->post("https://graph.facebook.com/{$version}/{$phoneId}/messages", [
                'messaging_product' => 'whatsapp',
                'recipient_type' => 'individual',
                'to' => $this->normalizeMetaPhone($phone),
                'type' => 'text',
                'text' => ['preview_url' => false, 'body' => $message],
            ]);

        if (! $response->successful()) {
            throw new \RuntimeException('Meta WhatsApp échoué : HTTP '.$response->status());
        }

        return [
            'provider' => 'meta_whatsapp',
            'provider_message_id' => $response->json('messages.0.id'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function deliverManualSms(string $phone, string $message): array
    {
        $profile = $this->messaging->sms();
        if (! MessagingConfiguration::ready($profile)) {
            throw new \RuntimeException('Configuration SMS incomplète.');
        }

        $response = Http::asForm()
            ->withBasicAuth($profile['twilio_sid'], $profile['twilio_token'])
            ->timeout(10)
            ->post($this->twilioMessagesEndpoint($profile['twilio_sid']), [
                'To' => $this->normalizeTwilioPhone($phone),
                'From' => $profile['twilio_from'],
                'Body' => $message,
            ]);

        if (! $response->successful()) {
            throw new \RuntimeException('Twilio SMS échoué : HTTP '.$response->status());
        }

        return [
            'provider' => 'twilio_sms',
            'provider_message_id' => $response->json('sid'),
        ];
    }

    /**
     * @param  array<string, mixed>  $context
     * @param  string[]  $channels
     */
    public function dispatchDocumentReminderChannel(
        User $user,
        Document $document,
        int $daysRemaining,
        array $context,
        array $channels,
        int $channelIndex
    ): void {
        $channel = $channels[$channelIndex] ?? null;

        if ($channel === null) {
            $this->markReminderStatus($context, 'failed');

            return;
        }

        $log = $this->log(
            $user,
            $channel,
            'queued',
            'document_reminder_processed',
            array_merge($context, [
                'selected_channel' => $channel,
                'channel_index' => $channelIndex,
            ])
        );

        $job = match ($channel) {
            'email' => new SendEmailNotificationJob($user->id, $document->id, $daysRemaining, $context, $channels, $channelIndex, $log->id),
            'sms' => new SendSmsNotificationJob($user->id, $document->id, $daysRemaining, $context, $channels, $channelIndex, $log->id),
            'whatsapp' => new SendWhatsappNotificationJob($user->id, $document->id, $daysRemaining, $context, $channels, $channelIndex, $log->id),
            default => throw new \InvalidArgumentException("Canal de notification inconnu : {$channel}"),
        };

        dispatch($job->onQueue('notifications'));
    }

    /**
     * @param  array<string, mixed>  $providerData
     */
    public function markNotificationSent(int $notificationLogId, array $providerData = []): void
    {
        $log = NotificationLog::query()->find($notificationLogId);

        if (!$log) {
            return;
        }

        $data = is_array($log->data) ? $log->data : [];

        $log->update([
            'statut_envoi' => 'sent',
            'code_erreur' => null,
            'date_envoi' => now(),
            'data' => array_merge($data, $providerData, [
                'status' => 'sent',
                'error' => null,
            ]),
        ]);

        $this->markReminderStatus($data, 'sent');
    }

    public function markNotificationFailed(int $notificationLogId, string $error): void
    {
        $log = NotificationLog::query()->find($notificationLogId);

        if (!$log) {
            return;
        }

        $data = is_array($log->data) ? $log->data : [];

        $log->update([
            'statut_envoi' => 'failed',
            'code_erreur' => $error,
            'date_envoi' => now(),
            'data' => array_merge($data, [
                'status' => 'failed',
                'error' => $error,
            ]),
        ]);

        $this->markReminderStatus($data, 'failed');
    }

    /**
     * @param  array<string, mixed>  $context
     * @param  string[]  $channels
     */
    public function handleDeliveryFailure(
        int $notificationLogId,
        string $error,
        User $user,
        Document $document,
        int $daysRemaining,
        array $context,
        array $channels,
        int $channelIndex
    ): void {
        $log = NotificationLog::query()->find($notificationLogId);

        if ($log) {
            $data = is_array($log->data) ? $log->data : [];
            $log->update([
                'statut_envoi' => 'failed',
                'code_erreur' => $error,
                'date_envoi' => now(),
                'data' => array_merge($data, [
                    'status' => 'failed',
                    'error' => $error,
                ]),
            ]);
        }

        $nextIndex = $channelIndex + 1;

        if (isset($channels[$nextIndex])) {
            $this->dispatchDocumentReminderChannel($user, $document, $daysRemaining, $context, $channels, $nextIndex);

            return;
        }

        $this->log($user, 'none', 'failed', 'document_reminder_processed', $context, $error);
        $this->markReminderStatus($context, 'failed');
    }

    public function sendPaymentReceipt(User $user, Payment $payment): ?NotificationLog
    {
        if (! filled($user->email)) {
            return null;
        }
        Mail::to($user->email)->queue(new \App\Mail\PaymentReceipt($user, $payment));

        return NotificationLog::create(NotificationLog::compatiblePayload([
            'client_id' => $user->id,
            'type_notification' => 'payment_receipt',
            'recipient_email' => $user->email ?? 'not-available',
            'subject' => 'Reçu de paiement',
            'canal' => 'email',
            'statut_envoi' => 'queued',
            'date_programmation' => now(),
            'data' => [
                'status' => 'queued',
                'channel' => 'email',
                'payment_id' => $payment->id,
                'payment_reference' => $payment->reference,
                'provider' => $payment->provider,
            ],
        ]));
    }

    /**
     * Compatibilité légère pour les modules métier qui publient une notification textuelle
     * sans orchestration avancée des canaux.
     *
     * @param  array<string, mixed>  $payload
     */
    public function sendToUser(User $user, array $payload): void
    {
        $message = trim((string) ($payload['message'] ?? ''));
        $type = (string) ($payload['type'] ?? 'generic_notification');

        if ($message === '') {
            return;
        }

        $preferences = $this->resolvePreferences($user);
        $allowedChannels = $this->subscriptionService->allowedNotificationChannelsForUser($user);

        if (! $preferences->reminders_enabled) {
            $this->log($user, 'none', 'skipped', $type, $payload, 'opt_out');

            return;
        }

        $channels = collect($this->resolveChannels($preferences))
            ->filter(fn (string $channel): bool => in_array($channel, ['email', 'sms'], true))
            ->filter(fn (string $channel): bool => in_array($channel, $allowedChannels, true))
            ->filter(fn (string $channel): bool => $this->isChannelAvailable($user, $channel))
            ->values()
            ->all();

        $channel = $channels[0] ?? null;

        if ($channel === null) {
            $this->log($user, 'none', 'skipped', $type, $payload, 'no_available_channel');

            return;
        }

        $subject = (string) ($payload['subject'] ?? __(NotificationLog::defaultSubject($type)));
        $log = $this->log($user, $channel, 'queued', $type, $payload);

        match ($channel) {
            'email' => dispatch(new SendManualEmailNotificationJob($user->email, $subject, $message, $log->id))->onQueue('notifications'),
            'sms' => dispatch(new SendManualSmsNotificationJob($user->phone, $message, $log->id))->onQueue('notifications'),
            default => null,
        };
    }

    public function queueManualEmail(
        string $email,
        string $subject,
        string $content,
        ?User $actor = null
    ): NotificationLog {
        $log = NotificationLog::create(NotificationLog::compatiblePayload([
            'client_id' => $actor?->id,
            'type_notification' => 'manual_email',
            'recipient_email' => $email,
            'subject' => $subject,
            'canal' => 'email',
            'statut_envoi' => 'queued',
            'date_programmation' => now(),
            'cree_par' => $actor?->email ?? 'api_manual_notification',
            'data' => [
                'status' => 'queued',
                'channel' => 'email',
                'subject' => $subject,
                'initiator_id' => $actor?->id,
            ],
        ]));

        dispatch(new SendManualEmailNotificationJob($email, $subject, $content, $log->id))
            ->onQueue('notifications');

        return $log;
    }

    public function queueManualSms(
        string $phone,
        string $message,
        ?User $actor = null
    ): NotificationLog {
        $log = NotificationLog::create(NotificationLog::compatiblePayload([
            'client_id' => $actor?->id,
            'type_notification' => 'manual_sms',
            'recipient_email' => $phone,
            'subject' => 'SMS manuel',
            'canal' => 'sms',
            'statut_envoi' => 'queued',
            'date_programmation' => now(),
            'cree_par' => $actor?->email ?? 'api_manual_notification',
            'data' => [
                'status' => 'queued',
                'channel' => 'sms',
                'message' => $message,
                'initiator_id' => $actor?->id,
            ],
        ]));

        dispatch(new SendManualSmsNotificationJob($phone, $message, $log->id))
            ->onQueue('notifications');

        return $log;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function buildMessageBody(string $type, array $data): string
    {
        if ($type !== 'document_reminder_processed') {
            return 'Autosûr: nouvelle notification.';
        }

        $title = (string) ($data['document_title'] ?? 'document');
        $vehicle = isset($data['vehicle_registration']) ? " ({$data['vehicle_registration']})" : '';
        $daysRemaining = (int) ($data['days_remaining'] ?? 0);

        if ($daysRemaining > 1) {
            return "Autosûr: le document {$title}{$vehicle} expire dans {$daysRemaining} jours.";
        }

        if ($daysRemaining === 1) {
            return "Autosûr: le document {$title}{$vehicle} expire demain.";
        }

        if ($daysRemaining === 0) {
            return "Autosûr: le document {$title}{$vehicle} expire aujourd'hui.";
        }

        $daysLate = abs($daysRemaining);

        return "Autosûr: le document {$title}{$vehicle} est expire depuis {$daysLate} jours.";
    }

    private function twilioMessagesEndpoint(string $sid): string
    {
        $account = rawurlencode($sid);

        return "https://api.twilio.com/2010-04-01/Accounts/{$account}/Messages.json";
    }

    private function sendGridMailSendEndpoint(): string
    {
        $baseUrl = rtrim((string) config('services.sendgrid.base_url', 'https://api.sendgrid.com'), '/');

        return $baseUrl . '/v3/mail/send';
    }

    private function normalizeTwilioPhone(?string $phone): string
    {
        $normalized = preg_replace('/\s+/', '', (string) $phone);

        if ($normalized === '') {
            return '';
        }

        return str_starts_with($normalized, '+') ? $normalized : '+' . ltrim($normalized, '+');
    }

    private function normalizeMetaPhone(?string $phone): string
    {
        return preg_replace('/\D+/', '', (string) $phone) ?? '';
    }

    /**
     * @param  array<string, mixed>  $context
     */
    private function markReminderStatus(array $context, string $status): bool
    {
        $reminderId = $context['reminder_id'] ?? null;

        if (!$reminderId) {
            return true;
        }

        $reminder = Reminder::query()->whereKey((int) $reminderId);
        if ($status === 'queued') {
            $reminder->where('status', 'pending');
        } else {
            $reminder->where('status', '!=', 'cancelled');
        }

        return $reminder->update(['status' => $status]) > 0;
    }
}
