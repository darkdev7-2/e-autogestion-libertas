<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class VehicleDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/dashboard')->assertRedirect(route('login'));
    }

    public function test_dashboard_shows_only_the_owners_active_vehicles_and_their_deadlines(): void
    {
        $this->withoutVite();

        $owner = User::factory()->create(['name' => 'Aïcha Dossou', 'role' => 'client', 'status' => 'active']);
        $firstVehicle = $this->createVehicle($owner, 'AB 1234 RB', [
            'insurance_expiry' => '2026-12-17',
            'tvm_due_at' => '2027-02-10',
            'inspection_due_at' => '2027-03-24',
            'documents_json' => ['internal' => 'Documents du véhicule'],
        ]);
        $this->createVehicle($owner, 'CD 2345 RB');
        $this->createVehicle($owner, 'EF 3456 RB')->delete();
        $this->createVehicle(User::factory()->create(), 'GH 4567 RB');

        $this->actingAs($owner)->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->where('auth.user.name', 'Aïcha Dossou')
                ->has('vehicles', 2)
                ->where('vehicles.0.id', $firstVehicle->id)
                ->where('vehicles.0.brand', 'Toyota')
                ->where('vehicles.0.model', 'Corolla')
                ->where('vehicles.0.registrationNumber', 'AB 1234 RB')
                ->where('vehicles.0.insuranceExpiry', '2026-12-17')
                ->where('vehicles.0.tvmDueAt', '2027-02-10')
                ->where('vehicles.0.inspectionDueAt', '2027-03-24')
                ->missing('vehicles.0.documents_json')
                ->missing('vehicles.0.client_id')
                ->where('vehicles.1.registrationNumber', 'CD 2345 RB')
                ->where('vehicles.1.insuranceExpiry', null)
                ->where('vehicles.1.tvmDueAt', null)
                ->where('vehicles.1.inspectionDueAt', null));
    }

    public function test_account_without_a_client_profile_has_an_empty_vehicle_list(): void
    {
        $this->withoutVite();

        $client = User::factory()->create(['role' => 'client', 'status' => 'active']);

        $this->actingAs($client)->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->where('vehicles', []));
    }

    public function test_a_broker_does_not_see_vehicles_from_a_former_client_profile(): void
    {
        $this->withoutVite();

        $broker = User::factory()->create(['role' => 'broker', 'status' => 'active']);
        $this->createVehicle($broker, 'IJ 5678 RB');

        $this->actingAs($broker)->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('vehicles', []));
    }

    private function createVehicle(User $user, string $registration, array $attributes = []): Vehicle
    {
        return $user->client()->firstOrCreate()->vehicles()->create([
            'brand' => 'Toyota',
            'model' => 'Corolla',
            'registration_number' => $registration,
            ...$attributes,
        ]);
    }
}
