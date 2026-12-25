<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class RenewalRequestsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->travelTo(Carbon::parse('2026-12-01 23:30:00', 'UTC'));
    }

    public function test_notifications_show_only_expired_deadlines_for_the_signed_in_client(): void
    {
        $owner = $this->activeClient();
        $expired = $this->vehicle($owner, [
            'insurance_expiry' => '2026-12-01',
            'inspection_due_at' => '2026-12-02',
        ]);
        $this->vehicle($owner, ['insurance_expiry' => '2026-12-03']);
        $this->vehicle($owner, ['insurance_expiry' => '2026-11-30'])->delete();
        $this->vehicle($this->activeClient(), ['insurance_expiry' => '2026-11-30']);

        $this->actingAs($owner)->get('/notifications')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Notifications/Index')
                ->has('notices', 1)
                ->where('notices.0.vehicleId', $expired->id)
                ->where('notices.0.type', 'insurance')
                ->where('notices.0.expiredOn', '2026-12-01')
                ->where('notices.0.requestStatus', null)
            );
    }

    public function test_an_expired_notice_opens_a_prefilled_request_with_the_catalog_fee(): void
    {
        $owner = $this->activeClient();
        $vehicle = $this->vehicle($owner, ['inspection_due_at' => '2026-12-01']);

        $this->actingAs($owner)->get($this->renewalUrl($vehicle, 'inspection'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Renewals/Create')
                ->where('renewal.registrationNumber', $vehicle->registration_number)
                ->where('renewal.expiredOn', '2026-12-01')
                ->where('renewal.service', 'Prise de rendez-vous pour la visite technique')
                ->where('renewal.fee', 1000)
                ->where('renewal.requestStatus', null)
            );

        $this->assertDatabaseCount('service_requests', 0);
    }

    public function test_an_expired_tvm_notice_uses_the_recorded_date_and_its_own_service(): void
    {
        $owner = $this->activeClient();
        $vehicle = $this->vehicle($owner, ['tvm_due_at' => '2026-12-01']);
        $url = $this->renewalUrl($vehicle, 'tvm');

        $this->actingAs($owner)->get('/notifications')->assertInertia(fn (Assert $page) => $page
            ->has('notices', 1)
            ->where('notices.0.type', 'tvm')
            ->where('notices.0.expiredOn', '2026-12-01')
        );
        $this->get($url)->assertInertia(fn (Assert $page) => $page
            ->where('renewal.service', 'Formalités liées à la TVM')
            ->where('renewal.fee', 1000)
        );
    }

    public function test_confirmation_creates_only_one_pending_request_without_taking_payment(): void
    {
        $owner = $this->activeClient();
        $vehicle = $this->vehicle($owner, ['insurance_expiry' => '2026-12-01']);
        $url = $this->renewalUrl($vehicle, 'insurance');

        $this->actingAs($owner)->post($url, ['amount' => 1])->assertRedirect($url);
        $this->post($url)->assertRedirect($url);

        $this->assertDatabaseCount('service_requests', 1);
        $this->assertDatabaseHas('service_requests', [
            'user_id' => $owner->id,
            'vehicle_id' => $vehicle->id,
            'type' => 'insurance',
            'renewal_expires_on' => '2026-12-01',
            'status' => 'pending',
        ]);
        $this->assertDatabaseCount('payments', 0);

        $this->get($url)->assertInertia(fn (Assert $page) => $page
            ->component('Renewals/Create')
            ->where('renewal.requestStatus', 'pending')
        );
    }

    public function test_a_client_cannot_open_or_submit_another_clients_renewal(): void
    {
        $vehicle = $this->vehicle($this->activeClient(), ['insurance_expiry' => '2026-12-01']);
        $url = $this->renewalUrl($vehicle, 'insurance');

        $this->actingAs($this->activeClient())->get($url)->assertNotFound();
        $this->post($url)->assertNotFound();

        $this->assertDatabaseCount('service_requests', 0);
    }

    public function test_renewal_is_unavailable_for_a_date_that_has_not_expired_or_was_replaced(): void
    {
        $owner = $this->activeClient();
        $vehicle = $this->vehicle($owner, [
            'insurance_expiry' => '2026-12-02',
            'inspection_due_at' => '2026-11-30',
        ]);
        $dueToday = $this->renewalUrl($vehicle, 'insurance', '2026-12-02');
        $outdated = $this->renewalUrl($vehicle, 'inspection');

        $this->actingAs($owner)->get($dueToday)->assertNotFound();
        $this->post($dueToday)->assertNotFound();
        $this->get($outdated)->assertNotFound();
        $this->post($outdated)->assertNotFound();

        $this->assertDatabaseCount('service_requests', 0);
    }

    public function test_notifications_require_authentication(): void
    {
        $this->get('/notifications')->assertRedirect(route('login'));
    }

    public function test_an_out_of_range_vehicle_identifier_is_not_found(): void
    {
        $owner = $this->activeClient();
        $url = '/notifications/vehicules/99999999999999999999/renouveler/insurance/2026-12-01';

        $this->actingAs($owner)->get($url)->assertNotFound();
        $this->post($url)->assertNotFound();
    }

    public function test_suspended_accounts_cannot_open_or_submit_renewals(): void
    {
        $owner = User::factory()->create(['status' => 'suspended']);
        $vehicle = $this->vehicle($owner, ['insurance_expiry' => '2026-12-01']);
        $url = $this->renewalUrl($vehicle, 'insurance');

        $this->actingAs($owner)->get('/notifications')->assertForbidden();
        $this->get($url)->assertForbidden();
        $this->post($url)->assertForbidden();

        $this->assertDatabaseCount('service_requests', 0);
    }

    public function test_a_broker_cannot_access_renewals_with_a_former_client_profile(): void
    {
        $broker = User::factory()->create(['role' => 'broker', 'status' => 'active']);
        $vehicle = $this->vehicle($broker, ['insurance_expiry' => '2026-12-01']);
        $url = $this->renewalUrl($vehicle, 'insurance');

        $this->actingAs($broker)->get('/notifications')->assertForbidden();
        $this->get($url)->assertForbidden();
        $this->post($url)->assertForbidden();

        $this->assertDatabaseCount('service_requests', 0);
    }

    private function activeClient(): User
    {
        return User::factory()->create(['role' => 'client', 'status' => 'active']);
    }

    private function vehicle(User $user, array $attributes): Vehicle
    {
        $client = $user->client ?? $user->client()->create();

        return $client->vehicles()->create($attributes + [
            'brand' => 'Toyota',
            'model' => 'Yaris',
            'registration_number' => 'BJ-'.fake()->unique()->numerify('#####'),
        ]);
    }

    private function renewalUrl(Vehicle $vehicle, string $type, string $expiry = '2026-12-01'): string
    {
        return "/notifications/vehicules/{$vehicle->id}/renouveler/{$type}/{$expiry}";
    }
}
