<?php

namespace Tests\Feature;

use App\Jobs\SendManualEmailNotificationJob;
use App\Models\Document;
use App\Models\NotificationLog;
use App\Models\Payment;
use App\Models\User;
use App\Services\ClientService;
use App\Services\NotificationService;
use App\Services\WeeklyAdminReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;

class SystemEmailDeliveryTest extends TestCase
{
    use RefreshDatabase;

    public function test_plesk_password_reset_and_invitation_use_sendmail_and_the_contact_sender(): void
    {
        $previous = $_SERVER['MAIL_CONTACT_MAILER'] ?? null;
        $_SERVER['MAIL_CONTACT_MAILER'] = 'contact_relay';
        try {
            $mail = require config_path('mail.php');
        } finally {
            if ($previous === null) {
                unset($_SERVER['MAIL_CONTACT_MAILER']);
            } else {
                $_SERVER['MAIL_CONTACT_MAILER'] = $previous;
            }
        }

        config(['mail' => $mail, 'mail.mailers.sendmail.transport' => 'array']);
        $this->assertSame('sendmail', config('mail.default'));
        $this->assertSame('contact_relay', config('mail.contact_mailer'));

        $client = User::factory()->create(['role' => 'client']);
        $this->from(route('client.password.request'))->post(route('client.password.email'), ['email' => $client->email])
            ->assertRedirect(route('client.password.request'))->assertSessionHas('status');

        $invitee = User::factory()->unverified()->create(['role' => 'client']);
        $this->assertTrue(app(ClientService::class)->trySendInvitation($invitee));

        $messages = Mail::mailer('sendmail')->getSymfonyTransport()->messages();
        $this->assertCount(2, $messages);
        foreach ([$client, $invitee] as $index => $recipient) {
            $email = $messages[$index]->getOriginalMessage();
            $this->assertSame('contact@myautosur.bj', $email->getFrom()[0]->getAddress());
            $this->assertSame($recipient->email, $email->getTo()[0]->getAddress());
            $this->assertSame('Réinitialiser votre mot de passe', $email->getSubject());
            $html = html_entity_decode(strip_tags($email->getHtmlBody()), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $text = html_entity_decode($email->getTextBody(), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            foreach ([
                'Bonjour !',
                'Nous avons reçu une demande de réinitialisation du mot de passe de votre compte.',
                'Réinitialiser mon mot de passe',
                'Le lien reste valable 60 minutes.',
                'Si vous n’êtes pas à l’origine de cette demande, ignorez ce message.',
                'Cordialement,',
            ] as $line) {
                $this->assertStringContainsString($line, $html);
                $this->assertStringContainsString($line, $text);
            }
            $this->assertStringContainsString('/reset-password/', $email->getHtmlBody());
        }
    }

    public function test_a_client_can_request_a_password_reset_in_english(): void
    {
        config(['mail.default' => 'array']);
        $client = User::factory()->create(['role' => 'client']);

        $this->withSession(['locale' => 'en'])->from(route('client.password.request'))
            ->post(route('client.password.email'), ['email' => $client->email])
            ->assertRedirect(route('client.password.request'))->assertSessionHas('status');

        $email = Mail::mailer('array')->getSymfonyTransport()->messages()->sole()->getOriginalMessage();
        $this->assertSame('Reset Password Notification', $email->getSubject());
        $this->assertStringContainsString('Reset Password', $email->getTextBody());
    }

    public function test_running_email_jobs_sends_messages_before_marking_them_sent(): void
    {
        config(['queue.default' => 'database', 'mail.default' => 'array', 'services.sendgrid.api_key' => null]);
        $client = User::factory()->create(['role' => 'client']);
        $document = Document::factory()->create(['user_id' => $client->id, 'title' => 'Assurance de recette']);
        $service = app(NotificationService::class);
        $manual = $service->queueManualEmail($client->email, 'Sujet de recette', 'Texte de recette', $client);
        $this->assertTrue($service->sendDocumentReminder($client, $document, 7));
        $reminder = NotificationLog::query()->where('type_notification', 'document_reminder_processed')->sole();
        $this->assertSame('queued', $manual->statut_envoi);
        $this->assertSame('queued', $reminder->statut_envoi);
        $this->assertDatabaseCount('jobs', 2);

        app()->setLocale('en');
        $this->artisan('queue:work', ['--queue' => 'notifications', '--stop-when-empty' => true, '--sleep' => 0])
            ->assertSuccessful();

        $messages = Mail::mailer('array')->getSymfonyTransport()->messages();
        $this->assertCount(2, $messages);
        $this->assertSame('Sujet de recette', $messages->first()->getOriginalMessage()->getSubject());
        $this->assertStringContainsString('Assurance de recette', $messages->last()->getOriginalMessage()->getSubject());
        $this->assertStringContainsString('Accéder à mon espace', $messages->last()->getOriginalMessage()->getHtmlBody());
        $this->assertDatabaseCount('jobs', 0);
        foreach ([$manual, $reminder] as $log) {
            $log->refresh();
            $this->assertSame('sent', $log->statut_envoi);
            $this->assertNotEmpty($log->data['provider_message_id']);
        }
    }

    public function test_an_email_not_accepted_by_the_transport_is_logged_as_failed(): void
    {
        config(['queue.default' => 'database', 'mail.default' => 'array', 'services.sendgrid.api_key' => null]);
        Event::listen(MessageSending::class, fn () => false);
        $client = User::factory()->create(['role' => 'client']);
        $service = app(NotificationService::class);
        $log = $service->log($client, 'email', 'queued', 'manual_email');

        (new SendManualEmailNotificationJob($client->email, 'Sujet de recette', 'Texte de recette', $log->id))->handle($service);

        $this->assertSame('failed', $log->refresh()->statut_envoi);
        $this->assertDatabaseCount('jobs', 0);
        $this->assertCount(0, Mail::mailer('array')->getSymfonyTransport()->messages());
    }

    public function test_the_weekly_report_and_payment_receipt_are_rendered_and_submitted_on_the_sync_queue(): void
    {
        config(['queue.default' => 'sync', 'mail.default' => 'array']);
        app()->setLocale('en');
        $admin = User::factory()->create(['role' => 'admin']);
        $client = User::factory()->create(['role' => 'client']);
        $payment = Payment::factory()->approved()->create(['user_id' => $client->id]);

        $result = app(WeeklyAdminReportService::class)->send();
        app(NotificationService::class)->sendPaymentReceipt($client, $payment);

        $this->assertSame(1, $result['queued']);
        $this->assertSame(0, $result['failed']);
        $messages = Mail::mailer('array')->getSymfonyTransport()->messages();
        $this->assertCount(2, $messages);
        $report = $messages->first()->getOriginalMessage();
        $this->assertSame($admin->email, $report->getTo()[0]->getAddress());
        $this->assertStringContainsString('Rapport', $report->getSubject());
        $this->assertStringContainsString('Rapport Hebdomadaire', $report->getHtmlBody());
        $receipt = $messages->last()->getOriginalMessage();
        $this->assertSame($client->email, $receipt->getTo()[0]->getAddress());
        $this->assertStringContainsString('Reçu de Paiement', $receipt->getHtmlBody());
        $this->assertStringContainsString($payment->reference, $receipt->getHtmlBody());
    }
}
