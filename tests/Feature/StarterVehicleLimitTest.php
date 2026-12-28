<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Vehicle;
use App\Services\SubscriptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StarterVehicleLimitTest extends TestCase
{
    use RefreshDatabase;

    public function test_starter_client_can_add_two_active_vehicles_and_archive_to_free_a_place(): void
    {
        $this->actingAs($client = User::factory()->create());

        $this->post('/vehicles', $this->vehicleData('START-01'))->assertRedirectContains('/vehicles/');
        $this->post('/vehicles', $this->vehicleData('START-02'))->assertRedirectContains('/vehicles/');

        $this->from('/vehicles/create')->post('/vehicles', $this->vehicleData('START-03'))
            ->assertRedirect('/vehicles/create')->assertSessionHasErrors('statut');
        $this->assertDatabaseMissing('vehicles', ['immatriculation' => 'START-03']);

        $this->get('/vehicles')->assertOk()->assertSee('2 sur 2 véhicules actifs');
        $this->get('/vehicles/create')->assertOk()->assertSee('Limite Starter atteinte')->assertSee('Comparer les formules');
        $this->get('/app/abonnement')->assertOk()->assertSee('2 véhicules inclus');
        $this->get('/tarifs')->assertOk()->assertSee('2 véhicules inclus');

        $this->post('/vehicles', [...$this->vehicleData('START-ARCHIVE'), 'statut' => 'archive'])
            ->assertRedirectContains('/vehicles/');
        $this->assertDatabaseHas('vehicles', ['immatriculation' => 'START-ARCHIVE', 'statut' => 'archive']);

        $first = $client->vehicles()->where('immatriculation', 'START-01')->firstOrFail();
        $this->delete("/vehicles/{$first->id}")->assertRedirect('/vehicles');
        $this->post('/vehicles', $this->vehicleData('START-03'))->assertRedirectContains('/vehicles/');

        $this->assertSame(2, $client->vehicles()->active()->count());
        $this->assertSame('archive', $first->refresh()->statut);
    }

    public function test_admin_uses_the_quota_of_the_vehicle_owner_for_creating_and_reactivating(): void
    {
        $client = User::factory()->create();
        Vehicle::factory()->for($client)->create(['immatriculation' => 'ADMIN-01']);
        Vehicle::factory()->for($client)->create(['immatriculation' => 'ADMIN-02']);
        $archived = Vehicle::factory()->for($client)->create(['statut' => 'archive', 'immatriculation' => 'ADMIN-03']);

        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->postJson('/admin/vehicles', $this->vehicleData('ADMIN-04') + ['user_id' => $client->id])
            ->assertUnprocessable()->assertJsonValidationErrors('statut');
        $this->putJson("/admin/vehicles/{$archived->id}", $this->vehicleData('ADMIN-03'))
            ->assertUnprocessable()->assertJsonValidationErrors('statut');
        $this->assertSame('archive', $archived->refresh()->statut);
    }

    public function test_starter_client_over_the_quota_can_still_edit_existing_vehicles(): void
    {
        $this->actingAs($client = User::factory()->create());
        Vehicle::factory()->for($client)->create(['immatriculation' => 'OLD-01']);
        Vehicle::factory()->for($client)->create(['immatriculation' => 'OLD-02']);
        $vehicle = Vehicle::factory()->for($client)->create(['immatriculation' => 'OLD-03']);

        $this->put("/vehicles/{$vehicle->id}", [...$this->vehicleData('OLD-03'), 'model' => 'Yaris'])
            ->assertRedirect('/vehicles');
        $this->assertSame('Yaris', $vehicle->refresh()->model);
        $this->assertSame(3, $client->vehicles()->active()->count());

        $this->postJson('/vehicles', $this->vehicleData('OLD-04'))
            ->assertUnprocessable()->assertJsonValidationErrors('statut');
    }

    public function test_pro_access_allows_a_third_vehicle(): void
    {
        $this->actingAs($client = User::factory()->create());
        app(SubscriptionService::class)->assignPlanToClient($client, 'pro');
        Vehicle::factory()->for($client)->create(['immatriculation' => 'PRO-01']);
        Vehicle::factory()->for($client)->create(['immatriculation' => 'PRO-02']);

        $this->post('/vehicles', $this->vehicleData('PRO-03'))->assertRedirectContains('/vehicles/');
        $this->assertSame(3, $client->vehicles()->active()->count());
    }

    public function test_pro_allows_ten_active_vehicles_and_enterprise_can_exceed_ten(): void
    {
        $this->actingAs($client = User::factory()->create());
        $subscriptions = app(SubscriptionService::class);
        $subscriptions->assignPlanToClient($client, 'pro');
        foreach (range(1, 9) as $index) {
            Vehicle::factory()->for($client)->create(['immatriculation' => "PACK-{$index}"]);
        }

        $this->post('/vehicles', $this->vehicleData('PACK-10'))->assertRedirectContains('/vehicles/');
        $this->postJson('/vehicles', $this->vehicleData('PACK-11'))->assertUnprocessable()->assertJsonValidationErrors('statut');
        $this->get('/vehicles')->assertOk()->assertSee('10 sur 10 véhicules actifs');

        $subscriptions->assignPlanToClient($client, 'enterprise');
        $this->post('/vehicles', $this->vehicleData('PACK-11'))->assertRedirectContains('/vehicles/');
        $this->assertSame(11, $client->vehicles()->active()->count());
    }

    public function test_starter_limit_applies_again_at_the_end_of_a_pro_bonus(): void
    {
        $this->actingAs($client = User::factory()->create());
        $client->subscriptionRewardGrants()->create([
            'type' => 'plan_access',
            'label' => 'Bonus Pro',
            'metadata' => ['plan_code' => 'pro'],
            'granted_at' => now(),
            'starts_at' => now()->subMinute(),
            'ends_at' => now()->addDay(),
        ]);
        Vehicle::factory()->for($client)->create(['immatriculation' => 'BONUS-01']);
        Vehicle::factory()->for($client)->create(['immatriculation' => 'BONUS-02']);

        $this->post('/vehicles', $this->vehicleData('BONUS-03'))->assertRedirectContains('/vehicles/');

        $this->travel(2)->days();
        $this->postJson('/vehicles', $this->vehicleData('BONUS-04'))
            ->assertUnprocessable()->assertJsonValidationErrors('statut');
        $this->assertSame(3, $client->vehicles()->active()->count());
    }

    private function vehicleData(string $plate): array
    {
        return [
            'make' => 'Toyota',
            'model' => 'Corolla',
            'year' => 2020,
            'immatriculation' => $plate,
            'type_vehicule' => 'auto',
            'statut' => 'actif',
        ];
    }
}
