<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\EmailLoginCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Tests\Concerns\ReadsLoginEmailCode;

class ClientBrowserVerificationTest extends TestCase
{
    use RefreshDatabase;
    use ReadsLoginEmailCode;

    private const LOGIN = '/client/login';

    private const CHALLENGE = '/client/verification-connexion';

    public function test_a_verified_client_requires_an_email_code_in_a_new_browser(): void
    {
        Notification::fake();
        $client = User::factory()->create();

        $this->post(self::LOGIN, ['email' => $client->email, 'password' => 'password', 'remember' => 'on'])
            ->assertRedirect(self::CHALLENGE);
        $this->assertGuest();
        $this->get(route('client.dashboard'))->assertRedirect(self::LOGIN);

        $page = $this->get(self::CHALLENGE)->assertOk()->assertSee('Vérifiez cette connexion');
        $this->assertStringContainsString('no-store', $page->headers->get('Cache-Control'));
        $code = $this->sentLoginEmailCode($client);
        $this->post(self::CHALLENGE, ['code' => $code, 'trust_browser' => 1])
            ->assertRedirect(route('client.dashboard'))
            ->assertCookie('autosur_client_browser');
        $this->assertAuthenticatedAs($client);
    }

    public function test_a_wrong_client_password_does_not_send_a_code(): void
    {
        Notification::fake();
        $client = User::factory()->create();
        $this->from(self::LOGIN)->post(self::LOGIN, ['email' => $client->email, 'password' => 'wrong'])->assertSessionHasErrors('email');
        Notification::assertNothingSent();

        $this->assertGuest();
    }

    public function test_a_recognized_browser_skips_the_challenge_after_logout(): void
    {
        Notification::fake();
        $client = User::factory()->create();
        $credentials = ['email' => $client->email, 'password' => 'password'];
        $this->post(self::LOGIN, $credentials)->assertRedirect(self::CHALLENGE);
        $response = $this->post(self::CHALLENGE, ['code' => $this->sentLoginEmailCode($client), 'trust_browser' => 1]);
        $cookie = $response->getCookie('autosur_client_browser', decrypt: false);
        $this->assertNotNull($cookie);
        $this->assertTrue($cookie->isHttpOnly());

        $this->post('/logout')->assertRedirect(self::LOGIN);
        Auth::forgetGuards();
        $this->withUnencryptedCookie($cookie->getName(), $cookie->getValue())
            ->post(self::LOGIN, $credentials)->assertRedirect(route('client.dashboard'));
        Notification::assertSentToTimes($client, EmailLoginCode::class, 1);
    }

    public function test_a_new_code_replaces_the_old_one_and_a_successful_code_cannot_be_reused(): void
    {
        Notification::fake();
        $client = User::factory()->create();
        $this->post(self::LOGIN, ['email' => $client->email, 'password' => 'password'])->assertRedirect(self::CHALLENGE);
        $original = $this->sentLoginEmailCode($client);
        $this->post(self::CHALLENGE.'/renvoyer')->assertSessionHasErrors(['code' => __('client_login_code.send_wait')]);
        Notification::assertSentToTimes($client, EmailLoginCode::class, 1);

        $this->travel(61)->seconds();
        $this->post(self::CHALLENGE.'/renvoyer')->assertSessionHas('status', __('client_login_code.sent'));
        $new = $this->sentLoginEmailCode($client);
        $this->assertNotSame($original, $new);
        $this->post(self::CHALLENGE, ['code' => $original])->assertSessionHasErrors('code');
        $this->assertGuest();
        $this->post(self::CHALLENGE, ['code' => $new])->assertRedirect(route('client.dashboard'))
            ->assertCookieMissing('autosur_client_browser');
        $this->post('/logout')->assertRedirect(self::LOGIN);
        $this->post(self::CHALLENGE, ['code' => $new])->assertRedirect(self::LOGIN);
        $this->assertGuest();
    }

    public function test_expiration_blocks_the_code_but_allows_resend_while_the_challenge_is_pending(): void
    {
        Notification::fake();
        $client = User::factory()->create();
        $this->post(self::LOGIN, ['email' => $client->email, 'password' => 'password'])->assertRedirect(self::CHALLENGE);
        $code = $this->sentLoginEmailCode($client);

        $this->travel(11)->minutes();
        $this->post(self::CHALLENGE, ['code' => $code])->assertSessionHasErrors(['code' => __('client_login_code.invalid')]);
        $this->post(self::CHALLENGE.'/renvoyer')->assertSessionHas('status', __('client_login_code.sent'));

        $this->travel(5)->minutes();
        $this->post(self::CHALLENGE, ['code' => $this->sentLoginEmailCode($client)])->assertRedirect(self::LOGIN);
        $this->assertGuest();
    }

    public function test_bad_codes_are_limited_even_when_a_new_code_is_requested(): void
    {
        Notification::fake();
        $client = User::factory()->create();
        $this->post(self::LOGIN, ['email' => $client->email, 'password' => 'password'])->assertRedirect(self::CHALLENGE);
        for ($i = 0; $i < 5; $i++) {
            $this->post(self::CHALLENGE, ['code' => 'incorrect'])->assertSessionHasErrors(['code' => __('client_login_code.invalid')]);
        }

        $this->travel(61)->seconds();
        $this->post(self::CHALLENGE.'/renvoyer')->assertSessionHas('status', __('client_login_code.sent'));
        $this->post(self::CHALLENGE, ['code' => $this->sentLoginEmailCode($client)])
            ->assertSessionHasErrors(['code' => __('client_login_code.verify_limited')]);
        $this->assertGuest();
        $this->travel(61)->seconds();
        $this->post(self::CHALLENGE.'/renvoyer')->assertSessionHas('status', __('client_login_code.sent'));
        $this->travel(61)->seconds();
        $this->post(self::CHALLENGE.'/renvoyer')->assertSessionHasErrors(['code' => __('client_login_code.send_limited')]);
        Notification::assertSentToTimes($client, EmailLoginCode::class, 3);
    }

    public function test_password_changes_invalidate_both_pending_codes_and_remembered_browsers(): void
    {
        Notification::fake();
        $client = User::factory()->create();
        $credentials = ['email' => $client->email, 'password' => 'password'];
        $this->post(self::LOGIN, $credentials)->assertRedirect(self::CHALLENGE);
        $response = $this->post(self::CHALLENGE, ['code' => $this->sentLoginEmailCode($client), 'trust_browser' => 1]);
        $cookie = $response->getCookie('autosur_client_browser', decrypt: false);
        $this->assertNotNull($cookie);
        $this->post('/logout');
        Auth::forgetGuards();

        $client->update(['password' => 'changed-password-1']);
        $this->withUnencryptedCookie($cookie->getName(), $cookie->getValue())
            ->post(self::LOGIN, array_replace($credentials, ['password' => 'changed-password-1']))->assertRedirect(self::CHALLENGE);
        $client->update(['password' => 'changed-password-2']);
        $this->post(self::CHALLENGE, ['code' => $this->sentLoginEmailCode($client)])->assertRedirect(self::LOGIN);
        $this->assertGuest();
    }

    public function test_an_old_remember_me_cookie_cannot_bypass_the_challenge(): void
    {
        $client = User::factory()->create(['remember_token' => 'existing-remember-token']);
        $recaller = implode('|', [$client->getKey(), $client->getRememberToken(), $client->getAuthPassword()]);
        $recallerName = Auth::guard('web')->getRecallerName();
        $this->withCookie($recallerName, $recaller)->get(route('client.dashboard'))->assertRedirect(self::LOGIN);
        $this->assertGuest();

        Auth::forgetGuards();
        $this->get(route('profile.edit'))->assertRedirect(self::LOGIN);
        $this->assertGuest();
    }

    public function test_an_unverified_login_only_grants_access_to_the_existing_activation_flow(): void
    {
        Notification::fake();
        $client = User::factory()->unverified()->create();
        $this->post(self::LOGIN, ['email' => $client->email, 'password' => 'password'])->assertRedirect(route('client.dashboard'));
        $this->get(route('documents.index'))->assertRedirect(route('verification.notice'));
        $this->get(route('profile.edit'))->assertRedirect(route('verification.notice'));
        $this->get(route('verification.notice'))->assertOk();
        Notification::assertNothingSent();
    }

    public function test_the_mail_is_rendered_in_the_selected_language_and_delivered_to_the_client(): void
    {
        config(['mail.default' => 'array', 'mail.contact_mailer' => null]);
        $client = User::factory()->create();
        $this->withSession(['locale' => 'en'])->post(self::LOGIN, ['email' => $client->email, 'password' => 'password'])
            ->assertRedirect(self::CHALLENGE);
        $email = Mail::mailer('array')->getSymfonyTransport()->messages()->sole()->getOriginalMessage();
        $this->assertSame($client->email, $email->getTo()[0]->getAddress());
        $this->assertSame('AutoSûr — Your sign-in code', $email->getSubject());
        $this->assertMatchesRegularExpression('/Your sign-in code is [0-9]{6}/', $email->getTextBody());
        $this->get(self::CHALLENGE)->assertOk()->assertSee('Verify this sign-in');
    }

    public function test_a_delivery_failure_keeps_the_client_signed_out_and_does_not_fall_back_to_log(): void
    {
        config(['mail.default' => 'failover', 'mail.contact_mailer' => null]);
        Mail::extend('smtp', fn () => new class extends AbstractTransport
        {
            public function __toString(): string
            {
                return 'smtp://refusing.test';
            }

            protected function doSend(SentMessage $message): void
            {
                throw new TransportException('Delivery refused');
            }
        });

        $client = User::factory()->create();
        $this->post(self::LOGIN, ['email' => $client->email, 'password' => 'password'])
            ->assertRedirect(self::CHALLENGE)->assertSessionHasErrors(['code' => __('client_login_code.mail_failed')]);
        $this->assertGuest();
        $this->get(self::CHALLENGE)->assertOk()->assertSee('Le code n’a pas pu être envoyé');
    }
}
