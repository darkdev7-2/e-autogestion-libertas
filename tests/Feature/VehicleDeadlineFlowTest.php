<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class VehicleDeadlineFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_editing_a_deadline_updates_the_dashboard_and_invalidates_the_old_renewal_link(): void
    {
        $this->withoutVite();
        $this->travelTo(Carbon::parse('2026-12-01 12:00:00', 'Africa/Porto-Novo'));

        $client = User::factory()->create(['role' => 'client', 'status' => 'active']);
        $vehicleDetails = [
            'brand' => 'Toyota',
            'model' => 'Corolla',
            'registration_number' => 'AB 1234 RB',
            'tvm_due_at' => '2026-11-30',
        ];

        $this->actingAs($client)->post('/mes-vehicules', $vehicleDetails)
            ->assertRedirect('/mes-vehicules');

        $id = $client->vehicles()->sole()->id;
        $renewal = "/notifications/vehicules/{$id}/renouveler/tvm/2026-11-30";

        $this->get('/notifications')->assertInertia(fn (Assert $page) => $page
            ->component('Notifications/Index')
            ->has('notices', 1)
            ->where('notices.0.vehicleId', $id)
            ->where('notices.0.type', 'tvm'));
        $this->get($renewal)->assertOk();

        $this->patch("/mes-vehicules/{$id}", [...$vehicleDetails, 'tvm_due_at' => '2027-04-10'])
            ->assertRedirect('/mes-vehicules');

        $this->get('/dashboard')->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->where('vehicles.0.tvmDueAt', '2027-04-10'));
        $this->get('/notifications')->assertInertia(fn (Assert $page) => $page
            ->where('notices', []));
        $this->post($renewal)->assertNotFound();
        $this->assertDatabaseCount('service_requests', 0);
    }
}
