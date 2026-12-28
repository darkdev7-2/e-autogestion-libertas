<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\EmailLoginCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\ReadsLoginEmailCode;

class ProfessionalLoginCodeTest extends TestCase
{
    use ReadsLoginEmailCode, RefreshDatabase;

    public static function professionalLogins(): array
    {
        return [
            'administrateur' => ['admin', '/admin/login', 'admin.dashboard'],
            'collaborateur' => ['collaborateur', '/admin/login', 'admin.dashboard'],
            'prestataire' => ['prestataire', '/admin/login', 'admin.dashboard'],
            'commercial' => ['commercial', '/commercial/login', 'commercial.dashboard'],
            'commercial depuis la connexion commune' => ['commercial', '/admin/login', 'commercial.dashboard'],
            'courtier' => ['partner', '/partner/login', 'partner.dashboard'],
        ];
    }

    #[DataProvider('professionalLogins')]
    public function test_every_professional_role_completes_a_web_login_with_an_email_code(string $role, string $login, string $dashboard): void
    {
        Notification::fake();
        $user = User::factory()->unverified()->create(['role' => $role]);

        $this->post($login, ['email' => $user->email, 'password' => 'password', 'remember' => 1])
            ->assertRedirect('/admin/two-factor');
        $this->assertGuest();
        Notification::assertSentToTimes($user, EmailLoginCode::class, 1);
        $page = $this->get('/admin/two-factor')->assertOk()->assertSee('Code reçu par e-mail');
        $this->assertStringContainsString('no-store', $page->headers->get('Cache-Control'));

        $this->post('/admin/two-factor', ['code' => $this->sentLoginEmailCode($user)])
            ->assertRedirectToRoute($dashboard)
            ->assertCookieMissing(Auth::guard('web')->getRecallerName());
        $this->assertAuthenticatedAs($user);
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        $this->get(route($dashboard))->assertOk();
    }

    public function test_the_admin_api_requires_a_one_time_email_challenge(): void
    {
        Notification::fake();
        $admin = User::factory()->create(['role' => 'admin']);
        $login = ['email' => $admin->email, 'password' => 'password'];

        $challenge = $this->postJson('/api/v1/auth/login', $login)
            ->assertForbidden()->assertJsonPath('code', 'mfa_required')->assertJsonStructure(['challenge'])->json('challenge');
        $this->assertDatabaseCount('personal_access_tokens', 0);
        $credentials = $login + ['challenge' => $challenge, 'code' => $this->sentLoginEmailCode($admin)];
        $token = $this->postJson('/api/v1/auth/login', $credentials)->assertOk()->json('access_token');
        $this->assertGuest();
        $this->postJson('/api/v1/auth/login', $credentials)->assertUnprocessable();
        $this->withToken($token)->getJson('/api/v1/documents?vehicle_id=0')->assertOk();
    }

    public function test_a_legacy_web_session_or_a_token_issued_without_an_email_code_is_rejected(): void
    {
        $partner = User::factory()->create(['role' => 'partner']);
        $legacy = $partner->createToken('Legacy')->plainTextToken;
        $this->actingAs($partner)->get(route('partner.dashboard'))->assertRedirect('/partner/login');
        $this->assertGuest();
        Auth::forgetGuards();
        $this->withToken($legacy)->getJson('/api/v1/documents')->assertForbidden()->assertJsonPath('code', 'mfa_required');
    }

    public function test_a_staff_api_challenge_cannot_be_used_by_another_account_or_the_web(): void
    {
        Notification::fake();
        $staff = User::factory()->create(['role' => 'collaborateur']);
        $other = User::factory()->create(['role' => 'collaborateur']);
        $login = ['email' => $staff->email, 'password' => 'password'];

        $challenge = $this->postJson('/api/v1/auth/login', $login)->assertForbidden()->json('challenge');
        $code = $this->sentLoginEmailCode($staff);
        $this->postJson('/api/v1/auth/login', ['email' => $other->email, 'password' => 'password', 'challenge' => $challenge, 'code' => $code])
            ->assertUnprocessable()->assertJsonPath('code', 'mfa_invalid');
        $this->post('/admin/two-factor', ['challenge' => $challenge, 'code' => $code])->assertRedirect('/admin/login');
        $this->assertGuest();
        $this->assertDatabaseCount('personal_access_tokens', 0);
        $this->postJson('/api/v1/auth/login', $login + ['challenge' => $challenge, 'code' => $code])->assertOk();
    }

    public function test_expired_web_challenge_returns_to_the_correct_login(): void
    {
        Notification::fake();
        $partner = User::factory()->create(['role' => 'partner']);
        $this->post('/partner/login', ['email' => $partner->email, 'password' => 'password'])->assertRedirect('/admin/two-factor');
        $this->travel(16)->minutes();
        $this->get('/admin/two-factor')->assertRedirect('/partner/login');
        $this->assertGuest();
    }

    public function test_a_staff_token_stays_invalid_after_account_reactivation(): void
    {
        Notification::fake();
        $staff = User::factory()->create(['role' => 'prestataire']);
        $login = ['email' => $staff->email, 'password' => 'password'];
        $challenge = $this->postJson('/api/v1/auth/login', $login)->assertForbidden()->json('challenge');
        $token = $this->postJson('/api/v1/auth/login', $login + ['challenge' => $challenge, 'code' => $this->sentLoginEmailCode($staff)])
            ->assertOk()->json('access_token');
        $this->assertDatabaseHas('activity_logs', ['user_id' => $staff->id, 'action' => 'login']);

        $staff->update(['status' => 'inactive']);
        $staff->update(['status' => 'active']);
        $this->withToken($token)->getJson('/api/v1/documents')->assertForbidden()->assertJsonPath('code', 'mfa_required');
    }

    public function test_changing_a_professional_email_requires_verification_and_invalidates_previous_tokens(): void
    {
        Notification::fake();
        $staff = User::factory()->create(['role' => 'partner']);
        $login = ['email' => $staff->email, 'password' => 'password'];
        $challenge = $this->postJson('/api/v1/auth/login', $login)->assertForbidden()->json('challenge');
        $token = $this->postJson('/api/v1/auth/login', $login + ['challenge' => $challenge, 'code' => $this->sentLoginEmailCode($staff)])
            ->assertOk()->json('access_token');

        $staff->update(['email' => 'new-professional@example.test']);
        $this->assertFalse($staff->fresh()->hasVerifiedEmail());
        $staff->update(['email' => $login['email']]);
        $staff->markEmailAsVerified();
        $this->withToken($token)->getJson('/api/v1/documents')->assertForbidden()->assertJsonPath('code', 'mfa_required');
    }

    public function test_a_client_still_receives_an_api_token_without_a_professional_challenge(): void
    {
        $client = User::factory()->create();
        $this->postJson('/api/v1/auth/login', ['email' => $client->email, 'password' => 'password'])
            ->assertOk()->assertJsonPath('user.id', $client->id)->assertJsonStructure(['access_token', 'token_type']);
        $this->postJson('/api/v1/auth/login', ['email' => $client->email, 'password' => 'password', 'code' => 'client-value', 'challenge' => 'client-value'])
            ->assertOk()->assertJsonPath('user.id', $client->id);
    }

    public function test_an_effective_logging_transport_or_forced_recipient_cannot_receive_a_code(): void
    {
        Notification::fake();
        $admin = User::factory()->create(['role' => 'admin']);
        $login = ['email' => $admin->email, 'password' => 'password'];
        config(['mail.default' => 'smtp', 'mail.contact_mailer' => null, 'mail.mailers.smtp.url' => 'log://localhost']);
        $this->postJson('/api/v1/auth/login', $login)->assertServiceUnavailable()->assertJsonPath('code', 'mfa_delivery_failed');

        config(['mail.mailers.smtp.url' => null, 'mail.to' => ['address' => 'wrong-mailbox@example.test']]);
        $this->postJson('/api/v1/auth/login', $login)->assertServiceUnavailable()->assertJsonPath('code', 'mfa_delivery_failed');
        Notification::assertNothingSent();
    }

    public function test_security_headers_apply_to_pages_and_api_errors(): void
    {
        $response = $this->get('/admin/login')->assertOk();
        $response->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=(self)')
            ->assertHeaderMissing('Strict-Transport-Security');
        $this->assertStringContainsString("frame-ancestors 'none'", $response->headers->get('Content-Security-Policy'));

        $this->getJson('https://localhost/api/v1/documents')->assertUnauthorized()
            ->assertHeader('Strict-Transport-Security', 'max-age=31536000')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->get('/admin/two-factor')->assertRedirect('/admin/login')
            ->assertHeader('Referrer-Policy', 'no-referrer')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->get('/page-absente-pour-la-recette')->assertNotFound()->assertHeader('X-Frame-Options', 'DENY');
    }
}
