<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ServiceRequestWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_admin_assigns_a_request_to_an_active_broker_and_can_reassign_it(): void
    {
        $admin = $this->account('admin');
        $firstBroker = $this->account('broker');
        $secondBroker = $this->account('broker');
        $dossier = $this->dossier($this->account('client'));

        $this->actingAs($admin)->patch("/admin/dossiers/{$dossier->id}/affectation", [
            'broker_id' => $firstBroker->id,
        ])->assertRedirect('/admin/dossiers');

        $this->assertDatabaseHas('service_requests', ['id' => $dossier->id, 'broker_id' => $firstBroker->id]);

        $this->actingAs($admin)->patch("/admin/dossiers/{$dossier->id}/affectation", [
            'broker_id' => $secondBroker->id,
        ])->assertRedirect('/admin/dossiers');

        $this->actingAs($firstBroker)->get('/courtier/dossiers')
            ->assertInertia(fn (Assert $page) => $page->component('Dossiers/Index')->has('dossiers.data', 0));

        $this->actingAs($firstBroker)->patch("/courtier/dossiers/{$dossier->id}/statut", [
            'status' => 'in_progress',
        ])->assertNotFound();
    }

    public function test_assignment_rejects_inactive_brokers_and_non_administrators(): void
    {
        $admin = $this->account('admin');
        $client = $this->account('client');
        $inactiveBroker = $this->account('broker', 'inactive');
        $dossier = $this->dossier($client);

        $this->actingAs($admin)->patch("/admin/dossiers/{$dossier->id}/affectation", [
            'broker_id' => $inactiveBroker->id,
        ])->assertSessionHasErrors('broker_id');

        $this->actingAs($admin)->patch("/admin/dossiers/{$dossier->id}/affectation", [
            'broker_id' => $client->id,
        ])->assertSessionHasErrors('broker_id');

        $this->actingAs($client)->patch("/admin/dossiers/{$dossier->id}/affectation", [
            'broker_id' => $this->account('broker')->id,
        ])->assertForbidden();

        $this->assertNull($dossier->fresh()->broker_id);
    }

    public function test_broker_lists_only_assigned_requests_and_updates_only_the_status(): void
    {
        $broker = $this->account('broker');
        $otherBroker = $this->account('broker');
        $owner = $this->account('client');
        $admin = $this->account('admin');
        $own = $this->dossier($owner);
        $other = $this->dossier($owner);
        $this->dossier($owner);
        $this->assignDossier($admin, $own, $broker);
        $this->assignDossier($admin, $other, $otherBroker);

        $this->actingAs($broker)->get('/courtier/dossiers')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Dossiers/Index')
                ->where('mode', 'broker')
                ->has('dossiers.data', 1)
                ->where('dossiers.data.0.id', $own->id)
                ->missing('dossiers.data.0.user_id')
                ->missing('dossiers.data.0.admin_notes')
                ->missing('dossiers.data.0.quote'));

        $this->actingAs($broker)->patch("/courtier/dossiers/{$other->id}/statut", [
            'status' => 'completed',
        ])->assertNotFound();

        $this->actingAs($broker)->patch("/courtier/dossiers/{$own->id}/statut", [
            'status' => 'in_progress',
            'broker_id' => $otherBroker->id,
            'external_amount' => 1,
        ])->assertRedirect('/courtier/dossiers');

        $this->assertDatabaseHas('service_requests', [
            'id' => $own->id,
            'status' => 'in_progress',
            'broker_id' => $broker->id,
            'quoted_external_amount' => null,
        ]);

        $this->actingAs($broker)->patch("/courtier/dossiers/{$own->id}/statut", [
            'status' => 'cancelled',
        ])->assertSessionHasErrors('status');
        $this->actingAs($broker)->get('/mes-demandes')->assertForbidden();
        $this->actingAs($owner)->get('/courtier/dossiers')->assertForbidden();
    }

    public function test_admin_validates_a_server_priced_quote_visible_only_to_its_client(): void
    {
        config(['service_fees.insurance_renewal' => [
            'label' => 'Renouvellement de l’assurance',
            'fee' => 1000,
            'additionalCost' => 'Montant de la prime',
        ]]);

        $admin = $this->account('admin');
        $owner = $this->account('client');
        $otherClient = $this->account('client');
        $broker = $this->account('broker');
        $own = $this->dossier($owner);
        $this->dossier($otherClient);
        $this->assignDossier($admin, $own, $broker);

        $this->actingAs($owner)->patch("/admin/dossiers/{$own->id}/montant", [
            'external_amount' => 26_500,
        ])->assertForbidden();

        $this->actingAs($broker)->patch("/admin/dossiers/{$own->id}/montant", [
            'external_amount' => 26_500,
        ])->assertForbidden();

        $this->actingAs($admin)->patch("/admin/dossiers/{$own->id}/montant", [
            'fee' => 1,
            'external_amount' => 26_500,
        ])->assertRedirect('/admin/dossiers');

        $this->assertDatabaseHas('service_requests', [
            'id' => $own->id,
            'quoted_service_fee' => 1000,
            'quoted_external_amount' => 26_500,
            'quote_validated_by' => $admin->id,
            'status' => 'pending',
        ]);

        $this->travel(5)->minutes();
        $this->actingAs($admin)->patch("/admin/dossiers/{$own->id}/montant", [
            'external_amount' => 26_500,
        ])->assertRedirect('/admin/dossiers');
        $this->assertDatabaseCount('payments', 0);
        $this->assertSame(1, AuditLog::where('action', 'service_request.quote_validated')->count());

        $this->actingAs($owner)->get('/mes-demandes')->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Dossiers/Index')
                ->where('mode', 'client')
                ->has('dossiers.data', 1)
                ->where('dossiers.data.0.id', $own->id)
                ->where('dossiers.data.0.quote.fee', 1000)
                ->where('dossiers.data.0.quote.externalAmount', 26_500)
                ->where('dossiers.data.0.quote.total', 27_500)
                ->where('dossiers.data.0.quote.externalLabel', 'Montant de la prime')
                ->missing('dossiers.data.0.admin_notes'));

        $this->actingAs($otherClient)->get('/mes-demandes')->assertOk()
            ->assertInertia(fn (Assert $page) => $page->has('dossiers.data', 1)
                ->where('dossiers.data.0.quote', null));

    }

    private function account(string $role, string $status = 'active'): User
    {
        return User::factory()->create(['role' => $role, 'status' => $status]);
    }

    private function dossier(User $owner): ServiceRequest
    {
        return $owner->serviceRequests()->create([
            'type' => 'insurance',
            'status' => 'pending',
            'description' => 'Renouveler l’assurance',
            'admin_notes' => 'Note interne',
        ]);

    }

    private function assignDossier(User $admin, ServiceRequest $dossier, User $broker): void
    {
        $this->actingAs($admin)->patch("/admin/dossiers/{$dossier->id}/affectation", [
            'broker_id' => $broker->id,
        ])->assertRedirect('/admin/dossiers');
    }
}
