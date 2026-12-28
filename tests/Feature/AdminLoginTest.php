<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\ReadsLoginEmailCode;
use Tests\TestCase;

class AdminLoginTest extends TestCase
{
    use RefreshDatabase;
    use ReadsLoginEmailCode;

    public function test_admin_login_has_its_own_layout_and_links_to_admin_password_recovery(): void
    {
        $this->get(route('admin.login'))->assertOk()
            ->assertViewIs('auth.admin-login')
            ->assertSee('admin-login.css')
            ->assertSee('assets/css/outfit.css')
            ->assertSee(route('admin.login.store'))
            ->assertSee(route('admin.password.request'))
            ->assertDontSee('Clients actifs');

        $this->get(route('admin.password.request'))->assertOk()
            ->assertViewIs('auth.admin-forgot-password')
            ->assertSee(route('admin.password.email'))
            ->assertSee(route('admin.login'))
            ->assertSee('assets/css/outfit.css')
            ->assertSee('assets/css/admin-login.css')
            ->assertSee('admin-login-brand');

        foreach (['partner.login', 'commercial.login'] as $route) {
            $this->get(route($route))->assertOk()->assertViewIs('auth.login')->assertDontSee('assets/css/outfit.css');
        }
        $this->get(route('client.login'))->assertOk()->assertViewIs('auth.client-login')->assertDontSee('assets/css/outfit.css');
        $this->get(route('client.password.request'))->assertOk()->assertDontSee('assets/css/outfit.css');
    }

    public function test_admin_recovery_sends_a_reset_notification_and_displays_the_confirmation(): void
    {
        Notification::fake();
        $admin = User::factory()->create(['role' => 'admin']);
        $form = route('admin.password.request');

        $this->from($form)->post(route('admin.password.email'), ['email' => 'invalide'])
            ->assertRedirect($form)->assertSessionHasErrors('email');
        $this->get($form)->assertOk()->assertSee('aria-describedby="email-error"', false);
        Notification::assertNothingSent();

        $this->from($form)->post(route('admin.password.email'), ['email' => $admin->email])
            ->assertRedirect($form)->assertSessionHas('status', __('passwords.sent'));
        Notification::assertSentTo($admin, ResetPassword::class);
        $this->get($form)->assertOk()->assertSee(__('passwords.sent'));
    }

    public function test_admin_login_preserves_phone_access_and_displays_credential_errors(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'phone' => '+2290197000077']);
        $login = route('admin.login');

        $this->from($login)->post($login, ['email' => $admin->email, 'password' => 'incorrect'])
            ->assertRedirect($login)->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->get($login)->assertOk()->assertSee(trans('auth.failed'))->assertSee('aria-invalid="true"', false);

        $this->post($login, ['email' => '+229 01 97 00 00 77', 'password' => 'password', 'remember' => '1'])
            ->assertRedirect(route('admin.mfa.show'));
        $this->assertGuest();
    }

    public function test_shared_login_redirects_commercials_to_their_dashboard_and_keeps_admin_routes_restricted(): void
    {
        Notification::fake();
        $commercial = User::factory()->create(['role' => 'commercial', 'phone' => '+2290197000078']);
        $login = route('admin.login');

        $this->from($login)->post($login, ['email' => $commercial->email, 'password' => 'incorrect'])
            ->assertRedirect($login)->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post($login, ['email' => '+229 01 97 00 00 78', 'password' => 'password'])
            ->assertRedirect(route('admin.mfa.show'));
        $this->post(route('admin.mfa.verify'), ['code' => $this->sentLoginEmailCode($commercial)])
            ->assertRedirect(route('commercial.dashboard'));
        $this->assertAuthenticatedAs($commercial);
        $this->get(route('commercial.dashboard'))->assertOk()->assertSee('Tableau de bord commercial');
        $this->get(route('admin.dashboard'))->assertForbidden();
        $this->get(route('admin.clients.index'))->assertForbidden();
    }

    public function test_shared_login_rejects_client_partner_and_inactive_commercial_accounts(): void
    {
        $login = route('admin.login');

        foreach ([['role' => 'client'], ['role' => 'partner'], ['role' => 'commercial', 'status' => 'inactive']] as $attributes) {
            $account = User::factory()->create($attributes);
            $this->from($login)->post($login, ['email' => $account->email, 'password' => 'password'])
                ->assertRedirect($login)->assertSessionHasErrors('email');
            $this->assertGuest();
        }
    }

    public function test_backoffice_pages_use_the_shared_outfit_stylesheet(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        foreach (['admin.dashboard', 'admin.payments.index', 'admin.commercials.index', 'profile.edit'] as $route) {
            $this->get(route($route))->assertOk()
                ->assertSee('assets/css/outfit.css')->assertDontSee('fonts.googleapis.com/css2?family=Source+Sans+3');
        }

        $this->get(route('documents.index', ['print' => 1]))->assertOk()->assertSee('assets/css/outfit.css');
    }
}
