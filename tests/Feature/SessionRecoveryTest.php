<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\Mail;

class SessionRecoveryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Laravel otherwise skips CSRF checks when running the feature suite.
        $this->app->instance('env', 'local');
    }

    public function test_expired_public_form_offers_a_safe_get_link_and_never_sends_the_message(): void
    {
        Mail::fake();

        $this->post(route('public.contact.submit'), ['_token' => 'expired', 'message' => 'Demande de recette'])
            ->assertStatus(419)
            ->assertSeeText('Votre session a expiré')
            ->assertSeeText('Rouvrir le formulaire')
            ->assertSee('href="/contact#formulaire-contact"', false)
            ->assertDontSeeText('Demande de recette');

        Mail::assertNothingOutgoing();
    }

    public function test_expired_logout_redirects_only_an_already_signed_out_visitor(): void
    {
        $this->from(route('admin.dashboard'))->post(route('logout'), ['_token' => 'expired'])
            ->assertStatus(303)
            ->assertRedirect(route('admin.login'));

        $this->from('https://another.example/admin')->post(route('logout'), ['_token' => 'expired'])
            ->assertStatus(303)
            ->assertRedirect(route('client.login'));

        $client = User::factory()->create();
        $this->actingAs($client)->post(route('logout'), ['_token' => 'expired'])
            ->assertStatus(419)
            ->assertSeeText('Retour à mon espace');
        $this->assertAuthenticatedAs($client);
    }

    public function test_expired_forms_keep_the_correct_portal_and_language_and_json_stays_json(): void
    {
        $this->withSession(['locale' => 'en'])->post(route('partner.login.store'), ['_token' => 'expired'])
            ->assertStatus(419)
            ->assertSeeText('Your session has expired')
            ->assertSee('href="/partner/login"', false);

        $this->postJson(route('client.login.store'), ['_token' => 'expired'])
            ->assertStatus(419)
            ->assertJsonStructure(['message']);
    }
}
