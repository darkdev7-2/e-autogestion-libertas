<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Mail\Transport\ArrayTransport;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\RawMessage;

class PublicContactSubmissionTest extends TestCase
{
    public function test_contact_sends_to_autosur_and_sets_the_visitors_reply_address(): void
    {
        $mailbox = $this->useLocalMailbox(new ArrayTransport);
        config(['mail.reply_to' => ['address' => 'default-reply@example.test', 'name' => 'Default reply']]);

        $this->withSession(['locale' => 'fr'])->from(route('public.contact'))
            ->post(route('public.contact.submit'), $this->message())
            ->assertRedirect(route('public.contact'))->assertSessionHas('success');

        $this->assertCount(1, $mailbox->messages());
        $sent = $mailbox->messages()->sole();
        /** @var Email $message */
        $message = $sent->getOriginalMessage();
        $this->assertSame('contact@myautosur.bj', $sent->getEnvelope()->getRecipients()[0]->getAddress());
        $this->assertCount(1, $message->getReplyTo());
        $this->assertSame('visiteur@example.test', $message->getReplyTo()[0]->getAddress());
        $this->assertSame(config('mail.from.address'), $message->getFrom()[0]->getAddress());
        $this->assertStringContainsString('Demander une démo', $message->getSubject());
        $this->assertStringContainsString('Amélie Exemple', $message->getTextBody());
        $this->assertStringContainsString($this->message()['message'], $message->getTextBody());
    }

    public function test_contact_keeps_the_draft_when_delivery_fails(): void
    {
        $this->useLocalMailbox(new class extends ArrayTransport
        {
            public function send(RawMessage $message, ?Envelope $envelope = null): ?SentMessage
            {
                throw new TransportException('SMTP unavailable');
            }
        });
        $url = route('public.contact', ['subject' => 'tarifs']);

        $this->from($url)->post(route('public.contact.submit'), $this->message())
            ->assertRedirect($url)->assertSessionMissing('success')
            ->assertSessionHasInput('subject', 'demo')
            ->assertSessionHasInput('message', $this->message()['message']);
        $this->get($url)->assertOk()->assertSeeText('Impossible d’envoyer le message pour le moment.')
            ->assertSee('value="demo" selected', false);
    }

    public function test_contact_does_not_confirm_delivery_with_a_simulation_mailer(): void
    {
        config(['mail.contact_mailer' => null]);

        foreach (['array', 'log', 'failover'] as $mailer) {
            config(['mail.default' => $mailer]);

            $this->from(route('public.contact'))->post(route('public.contact.submit'), $this->message())
                ->assertRedirect(route('public.contact'))->assertSessionMissing('success')
                ->assertSessionHasInput('message', $this->message()['message']);
        }
    }

    public function test_contact_does_not_deliver_spam_or_an_unknown_subject(): void
    {
        $mailbox = $this->useLocalMailbox(new ArrayTransport);

        $this->from(route('public.contact'))->post(route('public.contact.submit'), $this->message() + [
            'website_url' => 'https://example.test',
        ])->assertRedirect(route('public.contact'))->assertSessionHas('success');

        $this->from(route('public.contact'))->post(route('public.contact.submit'), [
            ...$this->message(), 'subject' => 'unknown',
        ])->assertRedirect(route('public.contact'))->assertSessionHasErrors('subject');

        $this->assertCount(0, $mailbox->messages());
    }

    public function test_contact_rejects_simulation_urls_and_recipient_overrides(): void
    {
        config([
            'mail.contact_mailer' => 'smtp',
            'mail.mailers.smtp.url' => 'array://local',
        ]);

        $this->from(route('public.contact'))->post(route('public.contact.submit'), $this->message())
            ->assertRedirect(route('public.contact'))->assertSessionMissing('success');

        $mailbox = $this->useLocalMailbox(new ArrayTransport);
        config(['mail.to' => ['address' => 'wrong-inbox@example.test', 'name' => 'Other inbox']]);

        $this->from(route('public.contact'))->post(route('public.contact.submit'), $this->message())
            ->assertRedirect(route('public.contact'))->assertSessionMissing('success');

        $this->assertCount(0, $mailbox->messages());
    }

    private function useLocalMailbox(ArrayTransport $transport): ArrayTransport
    {
        config([
            'mail.default' => 'log',
            'mail.contact_mailer' => 'contact-test',
            'mail.mailers.contact-test' => ['transport' => 'contact-test'],
        ]);
        Mail::extend('contact-test', fn () => $transport);

        return $transport;
    }

    private function message(): array
    {
        return [
            'name' => 'Amélie Exemple',
            'email' => 'visiteur@example.test',
            'subject' => 'demo',
            'message' => "Bonjour,\nPuis-je voir la démo pour 4 véhicules ?",
        ];
    }
}
