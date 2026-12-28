<?php

namespace Tests\Feature;

use App\Models\Document;
use App\Models\Payment;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdminCrudPresentationTest extends TestCase
{
    use RefreshDatabase;

    public function test_core_admin_lists_use_the_shared_layout_and_keep_their_actions(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        $this->get(route('admin.dashboard'))->assertOk()
            ->assertSee('assets/css/admin-ui.css')
            ->assertSee('class="app-sidebar" data-bs-theme="light"', false);

        foreach (['clients', 'vehicles', 'documents'] as $resource) {
            $this->get(route("admin.{$resource}.index"))->assertOk()
                ->assertSee('assets/css/admin-ui.css')
                ->assertSee('admin-table-region', false)
                ->assertSee('class="app-sidebar" data-bs-theme="light"', false);
        }

        $this->get(route('admin.clients.index'))->assertOk()
            ->assertSee('data-bs-target="#modal-import-clients"', false)
            ->assertSee('id="modal-import-clients"', false)
            ->assertSee(route('admin.clients.create'));
    }

    public function test_editable_lists_offer_a_dialog_and_use_the_autosur_footer(): void
    {
        config(['app.name' => 'Laravel']);
        $client = User::factory()->create();
        $vehicle = Vehicle::factory()->for($client, 'user')->create();
        Document::factory()->for($client, 'user')->for($vehicle)->create();
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        foreach (['clients', 'vehicles', 'documents', 'users', 'service-fees'] as $resource) {
            $response = $this->get(route("admin.{$resource}.index"))->assertOk()
                ->assertSee('data-admin-edit', false)
                ->assertSee('id="admin-edit-dialog"', false);
            preg_match('~<footer class="app-footer [^>]*>.*?</footer>~s', $response->getContent(), $footer);
            $this->assertStringContainsString('AutoSûr', $footer[0] ?? '');
            $this->assertStringNotContainsString('Laravel', $footer[0] ?? '');
        }
    }

    public function test_backoffice_list_routes_use_eight_rows_per_page(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $commercial = User::factory()->create(['role' => 'commercial']);

        $lists = [
            [route('admin.clients.index'), 'clients'],
            [route('admin.vehicles.index'), 'vehicles'],
            [route('admin.documents.index'), 'documents'],
            [route('admin.requests.index'), 'requests'],
            [route('admin.public-service-requests.index'), 'requests'],
            [route('admin.users.index'), 'users'],
            [route('admin.payments.index'), 'payments'],
            [route('admin.tickets.index'), 'tickets'],
            [route('admin.reminders.index'), 'reminders'],
            [route('admin.referrals.index'), 'sponsorships'],
            [route('admin.notifications.index'), 'logs'],
            [route('admin.subscriptions.index'), 'clients'],
            [route('admin.service-fees.index'), 'fees'],
            [route('admin.subscriptions.service-fees.index', 'pro'), 'fees'],
            [route('admin.commercials.index'), 'commercials'],
            [route('admin.commercials.index'), 'corrections'],
            [route('admin.commercials.show', $commercial), 'clients'],
        ];

        foreach ($lists as [$url, $name]) {
            $paginator = $this->get($url)->assertOk()->viewData($name);
            $this->assertInstanceOf(LengthAwarePaginator::class, $paginator, $url);
            $this->assertSame(8, $paginator->perPage(), $url);
        }
    }

    public function test_list_actions_respect_record_state_and_admin_permissions(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create(['role' => 'collaborateur']);
        $client = User::factory()->create(['role' => 'client']);
        $open = ServiceRequest::factory()->create(['status' => ServiceRequest::STATUS_PENDING]);
        $withPayment = ServiceRequest::factory()->create(['status' => ServiceRequest::STATUS_QUOTED]);
        Payment::factory()->for($withPayment, 'payable')->create();
        $formAction = fn (string $route, mixed $record): string => 'method="POST" action="'.route($route, $record).'"';
        $fromList = fn (ServiceRequest $record): array => ['serviceRequest' => $record, 'from_list' => 1];

        $this->actingAs($admin);
        $this->get(route('admin.requests.index'))->assertOk()
            ->assertSee($formAction('admin.requests.destroy', $fromList($open)), false)
            ->assertDontSee($formAction('admin.requests.destroy', $fromList($withPayment)), false);
        $this->get(route('admin.users.index'))->assertOk()
            ->assertSee($formAction('admin.users.toggle-status', $user), false)
            ->assertSee($formAction('admin.clients.lifecycle.update', $client), false)
            ->assertDontSee($formAction('admin.users.toggle-status', $client), false)
            ->assertDontSee($formAction('admin.users.toggle-status', $admin), false);

        $this->actingAs($user);
        $this->get(route('admin.requests.index'))->assertOk()
            ->assertDontSee($formAction('admin.requests.destroy', $fromList($open)), false);
    }

    public function test_deactivation_is_idempotent_and_blocks_existing_access(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $staff = User::factory()->create(['role' => 'prestataire']);
        $url = route('admin.users.toggle-status', $staff);

        $this->actingAs($staff)->get(route('admin.clients.index'))->assertOk();
        $this->actingAs($admin)->patch($url, ['status' => 'inactive'])->assertRedirect();
        $this->patch($url, ['status' => 'inactive'])->assertRedirect();
        $this->assertSame('inactive', $staff->refresh()->status);
        $this->actingAs($staff)->get(route('admin.clients.index'))->assertForbidden();
        $this->get(route('vehicles.index'))->assertForbidden();

        Sanctum::actingAs($staff);
        $this->getJson('/api/v1/documents')->assertForbidden();
    }

    public function test_list_archive_preserves_the_current_vehicle_filters(): void
    {
        $vehicle = Vehicle::factory()->create(['statut' => 'actif']);
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $filters = ['search' => 'Auto', 'status' => 'actif', 'page' => 2];
        $archiveUrl = route('admin.vehicles.destroy', ['vehicle' => $vehicle, 'from_list' => 1] + $filters);

        $this->delete($archiveUrl)->assertRedirect(route('admin.vehicles.index', $filters));
        $this->assertSame('archive', $vehicle->refresh()->statut);
    }

    public function test_service_request_pages_keep_the_overall_counts_and_navigate_to_older_records(): void
    {
        $client = User::factory()->create();
        $partner = User::factory()->create(['role' => 'partner']);
        $requests = ServiceRequest::factory()->for($client, 'client');
        $oldest = $requests->create(['status' => ServiceRequest::STATUS_PENDING]);
        $requests->count(2)->create(['status' => ServiceRequest::STATUS_QUOTED]);
        $requests->count(6)->create(['status' => ServiceRequest::STATUS_IN_PROGRESS, 'partner_id' => $partner->id]);
        $requests->count(2)->create(['status' => ServiceRequest::STATUS_COMPLETED]);
        $requests->create()->delete();
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        $summary = ['pending' => 1, 'quoted' => 2, 'in_progress' => 6, 'unassigned' => 5];
        $first = $this->get(route('admin.requests.index'))->assertOk()
            ->assertViewHas('requestSummary', $summary)
            ->assertSee('11 dossiers')
            ->assertDontSee($oldest->referenceNumber())
            ->assertSee(route('admin.requests.index', ['page' => 2]));
        $this->assertCount(8, $first->viewData('requests'));

        $second = $this->get(route('admin.requests.index', ['page' => 2]))->assertOk()
            ->assertViewHas('requestSummary', $summary)
            ->assertSee('11 dossiers')
            ->assertSee($oldest->referenceNumber());
        $this->assertCount(3, $second->viewData('requests'));
    }

    public function test_document_print_export_still_contains_every_document(): void
    {
        $client = User::factory()->create();
        $vehicle = Vehicle::factory()->for($client, 'user')->create();
        Document::factory()->for($client, 'user')->for($vehicle)->count(9)->create();
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        $export = $this->get(route('admin.documents.index', ['print' => 1]))->assertOk();
        $this->assertCount(9, $export->viewData('documents'));
    }

    public function test_client_pages_keep_their_own_layout(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'client']));

        $vehicles = $this->get(route('vehicles.index'))->assertOk()->assertDontSee('assets/css/admin-ui.css');
        $this->assertSame(10, $vehicles->viewData('vehicles')->perPage());

        $documents = $this->get(route('documents.index'))->assertOk()->assertDontSee('assets/css/admin-ui.css');
        $this->assertSame(20, $documents->viewData('documents')->perPage());
    }

    public function test_client_record_groups_verification_actions_and_counts_in_the_activity_tabs(): void
    {
        $client = User::factory()->unverified()->create();
        $client->client()->create(['ville' => 'Cotonou', 'adresse' => 'Rue du test']);
        $vehicle = Vehicle::factory()->for($client, 'user')->create();
        Document::factory()->for($client, 'user')->for($vehicle)->create();
        ServiceRequest::factory()->for($client, 'client')->for($vehicle)->create();
        Payment::factory()->for($client, 'user')->create();

        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $record = $this->get(route('admin.clients.show', $client))->assertOk()
            ->assertSee('Rue du test')
            ->assertSee('id="admin-edit-dialog"', false)
            ->assertSee('data-admin-edit', false)
            ->assertSee('value="verify"', false)
            ->assertSee('value="resend_verification"', false)
            ->assertSee('value="resend_invitation"', false)
            ->assertSee('value="suspend"', false);
        $this->assertTrue($record->viewData('client')->relationLoaded('serviceRequests'));

        $html = new \DOMDocument;
        @$html->loadHTML($record->getContent());
        $xpath = new \DOMXPath($html);
        foreach (['vehicles' => 1, 'documents' => 1, 'requests' => 1, 'payments' => 1, 'tickets' => 0] as $tab => $count) {
            $this->assertSame((string) $count, $xpath->evaluate("normalize-space(//*[@id='{$tab}-tab']/span)"));
        }

        $this->actingAs(User::factory()->create(['role' => 'collaborateur']));
        $this->get(route('admin.clients.show', $client))->assertOk()
            ->assertDontSee('value="verify"', false)
            ->assertDontSee('data-admin-edit', false);
    }

    public function test_cancelling_a_client_edit_returns_to_its_origin(): void
    {
        $client = User::factory()->create(['name' => 'Client Démo', 'status' => 'active']);
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        $filters = ['search' => 'Démo', 'status' => 'active', 'sort' => 'name'];
        $filteredList = route('admin.clients.index', $filters);
        $editFromList = route('admin.clients.edit', ['client' => $client] + $filters);
        $this->get($filteredList)->assertOk()->assertSee($editFromList);
        $this->get($editFromList)->assertOk()
            ->assertSee('href="'.e($filteredList).'" class="btn btn-secondary">Annuler</a>', false);

        $record = route('admin.clients.show', $client);
        $editFromRecord = route('admin.clients.edit', ['client' => $client, 'from' => 'record']);
        $this->get($record)->assertOk()->assertSee($editFromRecord);
        $this->get($editFromRecord)->assertOk()
            ->assertSee('href="'.e($record).'" class="btn btn-secondary">Annuler</a>', false);

        $this->get(route('admin.clients.edit', $client))->assertOk()
            ->assertSee('href="'.e(route('admin.clients.index')).'" class="btn btn-secondary">Annuler</a>', false);
    }

    public function test_vehicle_record_keeps_actions_and_groups_activity_into_selectable_tabs(): void
    {
        $owner = User::factory()->create(['name' => 'Propriétaire Démo']);
        $vehicle = Vehicle::factory()->for($owner, 'user')->create();
        $document = Document::factory()->for($owner, 'user')->for($vehicle)->create(['title' => 'Attestation Démo']);
        $vehicle->reminders()->create(['document_id' => $document->id, 'type' => 'expiry_warning_7d', 'due_date' => now()]);
        $partner = User::factory()->create(['role' => 'partner']);
        $vehicle->partners()->attach($partner);
        $newPartner = User::factory()->create(['role' => 'partner']);
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        $url = route('admin.vehicles.show', ['vehicle' => $vehicle, 'tab' => 'partners']);
        $response = $this->get($url)->assertOk()
            ->assertSee(route('admin.clients.show', $owner))
            ->assertSee(route('admin.documents.show', $document))
            ->assertSee(route('admin.vehicles.partners.destroy', [$vehicle, $partner]))
            ->assertSee('id="admin-edit-dialog"', false)
            ->assertSee('data-admin-edit', false);
        $html = new \DOMDocument;
        @$html->loadHTML($response->getContent());
        $xpath = new \DOMXPath($html);

        foreach (['documents', 'reminders', 'partners'] as $tab) {
            $this->assertSame('1', $xpath->evaluate("normalize-space(//*[@id='{$tab}-tab']/span)"));
        }
        $this->assertSame('true', $xpath->evaluate("string(//*[@id='partners-tab']/@aria-selected)"));
        $this->assertSame('false', $xpath->evaluate("string(//*[@id='documents-tab']/@aria-selected)"));

        $this->from($url)->post(route('admin.vehicles.partners.store', $vehicle), ['partner_id' => $newPartner->id])
            ->assertRedirect($url);
        $this->assertDatabaseHas('vehicle_user', ['vehicle_id' => $vehicle->id, 'user_id' => $newPartner->id]);
    }

    public function test_vehicle_actions_match_the_backoffice_role_and_keep_navigation_active(): void
    {
        $vehicle = Vehicle::factory()->for(User::factory(), 'user')->create();
        User::factory()->create(['role' => 'partner']);
        $assignment = route('admin.vehicles.partners.store', $vehicle);

        $this->actingAs(User::factory()->create(['role' => 'collaborateur']));
        $this->get(route('admin.vehicles.index'))->assertOk()->assertDontSee(route('admin.vehicles.export'));
        $this->get(route('vehicles.show', $vehicle))->assertOk()
            ->assertSee(route('admin.vehicles.edit', $vehicle))
            ->assertDontSee($assignment)
            ->assertDontSee('Archiver le véhicule')
            ->assertSee('aria-current="true"', false);

        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->get(route('admin.vehicles.index'))->assertOk()->assertSee(route('admin.vehicles.export'));
        $this->get(route('admin.vehicles.show', $vehicle))->assertOk()
            ->assertSee($assignment)
            ->assertSee('Archiver le véhicule');
    }
}
