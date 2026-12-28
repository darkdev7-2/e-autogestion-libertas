<?php

namespace Tests\Feature;

use App\Models\Document;
use App\Models\Echeance;
use App\Models\Payment;
use App\Models\User;
use App\Models\Vehicle;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminReportsPresentationTest extends TestCase
{
    use RefreshDatabase;

    public function test_period_shortcuts_use_local_calendar_days_and_keep_global_totals(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-02 23:30:00', 'UTC'));
        User::factory()->create(['created_at' => '2026-11-26 23:00:00']);
        User::factory()->create(['created_at' => '2026-11-26 22:59:59']);
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        $dashboard = route('admin.reports.index');
        $default = $this->get($dashboard)->assertOk()->viewData('report');
        $seven = $this->get(route('admin.reports.index', ['period' => '7d']))->assertOk()
            ->assertSeeInOrder(['Activité de la période', '27/11/2026', '03/12/2026', 'Suivi opérationnel', 'Totaux actuels'])
            ->assertSee(route('admin.reports.index', ['period' => '90d']))
            ->viewData('report');

        $this->assertSame('30d', $default['period']);
        $this->assertSame(2, $default['activity']['new_clients']);
        $this->assertSame(1, $seven['activity']['new_clients']);
        $this->assertSame(2, $seven['kpis']['clients']);
        $this->assertSame('2026-12-10', $seven['deadline_end']->toDateString());
    }

    public function test_report_shows_the_due_today_document_and_the_approved_xof_total(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-02 23:30:00', 'UTC'));
        $client = User::factory()->create();
        $vehicle = Vehicle::factory()->create(['user_id' => $client->id]);
        $document = Document::factory()->create([
            'user_id' => $client->id, 'vehicle_id' => $vehicle->id, 'title' => 'Attestation à suivre',
        ]);
        Echeance::create([
            'document_id' => $document->id, 'vehicle_id' => $vehicle->id, 'client_id' => $client->id,
            'date_echeance' => '2026-12-03', 'statut' => 'actif',
        ]);
        Payment::factory()->approved()->create(['gateway_environment' => 'live', 'amount' => 2500, 'currency' => 'XOF']);
        Payment::factory()->approved()->create(['gateway_environment' => 'sandbox', 'amount' => 1000, 'currency' => 'XOF']);
        Payment::factory()->approved()->create(['gateway_environment' => 'live', 'amount' => 100, 'currency' => 'USD']);

        $this->actingAs(User::factory()->create(['role' => 'admin']))->get(route('admin.reports.index'))->assertOk()
            ->assertSee('Attestation à suivre')
            ->assertSee(route('admin.documents.show', $document))
            ->assertSee('Aujourd’hui')
            ->assertSeeText('2 500 FCFA');
    }

    public function test_notification_log_shortcut_is_available_only_with_the_existing_permission(): void
    {
        $reports = route('admin.reports.index');
        $notifications = route('admin.notifications.index');

        $this->actingAs(User::factory()->create(['role' => 'collaborateur']))
            ->get($reports)->assertOk()->assertDontSee($notifications);
        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get($reports)->assertOk()->assertSee($notifications);
    }
}
