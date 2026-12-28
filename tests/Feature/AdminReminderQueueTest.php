<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminReminderQueueTest extends TestCase
{
    use RefreshDatabase;

    public function test_queue_prioritizes_due_reminders_and_failures_using_the_local_day(): void
    {
        config(['app.timezone' => 'UTC', 'libertas.timezone_display' => 'Africa/Porto-Novo']);
        $this->travelTo(\Carbon\Carbon::parse('2026-12-02 23:30:00', 'UTC'));
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $vehicle = Vehicle::factory()->create();
        $entries = collect([
            ['2026-12-02', 'pending'],
            ['2026-12-03', 'pending'],
            ['2026-12-01', 'failed'],
            ['2026-12-04', 'pending'],
            ['2026-12-03', 'sent'],
        ])->map(fn (array $entry) => $vehicle->reminders()->create([
            'type' => 'expiry_warning_7d',
            'due_date' => $entry[0],
            'status' => $entry[1],
        ]));

        $response = $this->get(route('admin.reminders.index'))->assertOk()->assertSee('5 rappels');
        $this->assertSame($entries->pluck('id')->all(), $response->viewData('reminders')->getCollection()->pluck('id')->all());
        $this->assertEquals([
            'overdue' => 1,
            'due_today' => 1,
            'failed' => 1,
            'total' => 5,
        ], $response->viewData('overview'));

        $todayUrl = route('admin.reminders.index', ['status' => 'pending', 'window' => 'today']);
        $response->assertSee($todayUrl);
        $filtered = $this->get($todayUrl)->assertOk();
        $this->assertSame([$entries[1]->id], $filtered->viewData('reminders')->getCollection()->pluck('id')->all());
    }

    public function test_shortcuts_keep_search_and_reminder_type_applied(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $vehicle = Vehicle::factory()->create(['immatriculation' => 'FILE-481']);
        $otherVehicle = Vehicle::factory()->create(['immatriculation' => 'FILE-482']);
        $reminder = $vehicle->reminders()->create([
            'type' => 'expiry_warning_7d', 'due_date' => today(), 'status' => 'failed',
        ]);
        $vehicle->reminders()->create([
            'type' => 'expiry_warning_1d', 'due_date' => today(), 'status' => 'failed',
        ]);
        $otherVehicle->reminders()->create([
            'type' => 'expiry_warning_7d', 'due_date' => today(), 'status' => 'failed',
        ]);
        $filters = ['search' => 'FILE-481', 'type' => 'expiry_warning_7d'];
        $failedUrl = route('admin.reminders.index', $filters + ['status' => 'failed']);

        $response = $this->get(route('admin.reminders.index', $filters))->assertOk()->assertSee($failedUrl);
        $this->assertSame(1, $response->viewData('overview')['total']);
        $this->assertSame(1, $response->viewData('overview')['failed']);

        $filtered = $this->get($failedUrl)->assertOk();
        $this->assertSame([$reminder->id], $filtered->viewData('reminders')->getCollection()->pluck('id')->all());
    }

    public function test_empty_queue_explains_automatic_scheduling_and_filtered_empty_state(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        $this->get(route('admin.reminders.index'))->assertOk()
            ->assertSee('Aucun rappel planifié')
            ->assertSee(route('admin.documents.index'))
            ->assertDontSee('<thead', false);

        $this->get(route('admin.reminders.index', ['status' => 'failed']))->assertOk()
            ->assertSee('Aucun rappel ne correspond aux filtres')
            ->assertSee('Réinitialiser')
            ->assertDontSee('Aucun rappel planifié');
    }
}
