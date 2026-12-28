<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\AdminMaintenanceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminSettingsPresentationTest extends TestCase
{
    use RefreshDatabase;

    public function test_settings_open_on_actionable_shortcuts_with_individual_sections(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $maintenanceRoute = route('admin.settings.maintenance.run', 'check-expiries');

        $this->actingAs($admin)->get('/admin/settings')
            ->assertOk()
            ->assertSee('Réglages courants')
            ->assertSee(route('admin.integrations.index', ['section' => 'payments']))
            ->assertSee(route('admin.integrations.index', ['section' => 'notifications']))
            ->assertSee(route('admin.subscriptions.index'))
            ->assertDontSee($maintenanceRoute);

        $this->get('/admin/settings?section=storage')->assertOk()
            ->assertSee('Réglages de l’hébergement')->assertSee('Disque protégé')
            ->assertDontSee($maintenanceRoute);
        $this->get('/admin/settings?section=maintenance')->assertOk()->assertSee($maintenanceRoute);
    }

    public function test_integration_shortcuts_open_the_corresponding_form(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get('/admin/integrations?section=notifications')
            ->assertOk()->assertSee('name="whatsapp_phone_id"', false)
            ->assertDontSee('name="fedapay_mode"', false);
        $this->get('/admin/integrations?section=payments')
            ->assertOk()->assertSee('name="fedapay_mode"', false)
            ->assertDontSee('name="whatsapp_phone_id"', false);
        $this->get('/admin/integrations?section=storage')->assertOk()
            ->assertSee(route('admin.settings.index', ['section' => 'storage']))
            ->assertDontSee('name="storage_provider"', false);
    }

    public function test_maintenance_submission_returns_to_its_section_and_shows_the_result(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $result = [
            'action' => 'check-expiries', 'status' => 'success', 'message' => 'Mise à jour de recette terminée.',
            'processed_count' => 2,
        ];
        $this->mock(AdminMaintenanceService::class, function ($mock) use ($result): void {
            $mock->shouldReceive('run')->once()->with('check-expiries', \Mockery::type(User::class))->andReturn($result);
        });

        $this->actingAs($admin)->post('/admin/settings/maintenance/check-expiries')
            ->assertRedirect('/admin/settings?section=maintenance#maintenance')
            ->assertSessionHas('maintenance_result', $result);
        $this->app->forgetInstance(AdminMaintenanceService::class);
        $this->get('/admin/settings?section=maintenance')->assertOk()->assertSee($result['message']);
    }
}
