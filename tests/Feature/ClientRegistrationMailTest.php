<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\VerifyAccountEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Mail\Transport\ArrayTransport;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\URL;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;

class ClientRegistrationMailTest extends TestCase
{
    use RefreshDatabase;

    public static function passwordResetLanguages(): array
    {
        return [
            'fr' => ['fr', 'Ce mot de passe figure dans une liste de mots de passe divulgués. Choisissez un autre mot de passe, unique à AutoSûr.',
                'Au moins 8 caractères, dont une majuscule, une minuscule et un chiffre.'],
            'en' => ['en', 'This password appears in a list of exposed passwords. Choose a different password that you only use for AutoSûr.',
                'At least 8 characters, including an uppercase letter, a lowercase letter and a number.'],
        ];
    }

    #[DataProvider('passwordResetLanguages')]
    public function test_client_can_retry_a_password_reset_after_a_compromised_password_is_rejected(
        string $locale, string $message, string $guidance
    ): void {
        $this->app->instance('env', 'production');
        $client = User::factory()->create();
        $clientHash = $client->password;
        $token = Password::createToken($client);
        $csrf = bin2hex(random_bytes(20));
        $listedPassword = 'Recette-QA-2397';
        $listedHash = strtoupper(sha1($listedPassword));
        $newPassword = 'Creer-Acces-Autosur-QA-6307';
        $newHash = strtoupper(sha1($newPassword));
        $range = 'https://api.pwnedpasswords.com/range/';
        Http::preventStrayRequests();
        Http::fake([
            $range.substr($listedHash, 0, 5) => Http::response(substr($listedHash, 5).':1'),
            $range.substr($newHash, 0, 5) => Http::response(substr($newHash, 5).':0'),
        ]);

        $page = route('password.reset', ['token' => $token, 'email' => $client->email]);
        $form = ['_token' => $csrf, 'token' => $token, 'email' => $client->email];
        $this->withSession(['locale' => $locale, '_token' => $csrf])->from($page)
            ->post(route('password.store'), $form + ['password' => $listedPassword, 'password_confirmation' => $listedPassword])
            ->assertRedirect($page)
            ->assertSessionHasErrors(['password' => $message])
            ->assertSessionHasInput('email', $client->email)
            ->assertSessionMissing('_old_input.password')
            ->assertSessionMissing('_old_input.password_confirmation');
        $this->assertSame($clientHash, $client->refresh()->password);
        $this->get($page)->assertOk()->assertSeeText($message)->assertSeeText($guidance)
            ->assertSee('aria-describedby="reset-password-error reset-password-help"', false);

        $this->post(route('password.store'), $form + ['password' => $newPassword, 'password_confirmation' => $newPassword])
            ->assertSessionHasNoErrors()->assertRedirect(route('client.login'));
        $this->assertTrue(Hash::check($newPassword, $client->refresh()->password));
        Http::assertSentCount(2);
    }

    public function test_registration_and_resend_use_sendmail_on_the_plesk_local_relay_configuration(): void
    {
        $this->useRefusingSmtp();
        $sendmail = new ArrayTransport;
        Mail::extend('verification-sendmail-test', fn () => $sendmail);
        config([
            'mail.contact_mailer' => 'contact_relay',
            'mail.mailers.contact_relay.transport' => 'refusing-smtp',
            'mail.mailers.sendmail.transport' => 'verification-sendmail-test',
        ]);

        $this->post(route('client.register.store'), $this->registration())->assertRedirect('/dashboard');
        $client = User::where('email', 'registration@example.test')->firstOrFail();
        $this->assertAuthenticatedAs($client);
        $this->assertFalse($client->hasVerifiedEmail());
        $this->from(route('verification.notice'))->post(route('verification.send'))
            ->assertRedirect(route('verification.notice'))->assertSessionHas('status', 'verification-link-sent');
        $this->assertCount(2, $sendmail->messages());
        $mail = $sendmail->messages()->first()->getOriginalMessage();
        $this->assertSame('contact@myautosur.bj', $mail->getFrom()[0]->getAddress());
        $this->assertSame($client->email, $mail->getTo()[0]->getAddress());
    }

    public function test_a_mail_outage_keeps_the_account_unverified_and_offers_a_retry(): void
    {
        $this->useRefusingSmtp();
        config(['mail.contact_mailer' => null]);

        $this->post(route('client.register.store'), $this->registration())->assertRedirect(route('verification.notice'));
        $client = User::where('email', 'registration@example.test')->firstOrFail();
        $this->assertAuthenticatedAs($client);
        $this->assertFalse($client->hasVerifiedEmail());
        $this->get(route('verification.notice'))->assertOk()->assertSeeText(__('client_portal.verify_delivery_failed'));
        $this->from(route('verification.notice'))->post(route('verification.send'))
            ->assertRedirect(route('verification.notice'))->assertSessionMissing('status');
        $this->get(route('verification.notice'))->assertOk()->assertSeeText(__('client_portal.verify_delivery_failed'));
        $this->get(route('vehicles.create'))->assertRedirect(route('verification.notice'));
        $this->assertDatabaseCount('users', 1);
    }

    public function test_the_verification_email_uses_the_language_selected_in_the_client_portal(): void
    {
        config(['mail.default' => 'array', 'mail.contact_mailer' => null]);
        $transport = Mail::mailer('array')->getSymfonyTransport();
        $client = User::factory()->unverified()->create(['role' => 'client']);
        $translations = [
            'fr' => [
                'Vérifier votre adresse e-mail',
                'Bonjour !',
                'Cliquez sur le bouton ci-dessous pour confirmer votre adresse e-mail.',
                'Si cette inscription ne vient pas de vous, ignorez ce message.',
                'Cordialement,',
                'Si le bouton « Vérifier votre adresse e-mail » ne fonctionne pas',
                'Tous droits réservés.',
            ],
            'en' => [
                'Verify Email Address',
                'Hello!',
                'Please click the button below to verify your email address.',
                'If you did not create an account, no further action is required.',
                'Regards,',
                'If you\'re having trouble clicking the "Verify Email Address" button',
                'All rights reserved.',
            ],
        ];

        foreach ($translations as $locale => $lines) {
            $this->actingAs($client)->withSession(['locale' => $locale])->from(route('verification.notice'))
                ->post(route('verification.send'))->assertRedirect(route('verification.notice'))
                ->assertSessionHas('status', 'verification-link-sent');

            $email = $transport->messages()->last()->getOriginalMessage();
            $this->assertSame($lines[0], $email->getSubject());
            $html = html_entity_decode(strip_tags($email->getHtmlBody()), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $text = html_entity_decode($email->getTextBody(), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            foreach ($lines as $line) {
                $this->assertStringContainsString($line, $html);
                $this->assertStringContainsString($line, $text);
            }
        }
    }

    public function test_activation_defaults_to_french_even_when_the_server_locale_is_english(): void
    {
        config(['mail.default' => 'array', 'mail.contact_mailer' => null, 'app.locale' => 'en']);
        $transport = Mail::mailer('array')->getSymfonyTransport();

        $this->post(route('client.register.store'), $this->registration())->assertRedirect('/dashboard');
        $this->from(route('verification.notice'))->post(route('verification.send'))
            ->assertRedirect(route('verification.notice'))->assertSessionHas('status', 'verification-link-sent');

        $this->assertCount(2, $transport->messages());
        foreach ($transport->messages() as $message) {
            $email = $message->getOriginalMessage();
            $this->assertSame('Vérifier votre adresse e-mail', $email->getSubject());
            $this->assertStringContainsString('Bonjour !', $email->getTextBody());
        }
    }

    public function test_an_activation_link_opened_as_a_guest_resumes_after_client_login(): void
    {
        $client = User::factory()->unverified()->create(['role' => 'client']);
        $link = (new VerifyAccountEmail)->toMail($client)->actionUrl;

        $this->get($link)->assertRedirect(route('client.login'))->assertSessionHas('url.intended', $link);
        $this->assertGuest();
        $this->assertFalse($client->fresh()->hasVerifiedEmail());

        $this->post(route('client.login.store'), ['email' => $client->email, 'password' => 'password'])
            ->assertRedirect($link)->assertSessionMissing('url.intended');
        $this->get($link)->assertRedirect(route('dashboard').'?verified=1');

        $this->assertTrue($client->fresh()->hasVerifiedEmail());
        $this->get(route('verification.notice'))->assertRedirect(route('dashboard'));
        $this->get(route('client.dashboard'))->assertOk();
    }

    public function test_a_link_for_a_different_client_is_discarded_at_login(): void
    {
        $recipient = User::factory()->unverified()->create(['role' => 'client']);
        $client = User::factory()->unverified()->create(['role' => 'client']);
        $link = (new VerifyAccountEmail)->toMail($recipient)->actionUrl;

        $this->get($link)->assertRedirect(route('client.login'));
        $this->post(route('client.login.store'), ['email' => $client->email, 'password' => 'password'])
            ->assertRedirect(route('client.dashboard'))->assertSessionMissing('url.intended');
        $this->get(route('client.dashboard'))->assertRedirect(route('verification.notice'));
        $this->assertFalse($recipient->fresh()->hasVerifiedEmail());
        $this->assertFalse($client->fresh()->hasVerifiedEmail());
    }

    public function test_an_expired_link_leaves_the_client_on_the_verification_path(): void
    {
        $client = User::factory()->unverified()->create(['role' => 'client']);
        $link = URL::temporarySignedRoute('verification.verify', now()->subMinute(), [
            'id' => $client->getKey(),
            'hash' => sha1($client->getEmailForVerification()),
        ]);

        $this->get($link)->assertRedirect(route('client.login'));
        $this->post(route('client.login.store'), ['email' => $client->email, 'password' => 'password'])
            ->assertRedirect(route('client.dashboard'))->assertSessionMissing('url.intended');
        $this->get(route('client.dashboard'))->assertRedirect(route('verification.notice'));
        $this->assertFalse($client->fresh()->hasVerifiedEmail());
    }

    private function useRefusingSmtp(): void
    {
        config([
            'mail.default' => 'refusing-smtp',
            'mail.mailers.refusing-smtp' => ['transport' => 'refusing-smtp'],
        ]);
        Mail::extend('refusing-smtp', fn () => new class extends AbstractTransport
        {
            public function __toString(): string
            {
                return 'refusing-smtp';
            }

            protected function doSend(SentMessage $message): void
            {
                throw new TransportException('SMTP 451');
            }
        });
    }

    private function registration(): array
    {
        return [
            'name' => 'Client de recette',
            'email' => 'registration@example.test',
            'phone' => '0197000069',
            'password' => 'Recette-Client2026',
            'password_confirmation' => 'Recette-Client2026',
        ];
    }
}
