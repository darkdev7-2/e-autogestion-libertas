<?php

namespace Tests\Feature;

use App\Models\CommercialClientSubmission;
use App\Models\User;
use App\Notifications\EmailLoginCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ClientPhoneAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_sms_links_are_hidden_and_public_signup_requires_an_email_while_paused(): void
    {
        foreach (['fr', 'en'] as $locale) {
            $this->withSession(['locale' => $locale]);
            foreach (['client.login', 'client.password.request'] as $route) {
                $this->get(route($route))->assertOk()->assertDontSee('/client/acces-telephone', false)
                    ->assertDontSeeText(__('client_phone.link'));
            }
            $page = $this->get(route('client.register'))->assertOk()
                ->assertDontSeeText(__('client_phone.optional_email'))
                ->assertSeeText(__('client_portal.registration_verify'))->assertDontSeeText('SMS');
            $this->assertMatchesRegularExpression('/<input[^>]+name="email"[^>]+\brequired\b/', $page->getContent());
        }

        $this->post(route('client.register.store'), [
            'name' => 'Awa Démo', 'phone' => '0197123456', 'email' => '',
            'password' => 'Phone-Test2026', 'password_confirmation' => 'Phone-Test2026',
        ])->assertSessionHasErrors('email');
        $this->assertDatabaseCount('users', 0);
        $this->assertGuest();
    }

    public function test_paused_phone_access_cannot_send_or_validate_codes_even_with_a_provider(): void
    {
        Notification::fake();
        $this->sms();
        config(['auth.client_sms_login' => false]);
        $client = User::factory()->unverified()->create(['email' => null, 'phone' => '0197123456']);
        $login = route('client.login');
        foreach (['client.phone.access', 'client.phone.code'] as $route) {
            $this->get(route($route))->assertRedirect($login);
        }
        $this->post(route('client.phone.send'), ['phone' => $client->phone])->assertRedirect($login);
        $this->post(route('client.phone.reset'), ['code' => '123456'])->assertRedirect($login);
        $this->post($login, ['email' => $client->phone, 'password' => 'password'])
            ->assertRedirect($login)->assertSessionHasErrors('email');
        $this->get($login)->assertSeeText(__('client_phone.email_required'));
        $this->assertGuest();
        $this->assertNull($client->refresh()->phone_verified_at);
        Http::assertNothingSent();
        Notification::assertNothingSent();
    }

    public function test_pausing_sms_blocks_existing_challenges_and_resends(): void
    {
        $this->sms();
        $client = User::factory()->unverified()->create(['email' => null, 'phone' => '0197123456']);
        $this->post(route('client.login.store'), ['email' => $client->phone, 'password' => 'password'])
            ->assertRedirect(route('client.login.challenge'));
        $code = $this->code();
        config(['auth.client_sms_login' => false]);
        $this->travel(61)->seconds();
        $this->post(route('client.login.challenge.resend'))->assertRedirect(route('client.login'));
        $this->post(route('client.login.challenge.verify'), ['code' => $code])->assertRedirect(route('client.login'));
        Http::assertSentCount(1);
        $this->assertGuest();
        $this->assertNull($client->refresh()->phone_verified_at);
    }

    public function test_a_phone_identifier_still_sends_the_login_code_by_email(): void
    {
        Http::fake();
        Notification::fake();
        $client = User::factory()->create(['phone' => '0197123456']);
        $this->post(route('client.login.store'), ['email' => '+2290197123456', 'password' => 'password'])
            ->assertRedirect(route('client.login.challenge'));
        $this->get(route('client.login.challenge'))->assertOk()->assertSeeText(__('client_login_code.label'))
            ->assertDontSeeText('SMS');
        Notification::assertSentTo($client, EmailLoginCode::class);
        Http::assertNothingSent();
        $this->assertGuest();
    }

    public function test_admin_and_commercial_keep_email_optional_without_promising_sms(): void
    {
        Notification::fake();
        $this->actingAs(User::factory()->create(['role' => 'admin']))->get('/admin/clients/create')
            ->assertOk()->assertSeeText(__('client_phone.optional_email'))->assertDontSeeText('par SMS');
        $this->post('/admin/clients', ['name' => 'Awa Démo', 'phone' => '0197123456'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('users', ['role' => 'client', 'phone' => '0197123456', 'email' => null]);
        $this->actingAs(User::factory()->create(['role' => 'commercial']))->get('/commercial/clients/create')
            ->assertOk()->assertSeeText(__('client_phone.optional_email'))->assertDontSeeText('par SMS');
        Notification::assertNothingSent();
    }

    public function test_phone_access_link_is_in_the_client_panel_after_the_form(): void
    {
        config(['auth.client_sms_login' => true]);
        foreach (['client.login', 'client.password.request'] as $route) {
            $this->get(route($route))->assertOk()->assertSeeInOrder([
                'class="client-access-panel"',
                '</form>',
                'href="'.route('client.phone.access').'"',
                '</section>',
            ], false);
        }
    }

    private function sms(): void
    {
        config(['auth.client_sms_login' => true]);
        config(['services.twilio.sid' => 'ACtest', 'services.twilio.token' => 'test', 'services.twilio.from' => '+2290197000000']);
        Http::fake(['api.twilio.com/*' => Http::response(['sid' => 'SMtest'], 201)]);
    }

    private function code(): string
    {
        $request = Http::recorded()->last()[0];
        $this->assertSame('+2290197123456', $request['To']);
        preg_match('/\b[0-9]{6}\b/', $request['Body'], $match);
        return $match[0];
    }

    public function test_phone_registration_requires_sms_and_supports_local_and_international_login(): void
    {
        Notification::fake();
        $this->sms();
        $password = 'Phone-Test2026';
        $this->post('/client/register', [
            'name' => 'Awa Démo', 'phone' => '01 97 12 34 56',
            'password' => $password, 'password_confirmation' => $password,
        ])->assertRedirect(route('client.login.challenge'));
        $this->assertGuest();
        $user = User::whereNull('email')->sole();
        $this->assertNull($user->email_verified_at);
        $this->post(route('client.login.challenge.verify'), ['code' => 'wrong'])->assertSessionHasErrors('code');
        $this->assertGuest();
        $this->post(route('client.login.challenge.verify'), ['code' => $this->code()])->assertRedirect(route('client.dashboard'));
        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->refresh()->phone_verified_at);
        $this->get('/app/tableau-de-bord')->assertOk();
        $this->get('/vehicles/create')->assertOk();
        $this->get('/documents/create')->assertOk();
        $this->get('/profile')->assertOk();
        $this->post('/logout');
        $this->post('/client/login', ['email' => '+229 01 97 12 34 56', 'password' => $password])
            ->assertRedirect(route('client.login.challenge'));
        $this->assertGuest();
        $this->post(route('client.login.challenge.verify'), ['code' => $this->code()])->assertRedirect(route('client.dashboard'));
        $this->assertAuthenticatedAs($user);
        Notification::assertNothingSent();
    }

    public function test_admin_creates_without_email_and_client_sets_password_only_after_sms(): void
    {
        Notification::fake();
        $this->sms();
        $this->actingAs(User::factory()->create(['role' => 'admin']))->post('/admin/clients', [
            'name' => 'Awa Démo', 'phone' => '0197123456', 'email' => '',
        ])->assertSessionHasNoErrors();
        $user = User::whereNull('email')->sole();
        $this->get('/admin/clients/'.$user->id)->assertOk();
        $this->post('/admin/clients', ['name' => 'Doublon', 'phone' => '2290197123456'])->assertSessionHasErrors('phone');
        $this->post('/logout');
        $this->post('/client/acces-telephone', ['phone' => '+2290197123456'])->assertRedirect('/client/acces-telephone/code');
        $password = 'Phone-Test2026';
        $data = ['password' => $password, 'password_confirmation' => $password, 'code' => $this->code()];
        $this->post('/client/acces-telephone/code', $data)->assertRedirect(route('client.login'));
        $this->assertGuest();
        $this->assertNotNull($user->refresh()->phone_verified_at);
        $this->post('/client/acces-telephone/code', $data)->assertSessionHasErrors('code');
        $this->post('/client/login', ['email' => '0197123456', 'password' => $password])->assertRedirect(route('client.login.challenge'));
        $this->post(route('client.login.challenge.verify'), ['code' => $this->code()])->assertRedirect(route('client.dashboard'));
        $this->assertAuthenticatedAs($user);
        Notification::assertNothingSent();
    }

    public function test_approval_without_email_creates_one_linked_vehicle_and_no_invitation(): void
    {
        Notification::fake();
        $commercial = User::factory()->create(['role' => 'commercial']);
        $this->actingAs($commercial)->post('/commercial/clients', [
            'last_name' => 'Awa', 'first_names' => 'Démo', 'phone' => '0197123456',
            'type_vehicule' => 'moto', 'make' => 'Honda', 'model' => 'Wave', 'immatriculation' => 'BJ-987',
        ])->assertSessionHasNoErrors();
        $submission = CommercialClientSubmission::sole();
        $admin = User::factory()->create(['role' => 'admin']);
        $path = route('admin.commercials.submissions.approve', $submission);
        $this->actingAs($admin)->post($path)->assertSessionHas('success');
        $this->post($path)->assertSessionHasNoErrors();
        $user = User::whereNull('email')->sole();
        $this->assertDatabaseHas('vehicles', ['user_id' => $user->id, 'type_vehicule' => 'moto']);
        $this->assertDatabaseCount('vehicles', 1);
        $this->assertDatabaseHas('commercial_attributions', ['client_id' => $user->id, 'commercial_id' => $commercial->id, 'activated_at' => null]);
        Notification::assertNothingSent();
    }

    public function test_no_sms_configuration_cannot_unlock_a_client_or_replace_email_authentication(): void
    {
        config(['auth.client_sms_login' => true]);
        Http::fake();
        config(['services.twilio.sid' => '', 'services.twilio.token' => '', 'services.twilio.from' => '']);
        $user = User::factory()->unverified()->create(['email' => null, 'phone' => '0197123456']);
        $this->post('/client/login', ['email' => $user->phone, 'password' => 'password'])->assertSessionHasErrors('code');
        $this->assertGuest();
        $this->assertNull($user->refresh()->phone_verified_at);
        Http::assertNothingSent();
        $this->sms();
        $mailUser = User::factory()->create(['phone' => '0197123457']);
        $this->post('/client/acces-telephone', ['phone' => $mailUser->phone]);
        Http::assertNothingSent();
        $this->assertGuest();
    }

    public function test_phone_only_profile_and_contact_search_work_without_an_email(): void
    {
        $client = User::factory()->unverified()->create(['email' => null, 'phone' => '0197123456', 'phone_verified_at' => now()]);
        $this->actingAs($client)->patch('/profile', ['name' => 'Compte Démo', 'phone' => '0197123456'])->assertSessionHasNoErrors();
        $this->patch('/profile', ['name' => 'Compte Démo', 'phone' => '0197123457'])->assertSessionHasErrors('phone');
        $this->assertSame('0197123456', $client->refresh()->phone);
        $this->get('/app/preferences/notifications')->assertOk()->assertSee('Ajouter une adresse e-mail');
        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get('/admin/clients?search=%2B229%2001%2097%2012%2034%2056')->assertOk()->assertSee('Compte Démo');
    }

    public function test_phone_setup_code_is_invalid_after_the_number_changes(): void
    {
        $this->sms();
        $client = User::factory()->unverified()->create(['email' => null, 'phone' => '0197123456']);
        $this->post('/client/acces-telephone', ['phone' => '0197123456'])->assertRedirect('/client/acces-telephone/code');
        $code = $this->code();
        $client->update(['phone' => '0197123457']);
        $this->post('/client/acces-telephone/code', [
            'code' => $code, 'password' => 'Phone-Test2026', 'password_confirmation' => 'Phone-Test2026',
        ])->assertSessionHasErrors('code');
        $this->assertNull($client->refresh()->phone_verified_at);
    }

    public function test_an_expired_sms_cannot_activate_a_client(): void
    {
        $this->sms();
        $client = User::factory()->unverified()->create(['email' => null, 'phone' => '0197123456']);
        $this->post('/client/login', ['email' => $client->phone, 'password' => 'password'])->assertRedirect(route('client.login.challenge'));
        $this->travel(11)->minutes();
        $this->post(route('client.login.challenge.verify'), ['code' => $this->code()])->assertSessionHasErrors('code');
        $this->assertGuest();
        $this->assertNull($client->refresh()->phone_verified_at);
    }

    public function test_a_professional_account_still_requires_an_email(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']))->post('/admin/users', [
            'name' => 'Collaborateur Démo', 'role' => 'collaborateur', 'phone' => '0197123456',
            'password' => 'Phone-Test2026', 'password_confirmation' => 'Phone-Test2026',
        ])->assertSessionHasErrors('email');
    }
}
