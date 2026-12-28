<?php

namespace Tests\Feature;

use App\Models\Document;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Models\Vehicle;
use App\Notifications\VerifyAccountEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\Concerns\ReadsLoginEmailCode;

class ClientDashboardTest extends TestCase
{
    use RefreshDatabase;
    use ReadsLoginEmailCode;

    public function test_registration_guides_the_client_from_email_confirmation_to_a_vehicle_and_a_service_request(): void
    {
        Notification::fake();
        $this->get(route('client.register'))->assertOk()
            ->assertSee('class="site-header"', false)
            ->assertSeeInOrder(['Créez votre compte AutoSûr', 'Confirmer votre email', 'Ajouter votre premier véhicule']);
        $this->post(route('client.register.store'), [
            'name' => 'Client démo', 'email' => 'onboarding@example.test', 'phone' => '0197000019',
            'password' => 'Client-Test2026', 'password_confirmation' => 'Client-Test2026',
        ])->assertRedirect('/dashboard');
        $client = User::where('email', 'onboarding@example.test')->firstOrFail();
        Notification::assertSentToTimes($client, VerifyAccountEmail::class, 1);
        $this->get(route('vehicles.create'))->assertRedirect(route('verification.notice'));
        $this->get('/dashboard')->assertRedirect(route('verification.notice'));
        $this->get(route('verification.notice'))->assertOk()->assertSee('class="site-header"', false)
            ->assertSee('onboarding@example.test')->assertSee('Ajouter votre premier véhicule');
        $this->from(route('verification.notice'))->post(route('verification.send'))
            ->assertRedirect(route('verification.notice'))->assertSessionHas('status', 'verification-link-sent');
        Notification::assertSentToTimes($client, VerifyAccountEmail::class, 2);
        $link = Notification::sent($client, VerifyAccountEmail::class)->first()->toMail($client)->actionUrl;
        $this->followingRedirects()->get($link)->assertOk()->assertSee('Mon espace AutoSûr');
        $this->assertTrue($client->refresh()->hasVerifiedEmail());
        $this->get(route('client.dashboard'))->assertOk()->assertSee('Voiture')->assertSee('Moto')->assertSee('Tricycle')
            ->assertSee(route('vehicles.create', ['type_vehicule' => 'tricycle']))
            ->assertSee(route('client.requests.create', ['type_prestation' => ServiceRequest::TYPE_IMMATRICULATION]));
        $this->get(route('vehicles.create', ['type_vehicule' => 'tricycle']))->assertOk()
            ->assertSee('value="tricycle" selected', false);

        $this->post(route('vehicles.store'), [
            'make' => 'Bajaj', 'model' => 'Maxima', 'immatriculation' => 'DEMO-TRI-01', 'type_vehicule' => 'tricycle', 'statut' => 'actif',
        ])->assertSessionHasNoErrors();
        $vehicle = $client->vehicles()->firstOrFail();
        $params = ['type_prestation' => ServiceRequest::TYPE_ASSURANCE, 'vehicle_id' => $vehicle->id];
        $this->get(route('client.dashboard'))->assertOk()->assertSee('DEMO-TRI-01')
            ->assertSee(route('client.requests.create', $params));
        $this->get(route('client.requests.create', $params))->assertOk()
            ->assertSee('value="assurance" selected', false)
            ->assertSee('value="'.$vehicle->id.'" selected', false)
            ->assertSeeText('Tricycle · DEMO-TRI-01');
        $this->post(route('client.requests.store'), $params + ['description' => 'Besoin de renouveler mon assurance.'])
            ->assertRedirect(route('client.requests.index'));
        $this->assertDatabaseHas('service_requests', $params + ['user_id' => $client->id, 'status' => ServiceRequest::STATUS_PENDING]);
        $this->get(route('client.dashboard'))->assertOk()->assertSee('Demandes en cours')
            ->assertSee(route('client.requests.show', $client->serviceRequests()->firstOrFail()));
    }

    public function test_service_shortcuts_only_preselect_known_services_and_owned_vehicles(): void
    {
        $foreign = Vehicle::factory()->create(['immatriculation' => 'OTHER-CLIENT']);
        $this->actingAs(User::factory()->create())->get(route('client.requests.create', [
            'type_prestation' => 'unknown', 'vehicle_id' => $foreign->id,
        ]))->assertOk()
            ->assertViewHas('selectedType', fn ($type) => $type === '')
            ->assertViewHas('selectedVehicleId', fn ($id) => $id === '')
            ->assertDontSee('OTHER-CLIENT');
        $this->get(route('client.requests.create', ['type_prestation' => ['assurance'], 'vehicle_id' => [$foreign->id]]))->assertOk();
    }

    public function test_the_showcase_leads_to_the_client_portal_and_the_clients_next_task(): void
    {
        Notification::fake();
        $client = User::factory()->create(['phone' => '+2290197000091']);
        $vehicle = Vehicle::factory()->for($client, 'user')->create(['immatriculation' => 'AB-TEST-91']);
        $login = route('client.login');

        $this->get('/')->assertOk()->assertSee('Espace client')->assertSee($login);
        $this->get($login)->assertOk()
            ->assertSee('class="site-header"', false)
            ->assertSee('Connexion à votre espace')
            ->assertSee(route('client.register'))
            ->assertSee(route('client.password.request'));
        $this->get(route('client.password.request'))->assertOk()
            ->assertSee('class="site-header"', false)->assertSee(route('client.password.email'));

        $this->from($login)->post($login, ['email' => $client->email, 'password' => 'incorrect'])
            ->assertRedirect($login)->assertSessionHasErrors('email');
        $this->get($login)->assertOk()->assertSee('aria-describedby="client-login-error"', false);
        $this->post($login, ['email' => '+229 01 97 00 00 91', 'password' => 'password'])
            ->assertRedirect(route('client.login.challenge'));
        $this->post(route('client.login.challenge.verify'), ['code' => $this->sentLoginEmailCode($client)])
            ->assertRedirect(route('client.dashboard'));

        $this->get(route('client.dashboard'))->assertOk()
            ->assertSee('id="client-portal-navigation"', false)
            ->assertSee('Mon espace AutoSûr')
            ->assertSee('AB-TEST-91')
            ->assertSee(route('documents.create', ['vehicle_id' => $vehicle->id]))
            ->assertSee(route('client.reminders.index'))
            ->assertSee('Retour au site');
        $this->get(route('vehicles.index'))->assertOk()
            ->assertSee('id="client-portal-navigation"', false);
        $this->post(route('logout'))->assertRedirect($login);
    }

    public function test_the_dashboard_surfaces_the_clients_own_ready_quote_before_additional_document_setup(): void
    {
        $client = User::factory()->create();
        $vehicle = Vehicle::factory()->for($client, 'user')->create();
        $quote = ServiceRequest::create([
            'user_id' => $client->id, 'vehicle_id' => $vehicle->id, 'status' => ServiceRequest::STATUS_QUOTED,
            'type_prestation' => ServiceRequest::TYPE_ASSURANCE, 'amount' => 3500,
        ]);

        $this->actingAs($client)->get(route('client.dashboard'))->assertOk()
            ->assertViewHas('primaryActionKind', 'review_quote')
            ->assertSee(route('client.requests.show', $quote));

        Document::factory()->for($vehicle)->for($client, 'user')->create(['expiry_date' => today()->subDay()]);
        $this->get(route('client.dashboard'))->assertOk()->assertViewHas('primaryActionKind', 'renew_documents');
    }

    public function test_a_regular_password_reset_keeps_the_existing_email_verification_step(): void
    {
        $client = User::factory()->unverified()->create();
        $this->post(route('password.store'), [
            'email' => $client->email, 'token' => Password::createToken($client),
            'password' => 'Client-Test2026', 'password_confirmation' => 'Client-Test2026',
        ])->assertRedirect(route('client.login'));

        $this->assertFalse($client->refresh()->hasVerifiedEmail());
        $this->actingAs($client)->get(route('client.dashboard'))->assertRedirect(route('verification.notice'));
    }
}
