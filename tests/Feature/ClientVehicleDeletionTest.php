<?php

namespace Tests\Feature;

use App\Models\Document;
use App\Models\Echeance;
use App\Models\Payment;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\NotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class ClientVehicleDeletionTest extends TestCase
{
    use RefreshDatabase;

    public function test_deleting_a_client_removes_active_and_archived_vehicles_and_preserves_history(): void
    {
        $client = User::factory()->create();
        $vehicle = Vehicle::factory()->for($client)->create();
        $archived = Vehicle::factory()->for($client)->create(['statut' => 'archive']);
        $other = Vehicle::factory()->create();
        [$document, $echeance, $reminder] = $this->scheduleFor($vehicle);
        $sent = $vehicle->reminders()->create(['type' => 'expiry_warning_7d', 'due_date' => today(), 'status' => 'sent']);
        $payment = Payment::factory()->for($client)->create(['reminder_id' => $reminder->id]);
        $request = ServiceRequest::factory()->for($client, 'client')->for($vehicle)->create();

        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->delete(route('admin.clients.destroy', $client))->assertRedirect(route('admin.clients.index'));

        $this->assertSoftDeleted($client);
        $this->assertSoftDeleted($vehicle);
        $this->assertSoftDeleted($archived);
        $this->assertNotSoftDeleted($other);
        $this->assertSame('annulé', $echeance->refresh()->statut);
        $this->assertSame('cancelled', $reminder->refresh()->status);
        $this->assertSame('sent', $sent->refresh()->status);
        $this->assertNotSoftDeleted($document);
        $this->assertNotSoftDeleted($request);
        $this->assertDatabaseHas('payments', ['id' => $payment->id, 'reminder_id' => $reminder->id]);
        $this->get(route('admin.documents.index', ['print' => 1]))->assertOk()->assertSee($vehicle->immatriculation);
        $this->get(route('admin.documents.index'))->assertOk()
            ->assertSee(route('admin.documents.show', $document))
            ->assertDontSee(route('admin.documents.edit', $document));
        $this->get(route('admin.documents.edit', $document))->assertForbidden();
        $this->get(route('documents.renew', $document))->assertNotFound();
    }

    public function test_admin_can_remove_a_legacy_orphan_from_the_vehicle_list_or_detail(): void
    {
        $client = User::factory()->create();
        $orphan = Vehicle::factory()->for($client)->create(['statut' => 'archive']);
        $owned = Vehicle::factory()->for(User::factory()->create(['status' => 'inactive']))->create(['statut' => 'archive']);
        [, $echeance, $reminder] = $this->scheduleFor($orphan);
        $client->delete();
        $orphanUrl = url("/admin/vehicles/{$orphan->id}/orphan");
        $ownedUrl = url("/admin/vehicles/{$owned->id}/orphan");

        $this->actingAs(User::factory()->create(['role' => 'collaborateur']));
        $this->get(route('admin.vehicles.show', $orphan))->assertOk()->assertDontSee($orphanUrl);
        $this->delete($orphanUrl)->assertForbidden();

        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->get(route('admin.vehicles.index'))->assertOk()->assertSee($orphanUrl)->assertDontSee($ownedUrl);
        $this->get(route('admin.vehicles.show', $orphan))->assertOk()
            ->assertSee('Supprimer le véhicule')->assertSee($orphanUrl);
        $this->delete($ownedUrl)->assertForbidden();
        $this->assertNotSoftDeleted($owned);

        $this->delete($orphanUrl.'?from_list=1&status=archive')
            ->assertRedirect(route('admin.vehicles.index', ['status' => 'archive']));
        $this->assertSoftDeleted($orphan);
        $this->assertSame('annulé', $echeance->refresh()->statut);
        $this->assertSame('cancelled', $reminder->refresh()->status);
        $this->delete($orphanUrl)->assertNotFound();
    }

    public function test_client_vehicles_are_also_removed_through_user_administration_and_account_deletion(): void
    {
        $client = User::factory()->create();
        $vehicle = Vehicle::factory()->for($client)->create();
        $client->update(['role' => 'collaborateur']);
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->delete(route('admin.users.destroy', $client))->assertRedirect(route('admin.users.index'));
        $this->assertSoftDeleted($vehicle);

        $owner = User::factory()->create();
        $ownVehicle = Vehicle::factory()->for($owner)->create();
        $this->actingAs($owner)->delete(route('profile.destroy'), ['password' => 'password'])->assertRedirect('/');
        $this->assertGuest();
        $this->assertSoftDeleted($ownVehicle);
    }

    public function test_a_deleted_client_cannot_receive_new_vehicles_from_a_stale_form(): void
    {
        $client = User::factory()->create();
        $client->delete();
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        $this->postJson(route('admin.vehicles.store'), [
            'user_id' => $client->id,
            'make' => 'Toyota',
            'model' => 'Corolla',
            'immatriculation' => 'DELETED-OWNER',
            'type_vehicule' => 'auto',
            'statut' => 'archive',
        ])->assertUnprocessable()->assertJsonValidationErrors('user_id');
        $this->assertDatabaseMissing('vehicles', ['user_id' => $client->id]);
    }

    public function test_a_cancelled_reminder_cannot_be_requeued_or_marked_failed(): void
    {
        Queue::fake();
        $owner = User::factory()->create();
        [$document, , $reminder] = $this->scheduleFor(Vehicle::factory()->for($owner)->create());
        $notifications = app(NotificationService::class);
        $context = ['reminder_id' => $reminder->id];
        $log = $notifications->log($owner, 'email', 'queued', 'document_reminder_processed', $context);
        $reminder->update(['status' => 'cancelled']);

        $this->assertFalse($notifications->sendDocumentReminder($owner, $document, 30, $context));
        Queue::assertNothingPushed();
        $notifications->markNotificationFailed($log->id, 'notification_resource_missing');
        $this->assertSame('cancelled', $reminder->refresh()->status);
    }

    private function scheduleFor(Vehicle $vehicle): array
    {
        $document = Document::factory()->for($vehicle)->create(['user_id' => $vehicle->user_id]);
        $echeance = Echeance::create([
            'document_id' => $document->id,
            'vehicle_id' => $vehicle->id,
            'client_id' => $vehicle->user_id,
            'date_echeance' => today()->addMonth(),
            'type_rappel_1' => today(),
            'type_rappel_2' => today()->addWeek(),
            'type_rappel_3' => today()->addMonth(),
            'type_rappel_4' => today()->addMonth()->addDays(3),
        ]);
        $reminder = $vehicle->reminders()->create([
            'document_id' => $document->id,
            'type' => 'expiry_warning_30d',
            'due_date' => today(),
            'status' => 'pending',
        ]);

        return [$document, $echeance, $reminder];
    }
}
