<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class VehicleManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_guests_are_redirected_to_login_for_all_vehicle_routes(): void
    {
        $this->get('/mes-vehicules')->assertRedirect(route('login'));
        $this->get('/mes-vehicules/ajouter')->assertRedirect(route('login'));
        $this->post('/mes-vehicules')->assertRedirect(route('login'));
        $this->get('/mes-vehicules/1/modifier')->assertRedirect(route('login'));
        $this->patch('/mes-vehicules/1')->assertRedirect(route('login'));
    }

    public function test_roles_other_than_active_clients_are_denied(): void
    {
        foreach ([
            User::factory()->create(['role' => 'broker', 'status' => 'active']),
            User::factory()->create(['role' => 'client', 'status' => 'suspended']),
        ] as $actor) {
            $vehicle = $this->createVehicle($actor, 'RB '.$actor->id);

            $this->actingAs($actor)->get('/mes-vehicules')->assertForbidden();
            $this->get('/mes-vehicules/ajouter')->assertForbidden();
            $this->post('/mes-vehicules')->assertForbidden();
            $this->get("/mes-vehicules/{$vehicle->id}/modifier")->assertForbidden();
            $this->patch("/mes-vehicules/{$vehicle->id}")->assertForbidden();
        }
    }

    public function test_list_contains_only_the_clients_non_archived_vehicles(): void
    {
        $owner = $this->activeClient();
        $vehicle = $this->createVehicle($owner, 'AB 1234 RB', [
            'insurance_expiry' => '2026-12-17',
            'documents_json' => ['internal' => 'Document confidentiel'],
        ]);
        $this->createVehicle($owner, 'CD 2345 RB')->delete();
        $this->createVehicle($this->activeClient(), 'EF 3456 RB');

        $this->actingAs($owner)->get('/mes-vehicules')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Vehicles/Index', false)
                ->where('status', null)
                ->has('vehicles', 1)
                ->where('vehicles.0.id', $vehicle->id)
                ->where('vehicles.0.brand', 'Toyota')
                ->where('vehicles.0.model', 'Corolla')
                ->where('vehicles.0.registrationNumber', 'AB 1234 RB')
                ->where('vehicles.0.insuranceExpiry', '2026-12-17')
                ->where('vehicles.0.tvmDueAt', null)
                ->where('vehicles.0.inspectionDueAt', null)
                ->missing('vehicles.0.client_id')
                ->missing('vehicles.0.documents_json'));
    }

    public function test_adding_a_first_vehicle_creates_the_client_profile_and_uses_the_known_owner(): void
    {
        $account = $this->activeClient();
        $other = $this->activeClient()->client()->create();

        $this->actingAs($account)->get('/mes-vehicules/ajouter')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Vehicles/Form', false)
                ->where('vehicle', null));
        $this->post('/mes-vehicules', [
            'brand' => 'Toyota',
            'model' => 'Corolla',
            'registration_number' => 'AB 1234 RB',
            'insurance_expiry' => '2020-02-29',
            'tvm_due_at' => null,
            'client_id' => $other->id,
            'documents_json' => ['internal' => 'Tentative de champ hors formulaire'],
        ])->assertRedirect('/mes-vehicules')->assertSessionHas('status', 'Véhicule ajouté.');

        $vehicle = $account->vehicles()->sole();
        $this->assertSame('2020-02-29', $vehicle->insurance_expiry->toDateString());
        $this->assertNull($vehicle->tvm_due_at);
        $this->assertNull($vehicle->inspection_due_at);
        $this->assertNull($vehicle->documents_json);
        $this->assertSame(0, $other->vehicles()->count());
        $this->get('/mes-vehicules')->assertInertia(fn (Assert $page) => $page
            ->where('status', 'Véhicule ajouté.')
            ->where('vehicles.0.registrationNumber', 'AB 1234 RB'));
        $this->post('/mes-vehicules', [
            'brand' => 'Nissan',
            'model' => 'Note',
            'registration_number' => 'CD 2345 RB',
        ])->assertRedirect('/mes-vehicules');
        $this->assertDatabaseCount('clients', 2);
        $this->assertSame(2, $account->vehicles()->count());
    }

    public function test_invalid_identity_and_impossible_dates_leave_a_new_account_unchanged(): void
    {
        $account = $this->activeClient();

        $this->actingAs($account)->post('/mes-vehicules', [
            'brand' => ' ',
            'model' => str_repeat('a', 101),
            'registration_number' => str_repeat('a', 51),
            'insurance_expiry' => '2026-02-30',
            'tvm_due_at' => '31/12/2026',
            'inspection_due_at' => '0000-01-01',
        ])->assertSessionHasErrors([
            'brand', 'model', 'registration_number', 'insurance_expiry', 'tvm_due_at', 'inspection_due_at',
        ]);

        $this->assertDatabaseCount('clients', 0);
        $this->assertDatabaseCount('vehicles', 0);
    }

    public function test_edit_and_update_are_available_only_for_a_vehicle_owned_by_the_client(): void
    {
        $owner = $this->activeClient();
        $vehicle = $this->createVehicle($owner, 'AB 1234 RB', [
            'insurance_expiry' => '2020-02-29',
        ]);
        $editUrl = "/mes-vehicules/{$vehicle->id}/modifier";
        $updateUrl = "/mes-vehicules/{$vehicle->id}";

        $this->actingAs($this->activeClient())->get($editUrl)->assertNotFound();
        $this->patch($updateUrl, [])->assertNotFound();

        $this->actingAs($owner)->get($editUrl)->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Vehicles/Form', false)
                ->where('vehicle.registrationNumber', 'AB 1234 RB')
                ->where('vehicle.insuranceExpiry', '2020-02-29'));

        $this->patch($updateUrl, [
            'brand' => 'Toyota',
            'model' => 'Corolla',
            'registration_number' => 'AB 1234 RB',
            'insurance_expiry' => null,
            'tvm_due_at' => '2027-02-28',
            'inspection_due_at' => '2027-05-25',
        ])->assertRedirect('/mes-vehicules')->assertSessionHas('status', 'Véhicule mis à jour.');

        $vehicle->refresh();
        $this->assertNull($vehicle->insurance_expiry);
        $this->assertSame('2027-02-28', $vehicle->tvm_due_at->toDateString());
        $this->assertSame('2027-05-25', $vehicle->inspection_due_at->toDateString());

        $vehicle->delete();
        $this->get($editUrl)->assertNotFound();
        $this->patch($updateUrl)->assertNotFound();
    }

    public function test_duplicate_plates_are_rejected_on_creation_and_update(): void
    {
        $owner = $this->activeClient();
        $vehicle = $this->createVehicle($owner, 'AB 1234 RB');
        $this->createVehicle($this->activeClient(), 'CD 2345 RB')->delete();
        $form = ['brand' => 'Toyota', 'model' => 'Corolla', 'registration_number' => 'CD 2345 RB'];

        $this->actingAs($owner)->post('/mes-vehicules', $form)
            ->assertSessionHasErrors(['registration_number' => 'Cette immatriculation est indisponible.']);
        $this->patch("/mes-vehicules/{$vehicle->id}", $form)
            ->assertSessionHasErrors(['registration_number' => 'Cette immatriculation est indisponible.']);
        $this->assertSame('AB 1234 RB', $vehicle->refresh()->registration_number);
        $this->assertDatabaseCount('vehicles', 2);
    }

    private function activeClient(): User
    {
        return User::factory()->create(['role' => 'client', 'status' => 'active']);
    }

    private function createVehicle(User $account, string $registration, array $attributes = []): Vehicle
    {
        return $account->client()->firstOrCreate()->vehicles()->create([
            'brand' => 'Toyota',
            'model' => 'Corolla',
            'registration_number' => $registration,
            ...$attributes,
        ]);
    }
}
