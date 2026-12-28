<?php

namespace Tests\Feature;

use App\Models\ServiceFee;
use App\Models\ServiceRequest;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Services\PublicSeoSettings;
use App\Services\SubscriptionService;
use App\Services\VehicleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class SubscriptionSalesTest extends TestCase
{
    use RefreshDatabase;

    private const SETTINGS = '/admin/settings?section=subscriptions';

    private const UPDATE = '/admin/settings/subscriptions';

    public function test_only_an_admin_can_suspend_and_reopen_subscription_sales(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'collaborateur']))
            ->patch(self::UPDATE, ['enabled' => '0'])->assertForbidden();

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get(self::SETTINGS)->assertOk()
            ->assertSeeText('Vente des forfaits')->assertSee('value="1" selected', false);
        $this->patchJson(self::UPDATE, ['enabled' => 'pause'])->assertUnprocessable()
            ->assertJsonValidationErrors('enabled');
        $this->patch(self::UPDATE, ['enabled' => '0'])->assertRedirect(self::SETTINGS)->assertSessionHas('success');
        $this->get(self::SETTINGS)->assertOk()->assertSee('value="0" selected', false);
        $this->get('/tarifs')->assertOk()->assertDontSee('id="comparatif-formules"', false);

        $this->patch(self::UPDATE, ['enabled' => '1'])->assertRedirect(self::SETTINGS);
        $this->get('/tarifs')->assertOk()->assertSee('id="comparatif-formules"', false);
        $this->get(self::SETTINGS)->assertOk()->assertSee('value="1" selected', false);
    }

    public function test_public_pricing_keeps_the_service_catalog_and_hides_the_plan_offers(): void
    {
        $fee = ServiceFee::where('code', 'inspection_transport')->firstOrFail();
        $insuranceFee = ServiceFee::where('code', 'insurance_renewal')->firstOrFail();
        SubscriptionPlan::where('code', 'pro')->firstOrFail()->serviceFees()
            ->syncWithoutDetaching([
                $fee->id => ['mode' => 'fixed', 'fee' => 3600],
                $insuranceFee->id => ['mode' => 'included', 'fee' => null],
            ]);
        app(PublicSeoSettings::class)->save('pricing', [
            'fr' => ['title' => 'Découvrez nos forfaits Pro', 'description' => 'Inscrivez-vous à nos forfaits.'],
        ]);
        $admin = $this->pauseSales();

        $response = $this->get('/tarifs')->assertOk()->assertSeeText('Tarifs des prestations')
            ->assertSeeText('Demander une prestation')->assertSeeText($fee->label)
            ->assertSeeText('Frais de service par démarche')
            ->assertSeeText($insuranceFee->label)
            ->assertDontSeeText('+ montant de la prime')
            ->assertDontSeeText('Essayer 30 jours gratuits')
            ->assertDontSeeText('Avantages sur les prestations par formule')
            ->assertDontSeeText('3 600 FCFA');
        $response->assertSee('<title>Tarifs des prestations', false)->assertDontSeeText('Découvrez nos forfaits Pro');
        $this->withSession(['locale' => 'en'])->get('/tarifs')->assertOk()
            ->assertSeeText('Vehicle service fees')->assertSeeText('Request a service')
            ->assertDontSeeText('+ insurance premium');
        $this->actingAs($admin)->patch(self::UPDATE, ['enabled' => '1'])->assertRedirect(self::SETTINGS);
        $this->withSession(['locale' => 'fr'])->get('/tarifs')->assertOk()
            ->assertSeeText('Découvrez nos forfaits Pro')->assertSeeText('Frais de service inclus')
            ->assertDontSeeText('+ montant de la prime');
    }

    public function test_old_trial_links_and_registration_forms_only_open_a_starter_account_during_the_pause(): void
    {
        Notification::fake();
        $this->pauseSales();

        $this->get('/client/register?plan=pro')->assertOk()
            ->assertSeeText('Formule Starter')->assertDontSeeText('Formule Pro');
        $this->withSession(['intended_plan' => 'pro'])->post('/client/register', [
            'name' => 'Client après suspension', 'email' => 'nouveau-client@example.test',
            'phone' => '0197000000', 'password' => 'LocalOnly!2026', 'password_confirmation' => 'LocalOnly!2026',
        ])->assertSessionHasNoErrors()->assertRedirect('/dashboard');

        $client = User::where('email', 'nouveau-client@example.test')->firstOrFail();
        $this->assertSame('starter', $client->activeSubscription()->sole()->plan);
    }

    public function test_a_client_cannot_reach_a_new_pro_checkout_during_the_pause(): void
    {
        Http::preventStrayRequests();
        Http::fake();
        $this->pauseSales();
        $client = User::factory()->create();
        $checkout = route('client.subscription.checkout');
        $this->actingAs($client)->get('/app/abonnement')->assertOk()
            ->assertSeeText('Les nouvelles souscriptions sont suspendues.')
            ->assertSeeText('Formule Starter')->assertDontSee('id="plan-offers"', false)
            ->assertDontSee($checkout);
        $this->postJson($checkout, ['plan' => 'pro'])->assertUnprocessable()
            ->assertJsonValidationErrors('subscription');
        $this->withSession(['welcome_plan' => 'starter'])->get('/app/tableau-de-bord')->assertOk()
            ->assertDontSeeText('Passer au Pro');
        $this->assertDatabaseMissing('subscriptions', ['user_id' => $client->id, 'plan' => 'pro']);
        $this->assertDatabaseCount('payments', 0);
        Http::assertNothingSent();
    }

    public function test_existing_plan_benefits_last_until_the_recorded_expiry_and_issued_quotes_keep_their_price(): void
    {
        $client = User::factory()->create();
        $plan = app(SubscriptionService::class)->assignPlanToClient($client, 'pro');
        $endsAt = now()->addDay();
        $plan->update(['ends_at' => $endsAt]);
        $fee = ServiceFee::where('code', 'tvm')->firstOrFail();
        SubscriptionPlan::where('code', 'pro')->firstOrFail()->serviceFees()
            ->syncWithoutDetaching([$fee->id => ['mode' => 'fixed', 'fee' => 400]]);
        config(['libertas.pro_included_vehicles' => 10, 'libertas.starter_included_vehicles' => 1]);
        $admin = $this->pauseSales();

        $this->assertSame(10, app(VehicleService::class)->planUsageFor($client)['limit']);
        $this->actingAs($client)->get('/app/abonnement')->assertOk()
            ->assertSeeText('Formule Pro')->assertSeeText('Actif jusqu’au');
        $this->actingAs($admin);
        $issued = ServiceRequest::create(['user_id' => $client->id, 'type_prestation' => ServiceRequest::TYPE_TVM]);
        $this->post("/admin/requests/{$issued->id}/quote", ['tariff' => 'tvm'])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('service_requests', ['id' => $issued->id, 'amount' => 400]);

        $this->travelTo($endsAt->copy()->addMinute());
        $this->assertSame(1, app(VehicleService::class)->planUsageFor($client)['limit']);
        $this->assertSame($endsAt->toDateTimeString(), $plan->refresh()->ends_at->toDateTimeString());
        $new = ServiceRequest::create(['user_id' => $client->id, 'type_prestation' => ServiceRequest::TYPE_TVM]);
        $this->post("/admin/requests/{$new->id}/quote", ['tariff' => 'tvm'])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('service_requests', ['id' => $new->id, 'amount' => $fee->fee]);
        $this->assertDatabaseHas('service_requests', ['id' => $issued->id, 'amount' => 400]);
    }

    private function pauseSales(): User
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->patch(self::UPDATE, ['enabled' => '0'])->assertRedirect(self::SETTINGS);
        auth()->logout();

        return $admin;
    }
}
