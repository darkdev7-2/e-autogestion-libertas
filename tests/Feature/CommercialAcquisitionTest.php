<?php

namespace Tests\Feature;

use App\Models\CommercialAttribution;
use App\Models\Payment;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\ReadsLoginEmailCode;
use Tests\TestCase;

class CommercialAcquisitionTest extends TestCase
{
    use RefreshDatabase;
    use ReadsLoginEmailCode;

    public function test_dedicated_sales_creation_always_creates_a_user_with_the_sales_role(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get('/admin/users/create?role=commercial')->assertRedirect('/admin/commerciaux/create');
        $this->get('/admin/commerciaux/create')->assertOk()->assertSee('Créer un commercial')
            ->assertDontSee('select id="role"', false);

        $this->post('/admin/commerciaux', [
            'name' => 'Awa Commerciale', 'email' => 'awa@example.test', 'role' => 'client',
            'password' => 'Commercial-Test01', 'password_confirmation' => 'Commercial-Test01',
        ])->assertRedirect('/admin/users?role=commercial')->assertSessionHasNoErrors();

        $account = User::where('email', 'awa@example.test')->firstOrFail();
        $this->assertSame('commercial', $account->role);
        $this->assertTrue($account->hasRole('commercial'));
        $this->assertNotNull($account->commercial_code);
        $this->assertFalse($account->client()->exists());
        $this->get('/admin/users?role=commercial')->assertOk()->assertSee('Awa Commerciale');
        $this->get('/admin/clients')->assertOk()->assertDontSee('Awa Commerciale');
        $this->actingAs($account)->post('/admin/commerciaux', [])->assertForbidden();
    }

    public function test_admin_creates_a_commercial_with_an_individual_login_and_a_shareable_code(): void
    {
        Notification::fake();
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->post('/admin/users', [
            'name' => 'Awa Commerciale', 'email' => 'awa@example.test', 'role' => 'commercial',
            'password' => 'Commercial-Test01', 'password_confirmation' => 'Commercial-Test01',
        ])->assertRedirect('/admin/users')->assertSessionHasNoErrors();

        $commercial = User::where('email', 'awa@example.test')->firstOrFail();
        $this->assertMatchesRegularExpression('/^LIB-[A-Z0-9]{8}$/', $commercial->commercial_code);
        $this->get('/admin/commerciaux')->assertOk()->assertSee('Awa Commerciale');

        $this->post('/logout');
        $this->get('/commercial')->assertRedirect('/commercial/login');
        $this->get('/commercial/login')->assertOk();
        $this->post('/commercial/login', ['email' => $commercial->email, 'password' => 'Commercial-Test01'])
            ->assertRedirect(route('admin.mfa.show'));
        $this->post(route('admin.mfa.verify'), ['code' => $this->sentLoginEmailCode($commercial)])
            ->assertRedirect('/commercial');
        $this->get('/commercial')->assertOk()->assertSee('Mes clients apportés')
            ->assertSeeInOrder(['Inviter un client', 'Copier le lien', 'Clients inscrits', 'Clients activés', 'Clients payants'])
            ->assertSee(route('client.register', ['commercial' => $commercial->commercial_code]));
        $this->get('/admin/commerciaux')->assertForbidden();
        $this->get('/vehicles/create')->assertForbidden();
        $this->get('/documents/create')->assertForbidden();

        $commercial->update(['status' => 'inactive']);
        $this->actingAs($commercial)->get('/commercial')->assertForbidden();
    }

    public function test_sales_portal_paginates_referred_customers_and_keeps_the_selected_period(): void
    {
        $commercial = User::factory()->create(['role' => 'commercial']);
        User::factory()->count(9)->create(['created_at' => '2026-11-02 12:00:00'])->each(fn (User $client) => CommercialAttribution::create([
            'client_id' => $client->id, 'commercial_id' => $commercial->id, 'source' => 'link',
        ]));

        $response = $this->actingAs($commercial)->get('/commercial?du=2026-11-01&au=2026-11-30')->assertOk();
        $clients = $response->viewData('clients');
        $this->assertSame(9, $clients->total());
        $this->assertCount(8, $clients);
        $response->assertSee($clients->nextPageUrl());
        $pageTwo = $this->get($clients->nextPageUrl())->assertOk();
        $this->assertCount(1, $pageTwo->viewData('clients'));
        $this->assertSame('2026-11-01', $pageTwo->viewData('period')['du']);

        $this->assertCount(5, $this->get('/commercial')->assertOk()->viewData('clients'));
        $list = $this->get('/commercial/clients?du=2026-11-01&au=2026-11-30')->assertOk()->viewData('clients');
        $this->assertCount(8, $list);
        $this->assertStringContainsString('/commercial/clients?du=2026-11-01&au=2026-11-30&page=2', $list->nextPageUrl());
    }

    public function test_sales_workspace_shows_its_sidebar_on_the_dashboard_customer_list_and_profile(): void
    {
        $commercial = User::factory()->create(['role' => 'commercial']);
        $dashboardUrl = route('commercial.dashboard');
        $clientsUrl = $dashboardUrl.'/clients';

        $this->actingAs($commercial)->get($dashboardUrl)->assertOk()
            ->assertSee('Tableau de bord commercial')
            ->assertSee('class="app-sidebar"', false)
            ->assertSee($clientsUrl)
            ->assertSee(route('profile.edit'))
            ->assertDontSee(route('admin.clients.index'))
            ->assertDontSee(route('admin.settings.index'))
            ->assertDontSee(route('search'));

        $this->get($clientsUrl)->assertOk()
            ->assertSee('Mes clients apportés')
            ->assertSee('aria-current="page"', false)
            ->assertSee('name="du"', false)
            ->assertDontSee('Copier le lien');

        $this->get(route('profile.edit'))->assertOk()
            ->assertSee('class="app-sidebar"', false)
            ->assertSee($clientsUrl)
            ->assertDontSee('Zone dangereuse')
            ->assertDontSee(route('admin.dashboard'));
        $this->patch(route('profile.update'), [
            'name' => 'Awa Commerciale', 'email' => $commercial->email, 'phone' => '0197000022', 'role' => 'admin',
        ])->assertRedirect(route('profile.edit'))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('users', ['id' => $commercial->id, 'name' => 'Awa Commerciale', 'role' => 'commercial']);
        $this->delete(route('profile.destroy'))->assertForbidden();

        $this->get(route('admin.clients.index'))->assertForbidden();
        $this->actingAs(User::factory()->create())->get($clientsUrl)->assertRedirect(route('client.dashboard'));
    }

    public function test_reassigned_accounts_can_no_longer_use_client_api_tokens(): void
    {
        $user = User::factory()->create();
        $user->update(['role' => 'commercial']);
        $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'password'])->assertForbidden();
        Sanctum::actingAs($user);
        $this->getJson('/api/v1/documents')->assertForbidden();
    }

    public function test_only_admin_approval_creates_the_client_vehicle_and_attribution_once(): void
    {
        Notification::fake();
        $commercial = User::factory()->create(['role' => 'commercial']);
        $other = User::factory()->create(['role' => 'commercial']);
        $form = '/commercial/clients/create';

        $this->actingAs($commercial)->get('/commercial')->assertOk()->assertSee('Enregistrer un client');
        $this->get($form)->assertOk()->assertSee('Enregistrer un client')->assertDontSee('name="password"', false);
        $this->from($form)->post('/commercial/clients', [
            'last_name' => 'Awa', 'first_names' => 'Cliente', 'email' => ' AWA-CLIENTE@EXAMPLE.TEST ', 'phone' => '+229 01 97 00 00 60',
            'city' => 'Cotonou', 'address' => 'Quartier Zongo', 'role' => 'admin', 'commercial_id' => $other->id,
            'commercial_code' => $other->commercial_code,
            'type_vehicule' => 'tricycle', 'make' => 'Bajaj', 'model' => 'RE', 'immatriculation' => ' bj-0042 ',
            'year' => 2024, 'vin' => 'chassis-42',
        ])->assertRedirect()->assertSessionHas('success')->assertSessionHasNoErrors();

        $submission = DB::table('commercial_client_submissions')->where('phone', '+2290197000060')->first();
        $this->assertNotNull($submission);
        $this->assertSame($commercial->id, $submission->commercial_id);
        $this->assertDatabaseMissing('users', ['email' => 'awa-cliente@example.test']);
        $this->assertDatabaseCount('vehicles', 0);
        $this->assertDatabaseCount('commercial_attributions', 0);
        Notification::assertNothingSent();
        $this->get('/commercial/demandes/'.$submission->id)->assertOk()->assertSee('En attente de validation')->assertSee('Tricycle');
        $this->assertEquals(0, $this->get('/commercial')->assertOk()->viewData('totals')->registered_count);

        $review = '/admin/commerciaux/demandes/'.$submission->id;
        $this->post($review.'/approve', ['email' => $submission->email])->assertForbidden();
        $this->actingAs($other)->get('/commercial/demandes/'.$submission->id)->assertNotFound();
        $this->actingAs(User::factory()->create(['role' => 'collaborateur']))
            ->post($review.'/approve', ['email' => $submission->email])->assertForbidden();
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get('/admin/commerciaux/demandes')->assertOk()->assertSee('Awa Cliente');
        $this->get($review)->assertOk()->assertSee('BJ-0042')->assertSee('CHASSIS-42');
        $this->post($review.'/approve', ['email' => $submission->email])
            ->assertRedirect($review)->assertSessionHas('success');

        $client = User::query()->where('email', 'awa-cliente@example.test')->firstOrFail();
        $this->assertEquals('client', $client->role);
        $this->assertTrue($client->hasRole('client'));
        $this->assertEquals('+2290197000060', $client->phone);
        $this->assertFalse($client->hasVerifiedEmail());
        $this->assertDatabaseHas('clients', ['user_id' => $client->id, 'ville' => 'Cotonou', 'adresse' => 'Quartier Zongo']);
        $this->assertDatabaseHas('commercial_attributions', [
            'client_id' => $client->id, 'commercial_id' => $commercial->id, 'source' => 'direct', 'activated_at' => null,
        ]);
        Notification::assertSentTo($client, ResetPassword::class, fn (ResetPassword $notification) => Password::tokenExists($client, $notification->token));
        $invitation = Notification::sent($client, ResetPassword::class)->sole();

        $this->assertDatabaseHas('vehicles', [
            'user_id' => $client->id, 'type_vehicule' => 'tricycle', 'make' => 'Bajaj', 'model' => 'RE',
            'immatriculation' => 'BJ-0042', 'numero_chassis' => 'CHASSIS-42', 'year' => 2024,
        ]);
        $this->assertDatabaseHas('commercial_client_submissions', ['id' => $submission->id, 'approved_by' => $admin->id, 'client_id' => $client->id]);
        $this->post($review.'/approve', ['email' => $submission->email])->assertRedirect($review);
        $this->assertDatabaseCount('vehicles', 1);
        $this->assertDatabaseCount('commercial_attributions', 1);
        $this->assertCount(1, Notification::sent($client, ResetPassword::class));
        $this->actingAs($commercial);

        $profile = '/commercial/clients/'.$client->id;
        $this->get($profile)->assertOk()->assertSee('awa-cliente@example.test')->assertSee('Quartier Zongo')->assertSee('Tricycle');
        $dashboard = $this->get('/commercial')->assertOk()->assertSee('Awa Cliente')->assertSee('Saisi par le commercial');
        $this->assertEquals(1, $dashboard->viewData('totals')->registered_count);
        $this->assertEquals(0, $dashboard->viewData('totals')->activated_count);
        $this->actingAs($other)->get('/commercial/clients')->assertOk()->assertDontSee('Awa Cliente');
        $this->get($profile)->assertNotFound();
        $this->actingAs(User::factory()->create(['role' => 'admin']))->get('/admin/commerciaux/'.$commercial->id)
            ->assertOk()->assertSee('Awa Cliente')->assertSee('Saisi par le commercial');

        $this->post('/logout');
        $this->get(route('password.reset', ['token' => $invitation->token, 'email' => $client->email]))->assertOk();
        $this->post(route('password.store'), [
            'email' => $client->email, 'token' => 'invalid-invitation',
            'password' => 'Client-Test2026', 'password_confirmation' => 'Client-Test2026',
        ])->assertSessionHasErrors('email');
        $this->assertFalse($client->refresh()->hasVerifiedEmail());
        $this->post(route('password.store'), [
            'email' => $client->email, 'token' => $invitation->token,
            'password' => 'Client-Test2026', 'password_confirmation' => 'Client-Test2026',
        ])->assertRedirect(route('client.login'))->assertSessionHasNoErrors();
        $this->assertTrue($client->refresh()->hasVerifiedEmail());
        $this->get(route('client.login'))->assertOk()->assertSee('Mot de passe enregistré')->assertSee('value="awa-cliente@example.test"', false);
        $this->post('/client/login', ['email' => $client->email, 'password' => 'Client-Test2026'])
            ->assertRedirect(route('client.login.challenge'));
        $this->post(route('client.login.challenge.verify'), ['code' => $this->sentLoginEmailCode($client)])
            ->assertRedirect(route('client.dashboard'));
        $vehicle = $client->vehicles()->sole();
        $this->get(route('client.dashboard'))->assertOk()
            ->assertSeeInOrder(['À faire maintenant', 'Ajouter un document', 'Véhicule déjà enregistré', 'Bajaj RE', 'BJ-0042', 'Tricycle'])
            ->assertSee(route('documents.create', ['vehicle_id' => $vehicle->id]));
        $this->get(route('documents.create', ['vehicle_id' => $vehicle->id]))->assertOk()
            ->assertSee('value="'.$vehicle->id.'" selected', false);
    }

    public function test_sales_registration_rejects_duplicates_and_unauthorized_requests(): void
    {
        Notification::fake();
        $commercial = User::factory()->create(['role' => 'commercial']);
        $client = User::factory()->create(['email' => 'EXISTING@example.test', 'phone' => '+2290197000061']);
        CommercialAttribution::create(['client_id' => $client->id, 'commercial_id' => $commercial->id, 'source' => 'code']);
        $other = User::factory()->create(['role' => 'commercial']);
        $payload = [
            'last_name' => 'Client', 'first_names' => 'Déjà inscrit', 'email' => 'existing@example.test', 'phone' => '229 01 97 00 00 61',
            'type_vehicule' => 'moto', 'make' => 'Yamaha', 'model' => 'Crypton', 'immatriculation' => 'V-0061',
        ];

        $this->actingAs($other)->from('/commercial/clients/create')->post('/commercial/clients', $payload)
            ->assertRedirect('/commercial/clients/create')->assertSessionHasErrors(['email', 'phone']);
        $this->assertDatabaseCount('commercial_attributions', 1);
        Notification::assertNothingSent();

        $this->actingAs($client)->post('/commercial/clients', $payload)->assertRedirect(route('client.dashboard'));
        $other->update(['status' => 'inactive']);
        $this->actingAs($other)->post('/commercial/clients', $payload)->assertForbidden();
    }

    public function test_sales_registration_retains_the_client_and_reports_an_invitation_failure(): void
    {
        $commercial = User::factory()->create(['role' => 'commercial']);
        $admin = User::factory()->create(['role' => 'admin']);
        $payload = [
            'last_name' => 'Client', 'first_names' => 'À enregistrer', 'phone' => '0197000062',
            'type_vehicule' => 'auto', 'make' => 'Toyota', 'model' => 'Yaris', 'immatriculation' => 'V-0062',
        ];
        $this->actingAs($commercial)->from('/commercial/clients/create')
            ->post('/commercial/clients', array_replace($payload, ['type_vehicule' => 'camion']))
            ->assertSessionHasErrors('type_vehicule');
        $this->post('/commercial/clients', $payload)->assertRedirect()->assertSessionHasNoErrors();
        $submission = DB::table('commercial_client_submissions')->where('phone', '0197000062')->first();
        $review = '/admin/commerciaux/demandes/'.$submission->id;

        $this->actingAs($admin)->get($review)->assertOk()->assertSee('E-mail facultatif');
        $this->from($review)->post($review.'/approve', ['email' => 'invalide'])->assertSessionHasErrors('email');
        $this->assertDatabaseCount('vehicles', 0);
        User::factory()->create(['email' => 'unused@example.test']);
        $this->post($review.'/approve', ['email' => 'unused@example.test'])->assertSessionHasErrors('email');
        $this->assertDatabaseHas('commercial_client_submissions', ['id' => $submission->id, 'approved_at' => null]);
        Password::shouldReceive('createToken')->once()->andThrow(new \RuntimeException('Mail indisponible'));
        $this->post($review.'/approve', ['email' => 'saved-client@example.test'])
            ->assertRedirect($review)->assertSessionHas('warning')->assertSessionMissing('success');

        $client = User::where('email', 'saved-client@example.test')->firstOrFail();
        $this->assertDatabaseHas('commercial_attributions', ['client_id' => $client->id, 'commercial_id' => $commercial->id, 'source' => 'direct']);
    }

    public function test_registration_attributes_active_codes_once_from_links_and_manual_entries(): void
    {
        $commercial = User::factory()->create(['role' => 'commercial']);
        $code = $commercial->commercial_code;
        $this->get('/client/register?commercial='.$code)->assertOk()->assertSee($code);
        $this->registerClient('premier', '0197000011', $code)->assertRedirect('/dashboard');

        $client = User::where('email', 'premier@example.test')->firstOrFail();
        $this->assertDatabaseHas('commercial_attributions', ['client_id' => $client->id, 'commercial_id' => $commercial->id, 'source' => 'link']);
        $this->post('/logout');

        $this->get('/client/register')->assertOk();
        $this->registerClient('deuxieme', '0197000012', strtolower($code))->assertRedirect('/dashboard');
        $other = User::where('email', 'deuxieme@example.test')->firstOrFail();
        $this->assertDatabaseHas('commercial_attributions', ['client_id' => $other->id, 'commercial_id' => $commercial->id, 'source' => 'code']);
        $this->post('/logout');

        $commercial->update(['status' => 'inactive']);
        $this->registerClient('invalide', '0197000013', $code)->assertSessionHasErrors('commercial_code');
        $this->assertDatabaseMissing('users', ['email' => 'invalide@example.test']);
        $this->assertDatabaseCount('commercial_attributions', 2);
    }

    public function test_reports_scope_clients_and_count_live_payments_for_the_selected_registration_period(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $sales = User::factory()->create(['name' => 'Awa Commerciale', 'role' => 'commercial']);
        $other = User::factory()->create(['name' => 'Autre Commercial', 'role' => 'commercial']);
        $client = User::factory()->create(['name' => 'Premier Apporté', 'created_at' => '2026-10-31 23:30:00']);
        $oldClient = User::factory()->create(['name' => 'Ancien Apporté', 'created_at' => '2026-10-15 12:00:00']);
        $otherClient = User::factory()->create(['name' => 'Client Privé Autre', 'created_at' => '2026-11-14 12:00:00']);
        Vehicle::factory()->for($client)->create();

        foreach ([[$client, $sales], [$oldClient, $sales], [$otherClient, $other]] as [$acquired, $commercial]) {
            $this->actingAs($admin)->post('/admin/commerciaux/attributions', [
                'client_email' => $acquired->email, 'commercial_id' => $commercial->id, 'reason' => 'Code oublié lors de l’inscription.',
            ])->assertSessionHasNoErrors();
        }
        $overview = $this->get('/admin/commerciaux?du=2026-11-01&au=2026-11-30&search='.$sales->commercial_code)
            ->assertOk()->assertSee('Performances par commercial')->assertSee('Awa Commerciale')
            ->assertSee('Voir les clients')->assertDontSee(route('admin.commercials.show', $other));
        $this->assertEquals(2, $overview->viewData('totals')->registered_count);
        $this->get('/admin/commerciaux/'.$sales->id.'?du=2026-11-01&au=2026-11-30')
            ->assertOk()->assertSee(route('admin.clients.show', $client))->assertSee('Premier Apporté')
            ->assertDontSee('Ancien Apporté')->assertDontSee('Client Privé Autre');
        $activation = DB::table('commercial_attributions')->where('client_id', $client->id)->value('activated_at');
        $this->assertNotNull($activation);
        $client->forceFill(['email_verified_at' => null])->save();
        $this->assertDatabaseHas('commercial_attributions', ['client_id' => $client->id, 'activated_at' => $activation]);

        $service = ServiceRequest::create(['user_id' => $client->id, 'type_prestation' => ServiceRequest::TYPE_TVM]);
        $payment = ['user_id' => $client->id, 'gateway' => 'fedapay', 'gateway_environment' => 'live', 'currency' => 'XOF',
            'status' => 'approved', 'paid_at' => '2026-12-01 12:00:00', 'payable_type' => ServiceRequest::class, 'payable_id' => $service->id];
        $partiallyRefunded = Payment::factory()->create($payment + ['amount' => 1000, 'gateway_transaction_id' => '571']);
        Payment::factory()->create(array_replace($payment, ['amount' => 7000, 'gateway_environment' => 'sandbox']));
        Payment::factory()->create(array_replace($payment, ['amount' => 9000, 'status' => 'refunded', 'refunded_at' => '2026-12-01 13:00:00']));
        Payment::factory()->create(array_replace($payment, ['amount' => 6000, 'status' => 'pending', 'paid_at' => null]));
        Payment::factory()->create(array_replace($payment, ['amount' => 500, 'payable_type' => User::class, 'payable_id' => $client->id,
            'metadata' => ['purpose' => 'subscription_plan_change']]));

        $path = '/admin/payments/'.$partiallyRefunded->id.'/refund-reconciliation';
        $initial = ['refunded_amount' => 250, 'refund_evidence' => 'Remboursement FedaPay RF-001', 'refund_revision' => 0];
        $this->actingAs($sales)->post($path, $initial)->assertForbidden();
        $inactiveAdmin = User::factory()->create(['role' => 'admin', 'status' => 'inactive']);
        $this->actingAs($inactiveAdmin)->post($path, $initial)->assertForbidden();
        $this->get('/admin/payments/'.$partiallyRefunded->id)->assertDontSee('Enregistrer le cumul remboursé');
        $this->actingAs($admin)->get('/admin/payments/'.$partiallyRefunded->id)->assertOk()
            ->assertSee('Enregistrer le cumul remboursé');
        $this->post($path, array_replace($initial, ['refunded_amount' => 1001]))->assertSessionHasErrors('refunded_amount');
        $this->post($path, $initial)->assertSessionHasNoErrors();
        $this->post($path, $initial)->assertSessionHasNoErrors();
        $this->assertDatabaseCount('payment_refund_reconciliations', 1);
        $revision = DB::table('payment_refund_reconciliations')->where('payment_id', $partiallyRefunded->id)->value('id');
        $this->from('/admin/payments/'.$partiallyRefunded->id)
            ->post($path, array_replace($initial, ['refunded_amount' => 300, 'refund_evidence' => 'Saisie périmée']))
            ->assertSessionHasErrors('refund_revision');
        $this->get('/admin/payments/'.$partiallyRefunded->id)->assertOk()->assertSee('value="250"', false)
            ->assertDontSee('Saisie périmée');
        $this->post($path, ['refunded_amount' => 300, 'refund_evidence' => 'Remboursements RF-001 et RF-002', 'refund_revision' => $revision])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('payment_refund_reconciliations', ['payment_id' => $partiallyRefunded->id, 'refunded_amount' => 300, 'recorded_by' => $admin->id]);
        $this->assertDatabaseCount('payment_refund_reconciliations', 2);
        $this->assertTrue($partiallyRefunded->refresh()->isPaid());

        $period = '?du=2026-11-01&au=2026-11-30';
        $this->actingAs($sales)->get('/commercial'.$period)->assertOk()->assertSee('Premier Apporté')
            ->assertSee('01/11/2026')->assertDontSee($client->email)->assertDontSee('Client Privé Autre')->assertDontSee('Ancien Apporté');
        $this->actingAs($client)->get('/commercial'.$period)->assertRedirect('/app/tableau-de-bord');
        $this->actingAs($admin)->get('/admin/commerciaux/'.$sales->id.$period)->assertOk()
            ->assertSee('Premier Apporté')->assertSee('1 200 FCFA')->assertSee('Client payant')
            ->assertDontSee('Ancien Apporté')->assertDontSee('Client Privé Autre');
    }

    public function test_attribution_corrections_require_an_admin_and_keep_a_history(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $first = User::factory()->create(['name' => 'Premier Commercial', 'role' => 'commercial']);
        $second = User::factory()->create(['name' => 'Second Commercial', 'role' => 'commercial']);
        $client = User::factory()->create();
        $form = ['client_email' => $client->email, 'commercial_id' => $first->id, 'reason' => 'Confirmation du client.'];

        $this->actingAs($first)->post('/admin/commerciaux/attributions', $form)->assertForbidden();
        $this->actingAs($admin)->post('/admin/commerciaux/attributions', $form)->assertSessionHasNoErrors();
        $this->post('/admin/commerciaux/attributions', array_replace($form, ['commercial_id' => $second->id, 'reason' => 'Correction du code saisi.']))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('commercial_attributions', 1);
        $this->assertDatabaseHas('commercial_attributions', ['client_id' => $client->id, 'commercial_id' => $second->id, 'source' => 'admin']);
        $this->assertDatabaseHas('activity_logs', ['user_id' => $admin->id, 'action' => 'commercial_attribution_updated', 'subject_id' => $client->id]);
        $this->get('/admin/commerciaux')->assertOk()->assertSee('Correction du code saisi.')->assertSee('Premier Commercial');
        $this->post('/admin/commerciaux/attributions', array_replace($form, ['commercial_id' => 0, 'reason' => 'Inscription sans apport.']))
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('commercial_attributions', ['client_id' => $client->id, 'commercial_id' => null]);
        $this->get('/admin/commerciaux')->assertOk()->assertSee('Inscription sans apport.');
    }

    private function registerClient(string $name, string $phone, string $code): \Illuminate\Testing\TestResponse
    {
        return $this->post('/client/register', [
            'name' => $name, 'phone' => $phone, 'email' => $name.'@example.test',
            'password' => 'Commercial-Test01', 'password_confirmation' => 'Commercial-Test01', 'commercial_code' => $code,
        ]);
    }
}
