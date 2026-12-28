<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\SubscriptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminSubscriptionPresentationTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_list_filters_by_the_recorded_plan_and_renders_readable_statuses(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $pro = User::factory()->create(['name' => 'Awa Pro']);
        $starter = User::factory()->create(['name' => 'David Starter']);
        User::factory()->create(['name' => 'Nadia Sans Formule']);
        $subscriptions = app(SubscriptionService::class);
        $subscriptions->assignPlanToClient($pro, 'pro', false);
        $subscriptions->assignPlanToClient($starter, 'starter', true)
            ->update(['status' => 'trialing', 'trial_ends_at' => now()->subDay()]);

        $this->actingAs($admin)->get('/admin/subscriptions?formule=pro')
            ->assertOk()->assertSee('Awa Pro')->assertSee('Actif')
            ->assertDontSee('David Starter')->assertDontSee('Nadia Sans Formule');

        $this->get('/admin/subscriptions?formule=unassigned')
            ->assertOk()->assertSee('Nadia Sans Formule')->assertDontSee('Awa Pro');

        $this->get('/admin/subscriptions?formule=starter')
            ->assertOk()->assertSee('David Starter')->assertSee('Expiré')->assertDontSee('Awa Pro');
    }

    public function test_plan_and_client_forms_can_be_opened_and_saved_in_the_admin_dialog(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $client = User::factory()->create(['name' => 'Client Atelier']);
        $commercial = User::factory()->create(['role' => 'commercial']);
        $clientEdit = "/admin/subscriptions/clients/{$client->id}/edit";
        $clientUpdate = "/admin/subscriptions/clients/{$client->id}";
        $planEdit = '/admin/subscriptions/plans/pro/edit';
        $headers = ['X-Admin-Edit' => '1'];

        $this->actingAs($admin)->get($clientEdit)
            ->assertOk()->assertSee('Client Atelier')->assertSee('data-admin-edit-form', false);
        $this->get($planEdit)->assertOk()->assertSee('data-admin-edit-form', false);
        $this->get("/admin/subscriptions/clients/{$commercial->id}/edit")->assertForbidden();
        $this->get('/admin/subscriptions/plans/unknown/edit')->assertNotFound();
        $this->patchJson($clientUpdate, ['plan' => 'invalid'], $headers)->assertUnprocessable()->assertJsonValidationErrors('plan');
        $this->patchJson($clientUpdate, ['plan' => 'pro'], $headers)->assertNoContent();
        $this->assertDatabaseHas('subscriptions', ['user_id' => $client->id, 'plan' => 'pro', 'status' => 'active']);

        $data = [
            'label' => 'Pro Atelier', 'summary' => 'Suivi des véhicules',
            'trial_days' => 14, 'included_benefits_text' => "Rappels\nDocuments",
            'referral_plan_code' => 'starter', 'referral_plan_days' => 10, 'referral_support_priority_days' => 5,
        ];
        $this->patchJson('/admin/subscriptions/plans/pro', $data, $headers)->assertNoContent();
        $this->assertDatabaseHas('subscription_plans', ['code' => 'pro', 'label' => 'Pro Atelier', 'trial_days' => 14]);

        $this->patch($clientUpdate.'?from_list=1&search=Atelier&formule=pro', ['plan' => 'starter'])
            ->assertRedirect('/admin/subscriptions?search=Atelier&formule=pro');
    }
}
