<?php

namespace Tests\Feature;

use App\Models\Document;
use App\Models\Echeance;
use App\Models\Payment;
use App\Models\PublicServiceRequest;
use App\Models\ServiceRequest;
use App\Models\Ticket;
use App\Models\User;
use App\Models\Vehicle;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_backoffice_prioritizes_dossiers_and_respects_action_permissions(): void
    {
        $client = User::factory()->create();
        $requests = collect([ServiceRequest::STATUS_QUOTED, ServiceRequest::STATUS_PENDING, ServiceRequest::STATUS_COMPLETED])
            ->mapWithKeys(fn (string $status) => [$status => ServiceRequest::create([
                'user_id' => $client->id, 'type_prestation' => ServiceRequest::TYPE_TVM, 'status' => $status,
            ])]);
        $pending = $requests[ServiceRequest::STATUS_PENDING];
        $quoted = $requests[ServiceRequest::STATUS_QUOTED];
        $completed = $requests[ServiceRequest::STATUS_COMPLETED];
        $openTicket = Ticket::create(['user_id' => $client->id, 'status' => 'open', 'subject' => 'Assistance locale']);
        Ticket::create(['user_id' => $client->id, 'status' => 'closed', 'subject' => 'Assistance clôturée']);

        $this->actingAs(User::factory()->create(['role' => 'admin']))->get('/admin')->assertOk()
            ->assertSeeInOrder(['Activité globale', 'Encaissements bruts', 'Évolution de l’activité', 'Suivi opérationnel', 'Dossiers à traiter', $pending->referenceNumber(), $quoted->referenceNumber()])
            ->assertSee(route('admin.requests.show', $pending))
            ->assertDontSee($completed->referenceNumber());

        $this->actingAs(User::factory()->create(['role' => 'collaborateur']))->get('/admin')->assertOk()
            ->assertSee('Espace Collaborateur Libertas')
            ->assertSee(route('admin.requests.show', $pending))
            ->assertSee(route('admin.tickets.show', $openTicket))
            ->assertSee(route('admin.documents.create'))
            ->assertDontSee('Assistance clôturée')
            ->assertDontSee('Encaissements bruts')
            ->assertDontSee(route('admin.clients.create'))
            ->assertDontSee(route('admin.users.index'));
        $this->get(route('admin.tickets.show', $openTicket))->assertOk();
        $this->get('/admin/users')->assertForbidden();
        $this->patch(route('admin.tickets.status', $openTicket), ['status' => 'closed'])->assertForbidden();
    }

    public function test_the_internal_provider_can_find_operational_work_and_permitted_actions(): void
    {
        $client = User::factory()->create();
        $partner = User::factory()->create(['role' => 'partner']);
        $new = PublicServiceRequest::factory()->create(['status' => PublicServiceRequest::STATUS_NEW]);
        $qualified = PublicServiceRequest::factory()->create(['status' => PublicServiceRequest::STATUS_QUALIFIED]);
        $cancelled = PublicServiceRequest::factory()->create(['status' => PublicServiceRequest::STATUS_CANCELLED]);
        $requests = collect([
            'quote' => [ServiceRequest::STATUS_PENDING, null],
            'payment' => [ServiceRequest::STATUS_QUOTED, null],
            'internal' => [ServiceRequest::STATUS_IN_PROGRESS, null],
            'partner' => [ServiceRequest::STATUS_IN_PROGRESS, $partner->id],
        ])->map(fn (array $request) => ServiceRequest::create([
            'user_id' => $client->id, 'type_prestation' => ServiceRequest::TYPE_TVM,
            'status' => $request[0], 'partner_id' => $request[1],
        ]));
        $open = Ticket::create(['user_id' => $client->id, 'status' => 'open', 'subject' => 'Assistance à traiter']);
        Ticket::create(['user_id' => $client->id, 'status' => 'closed', 'subject' => 'Assistance clôturée']);

        $this->actingAs(User::factory()->create(['role' => 'prestataire']));
        $this->get('/admin')->assertOk()
            ->assertViewHas('counts', ['public' => 2, 'quotes' => 1, 'internal' => 1, 'tickets' => 1])
            ->assertSeeInOrder(['Dossiers à traiter', 'Demandes publiques', 'Prestations', 'Tickets Support', 'Rappels', 'Clients'])
            ->assertSee('Espace Prestataire interne')
            ->assertSee(route('admin.public-service-requests.show', $new).'#public-request-followup')
            ->assertSee(route('admin.public-service-requests.show', $qualified).'#public-request-action')
            ->assertDontSee($cancelled->referenceNumber())
            ->assertSee(route('admin.clients.create'))
            ->assertSee(route('admin.vehicles.create'))
            ->assertSee(route('admin.documents.create'))
            ->assertDontSee('Encaissements bruts')
            ->assertDontSee(route('admin.users.index'))
            ->assertDontSee(route('admin.settings.index'));

        $this->get(route('admin.dashboard', ['queue' => 'quotes']))->assertOk()
            ->assertSee(route('admin.requests.show', $requests['quote']).'#request-next-title')
            ->assertDontSee($requests['payment']->referenceNumber());
        $this->get(route('admin.dashboard', ['queue' => 'internal']))->assertOk()
            ->assertSee(route('admin.requests.show', $requests['internal']).'#request-next-title')
            ->assertDontSee($requests['partner']->referenceNumber());
        $this->get(route('admin.dashboard', ['queue' => 'tickets']))->assertOk()
            ->assertSee('Assistance à traiter')
            ->assertSee(route('admin.tickets.show', $open).'#ticket-reply')
            ->assertDontSee('Assistance clôturée');
        $this->get(route('admin.users.index'))->assertForbidden();
        $this->patch(route('admin.requests.assign', $requests['quote']), ['partner_id' => $partner->id])->assertForbidden();
    }

    public function test_the_internal_provider_queue_opens_on_pending_work_and_paginates_in_arrival_order(): void
    {
        $client = User::factory()->create();
        $quotes = collect(range(1, 9))->map(fn () => ServiceRequest::create([
            'user_id' => $client->id, 'type_prestation' => ServiceRequest::TYPE_TVM, 'status' => ServiceRequest::STATUS_PENDING,
        ]));

        $this->actingAs(User::factory()->create(['role' => 'prestataire']))->get('/admin')->assertOk()
            ->assertViewHas('queue', 'quotes')
            ->assertSeeInOrder($quotes->take(8)->map->referenceNumber()->all())
            ->assertDontSee($quotes->last()->referenceNumber())
            ->assertSee(route('admin.dashboard', ['queue' => 'quotes', 'page' => 2]));

        $this->get(route('admin.dashboard', ['queue' => 'quotes', 'page' => 2]))->assertOk()
            ->assertSee($quotes->last()->referenceNumber())
            ->assertDontSee($quotes->first()->referenceNumber());
        $this->get('/admin?queue[]=quotes')->assertOk()->assertViewHas('queue', 'quotes');
    }

    public function test_the_dashboard_counts_today_and_excludes_sandbox_payments(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-01 23:30:00', 'UTC'));
        $client = User::factory()->create();
        $vehicle = Vehicle::factory()->for($client, 'user')->create();
        $today = now(config('libertas.timezone_display'))->toDateString();

        $deadlines = ['Ancienne échéance dépassée' => 'expiré', 'TVM à renouveler' => 'actif', 'Ancienne échéance annulée' => 'annulé'];
        foreach ($deadlines as $title => $status) {
            $document = Document::factory()->for($client, 'user')->for($vehicle)->create([
                'title' => $title,
                'expiry_date' => $status === 'expiré' ? '2026-12-01' : $today,
                'status' => $status === 'annulé' ? 'archived' : 'valid',
            ]);
            Echeance::create([
                'document_id' => $document->id, 'vehicle_id' => $vehicle->id, 'client_id' => $client->id,
                'date_echeance' => $status === 'expiré' ? now()->subMonth()->toDateString() : $today,
                'statut' => $status,
            ]);
        }

        Payment::factory()->approved()->create([
            'gateway_environment' => 'live', 'amount' => 1250,
            'created_at' => now()->subMonth(), 'paid_at' => '2026-11-30 23:30:00',
        ]);
        Payment::factory()->approved()->create(['gateway_environment' => 'sandbox', 'amount' => 9876]);
        Payment::factory()->approved()->create([
            'gateway_environment' => 'live', 'amount' => 500, 'status' => 'refunded', 'refunded_at' => now(),
        ]);

        $this->actingAs(User::factory()->create(['role' => 'admin']))->get('/admin')->assertOk()
            ->assertViewHas('countJ7', 1)
            ->assertViewHas('documentStatus', ['valid' => 0, 'expiring' => 1, 'expired' => 1])
            ->assertViewHas('activitySummary', fn (array $summary) => $summary['payments'] === 2 && $summary['gross'] == 1750)
            ->assertViewHas('charts', fn (array $charts) => $charts['gross_payments'] == [1250, 500])
            ->assertSeeInOrder(['TVM à renouveler', 'Ancienne échéance dépassée'])
            ->assertDontSee('Ancienne échéance annulée');
    }

    public function test_the_selected_day_filters_activity_in_benin_time_and_keeps_current_priorities(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-02 14:00:00', 'UTC'));
        $admin = User::factory()->create(['role' => 'admin']);
        $client = User::factory()->create(['name' => 'Client du jour historique', 'created_at' => '2025-06-14 23:00:00']);
        $nextDayClient = User::factory()->create(['name' => 'Client hors période', 'created_at' => '2025-06-15 23:00:00']);
        $vehicle = Vehicle::factory()->for($client, 'user')->create(['created_at' => '2025-06-15 22:59:59']);
        Document::factory()->for($client, 'user')->for($vehicle)->create(['created_at' => '2025-06-15 10:00:00']);
        $historic = ServiceRequest::create(['user_id' => $client->id, 'type_prestation' => ServiceRequest::TYPE_TVM, 'status' => ServiceRequest::STATUS_COMPLETED]);
        $historic->forceFill(['created_at' => '2025-06-15 12:00:00'])->save();
        $public = PublicServiceRequest::factory()->create(['created_at' => '2025-06-15 08:00:00']);
        $publicDossier = ServiceRequest::create(['public_service_request_id' => $public->id, 'user_id' => $client->id, 'type_prestation' => ServiceRequest::TYPE_VISITE_TECHNIQUE, 'status' => ServiceRequest::STATUS_COMPLETED]);
        $publicDossier->forceFill(['created_at' => '2025-06-15 14:00:00'])->save();
        $pending = ServiceRequest::create(['user_id' => $client->id, 'type_prestation' => ServiceRequest::TYPE_TVM, 'status' => ServiceRequest::STATUS_PENDING]);
        Payment::factory()->approved()->create(['user_id' => $client->id, 'amount' => 1250, 'paid_at' => '2025-06-15 22:59:59', 'gateway_environment' => 'live']);
        Payment::factory()->approved()->create(['user_id' => $client->id, 'amount' => 9000, 'paid_at' => '2025-06-15 23:00:00', 'gateway_environment' => 'live']);

        $this->actingAs($admin)->get(route('admin.dashboard', ['period' => 'day', 'date' => '2025-06-15']))->assertOk()
            ->assertSee('15 juin 2025')
            ->assertSee($client->name)
            ->assertDontSee($nextDayClient->name)
            ->assertSee($pending->referenceNumber())
            ->assertViewHas('activitySummary', fn (array $summary) => $summary['requests'] === 2
                && $summary['clients'] === 1 && $summary['vehicles'] === 1 && $summary['documents'] === 1
                && $summary['payments'] === 1 && $summary['gross'] == 1250)
            ->assertViewHas('charts', fn (array $charts) => $charts['gross_payments'] == [1250] && $charts['new_requests'] === [2]);

        $this->get(route('admin.dashboard', ['period' => 'year', 'year' => 2025]))->assertOk()
            ->assertViewHas('activitySummary', fn (array $summary) => $summary['clients'] === 2 && $summary['gross'] == 10250)
            ->assertViewHas('charts', fn (array $charts) => count($charts['labels']) === 12 && $charts['gross_payments'][5] == 10250);

        $this->get(route('admin.dashboard', ['period' => 'range', 'from' => '2025-05-30', 'to' => '2025-06-15']))->assertOk()
            ->assertViewHas('charts', fn (array $charts) => count($charts['labels']) === 17 && $charts['gross_payments'][16] == 1250);
    }

    public function test_invalid_period_filters_return_to_the_dashboard_with_a_validation_error(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-02 14:00:00', 'UTC'));
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        $this->get(route('admin.dashboard', ['period' => 'range', 'from' => '2025-07-01', 'to' => '2025-06-01']))
            ->assertRedirect(route('admin.dashboard'))->assertSessionHasErrors('to', errorBag: 'dashboardPeriod');
        $this->get(route('admin.dashboard', ['period' => 'day', 'date' => '2027-01-01']))
            ->assertRedirect(route('admin.dashboard'))->assertSessionHasErrors('date', errorBag: 'dashboardPeriod');
        $this->get(route('admin.dashboard', ['period' => 'year', 'year' => 2027]))
            ->assertRedirect(route('admin.dashboard'))->assertSessionHasErrors('year', errorBag: 'dashboardPeriod');
    }

    public function test_dashboard_offers_direct_period_links_and_keeps_other_dates_available(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-02 14:00:00', 'UTC'));
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $lastYear = route('admin.dashboard', ['period' => 'year', 'year' => 2025]);

        $this->get(route('admin.dashboard'))->assertOk()
            ->assertSeeInOrder(['Ce mois-ci', 'Année dernière', 'Autre période', 'Afficher les statistiques'])
            ->assertSee($lastYear);

        $this->get($lastYear)->assertOk()
            ->assertSee('Du 1er janvier 2025 au 31 décembre 2025');

        $dayResponse = $this->get(route('admin.dashboard', ['period' => 'day', 'date' => '2025-06-15']))->assertOk()
            ->assertSee('15 juin 2025');
        $this->assertMatchesRegularExpression('/<details class="dashboard-period-custom dashboard-details"\s+open\b/', $dayResponse->getContent());
    }
}
