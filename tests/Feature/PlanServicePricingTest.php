<?php

namespace Tests\Feature;

use App\Models\ServiceFee;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Services\RequestService;
use App\Services\SubscriptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PlanServicePricingTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_filters_by_effective_billing_mode_and_sees_the_actual_price(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->setMode('pro', 'insurance_renewal', 'included');
        $base = '/admin/subscriptions/pro/service-fees';
        $discounted = ServiceFee::where('code', 'inspection_transport')->firstOrFail();
        $reverted = ServiceFee::where('code', 'inspection_appointment')->firstOrFail();
        $this->patch($base.'/'.$discounted->id, ['mode' => 'fixed', 'fee' => 3600])->assertSessionHasNoErrors();
        $this->patch($base.'/'.$reverted->id, ['mode' => 'fixed', 'fee' => 700])->assertSessionHasNoErrors();
        $reverted->update(['fee' => 650, 'is_published' => false]);

        $page = $this->get($base)->assertOk()->assertSee('3 600 FCFA')->assertSee('0 FCFA')
            ->assertSee('La prime d’assurance est ajoutée au devis.')
            ->assertSee('Tarif catalogue appliqué')->assertSee('Masqué');
        $this->assertSame(['included' => 1, 'fixed' => 1, 'catalogue' => 2, 'all' => 4], $page->viewData('modeCounts'));
        $this->assertSame(
            [$discounted->id],
            $this->get($base.'?billing=fixed')->assertOk()->viewData('fees')->getCollection()->modelKeys(),
        );
        $this->assertContains(
            $reverted->id,
            $this->get($base.'?billing=catalogue')->assertOk()->viewData('fees')->getCollection()->modelKeys(),
        );
    }

    public function test_plan_fee_editor_supports_the_dialog_and_preserves_the_list_context_for_regular_posts(): void
    {
        $fee = ServiceFee::where('code', 'inspection_transport')->firstOrFail();
        $base = '/admin/subscriptions/pro/service-fees';
        $url = $base.'/'.$fee->id;
        $headers = ['X-Admin-Edit' => '1'];
        $this->actingAs(User::factory()->create(['role' => 'prestataire']))->get($url.'/edit')->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'admin']))->get($url.'/edit?billing=catalogue')
            ->assertOk()->assertSee('data-admin-edit-form', false);

        $this->patchJson($url, ['mode' => 'fixed', 'fee' => 3600], $headers)->assertNoContent();
        $this->patchJson($url, ['mode' => 'fixed', 'fee' => 5000], $headers)
            ->assertUnprocessable()->assertJsonValidationErrors('fee');
        $this->patch($url.'?from_list=1&billing=fixed', ['mode' => 'included'])
            ->assertRedirect($base.'?billing=fixed');
        $this->get($base.'?billing=included')->assertOk()->assertSee($fee->label)->assertSee('0 FCFA');
    }

    public function test_admin_configures_pack_rates_displayed_on_the_pricing_page(): void
    {
        $fee = ServiceFee::where('code', 'inspection_transport')->firstOrFail();
        $url = "/admin/subscriptions/pro/service-fees/{$fee->id}";
        $this->actingAs(User::factory()->create(['role' => 'prestataire']));
        $this->patchJson($url, ['mode' => 'fixed', 'fee' => 3600])->assertForbidden();

        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->get('/admin/subscriptions/pro/service-fees')->assertOk()->assertSee($fee->label);
        $this->patchJson($url, ['mode' => 'fixed', 'fee' => 6000])
            ->assertUnprocessable()->assertJsonValidationErrors('fee');
        $this->patch($url, ['mode' => 'fixed', 'fee' => 3600])
            ->assertRedirect('/admin/subscriptions/pro/service-fees');

        $this->get('/')->assertOk()->assertDontSee('3 600 FCFA');
        $this->get('/tarifs')->assertOk()->assertSee('3 600 FCFA');

        $fee->update(['is_published' => false]);
        $this->get('/tarifs')->assertOk()->assertDontSee('3 600 FCFA');
        $fee->update(['is_published' => true]);

        $this->patch($url, ['mode' => 'catalogue'])->assertRedirect('/admin/subscriptions/pro/service-fees');
        $this->get('/tarifs')->assertOk()->assertDontSee('3 600 FCFA');
    }

    public function test_quote_uses_the_clients_pack_and_preserves_the_insurance_premium(): void
    {
        $client = User::factory()->create();
        app(SubscriptionService::class)->assignPlanToClient($client, 'pro');
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->setMode('pro', 'insurance_renewal', 'included');

        $request = ServiceRequest::create(['user_id' => $client->id, 'type_prestation' => ServiceRequest::TYPE_ASSURANCE]);
        $quoteUrl = "/admin/requests/{$request->id}/quote";
        $this->postJson($quoteUrl, ['tariff' => 'insurance_renewal'])->assertUnprocessable()
            ->assertJsonValidationErrors('external_amount');
        $this->post($quoteUrl, ['tariff' => 'insurance_renewal', 'external_amount' => 9000])
            ->assertRedirect("/admin/requests/{$request->id}");

        $this->assertDatabaseHas('service_requests', [
            'id' => $request->id,
            'quote_plan_label' => 'Formule Pro',
            'quote_service_fee' => 0,
            'quote_external_amount' => 9000,
            'amount' => 9000,
        ]);

        $guest = ServiceRequest::create(['type_prestation' => ServiceRequest::TYPE_ASSURANCE]);
        $this->post("/admin/requests/{$guest->id}/quote", ['external_amount' => 9000])
            ->assertRedirect("/admin/requests/{$guest->id}");
        $this->assertDatabaseHas('service_requests', ['id' => $guest->id, 'amount' => 10000]);
    }

    public function test_customer_confirms_an_included_quote_without_a_payment(): void
    {
        $client = User::factory()->create();
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->setMode('starter', 'inspection_appointment', 'included');
        $request = ServiceRequest::create(['user_id' => $client->id, 'type_prestation' => ServiceRequest::TYPE_VISITE_TECHNIQUE]);
        $this->post("/admin/requests/{$request->id}/quote", ['tariff' => 'inspection_appointment'])
            ->assertRedirect("/admin/requests/{$request->id}");
        $this->assertDatabaseHas('service_requests', ['id' => $request->id, 'amount' => 0, 'status' => 'quoted']);

        $url = "/requests/{$request->id}";
        $confirmUrl = "/app/requests/{$request->id}/accept-included";
        $this->actingAs(User::factory()->create())->post($confirmUrl)->assertForbidden();
        $this->actingAs($client)->get($url)->assertOk()->assertSee('Confirmer la prestation');
        $this->get("/app/requests/{$request->id}/pay")->assertForbidden();

        app(SubscriptionService::class)->assignPlanToClient($client, 'enterprise');
        $beforeConfirmation = $request->fresh();
        $this->post($confirmUrl)->assertRedirect($url);
        $this->assertSame(ServiceRequest::STATUS_IN_PROGRESS, $request->refresh()->status);
        $this->assertDatabaseCount('payments', 0);

        try {
            app(RequestService::class)->deleteRequest($beforeConfirmation);
            $this->fail('A confirmed request must not be deleted through a stale copy.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('deletion', $exception->errors());
        }
        $this->assertNotSoftDeleted($request);
    }

    public function test_expired_pro_trial_no_longer_grants_a_pack_rate_on_a_new_quote(): void
    {
        $client = User::factory()->create();
        app(SubscriptionService::class)->assignPlanToClient($client, 'pro', true);
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->setMode('pro', 'tvm', 'included');
        $this->travel(31)->days();

        $request = ServiceRequest::create(['user_id' => $client->id, 'type_prestation' => ServiceRequest::TYPE_TVM]);
        $this->post("/admin/requests/{$request->id}/quote", ['tariff' => 'tvm'])
            ->assertRedirect("/admin/requests/{$request->id}");

        $this->assertDatabaseHas('service_requests', [
            'id' => $request->id,
            'quote_plan_label' => null,
            'amount' => 1000,
        ]);
    }

    public function test_activating_pro_for_a_client_in_trial_grants_active_pro_access(): void
    {
        $client = User::factory()->create();
        $subscriptions = app(SubscriptionService::class);
        $subscriptions->assignPlanToClient($client, 'pro', true);

        $this->assertSame('active', $subscriptions->assignPlanToClient($client, 'pro')->status);
        $this->travel(31)->days();
        $this->assertSame('pro', $subscriptions->effectivePlanContextForUser($client)['effective_plan_code']);
    }

    public function test_quote_form_can_display_validation_errors_for_malformed_fields(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $request = ServiceRequest::create(['type_prestation' => ServiceRequest::TYPE_ASSURANCE]);
        $url = "/admin/requests/{$request->id}";

        $this->from($url)->post("{$url}/quote", [
            'tariff' => ['invalid'],
            'external_amount' => ['invalid'],
        ])->assertRedirect($url)->assertSessionHasErrors(['tariff', 'external_amount']);
        $this->get($url)->assertOk()->assertSee('Prime d’assurance');
    }

    private function setMode(string $plan, string $service, string $mode): void
    {
        $fee = ServiceFee::where('code', $service)->firstOrFail();
        $this->patch("/admin/subscriptions/{$plan}/service-fees/{$fee->id}", ['mode' => $mode])
            ->assertRedirect("/admin/subscriptions/{$plan}/service-fees");
    }
}
