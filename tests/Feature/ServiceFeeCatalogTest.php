<?php

namespace Tests\Feature;

use App\Models\ServiceFee;
use App\Models\ServiceRequest;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Services\ServiceQuotePricing;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ServiceFeeCatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_fee_can_be_hidden_and_republished_without_losing_its_plan_settings(): void
    {
        $fee = ServiceFee::query()->where('code', 'tvm')->firstOrFail();
        $plan = SubscriptionPlan::query()->where('code', 'pro')->firstOrFail();
        $fee->subscriptionPlans()->attach($plan, ['mode' => ServiceFee::MODE_FIXED, 'fee' => 700]);

        $action = "/admin/service-fees/{$fee->id}/publication";
        $this->actingAs(User::factory()->create(['role' => 'collaborateur']));
        $this->patch($action, ['is_published' => false])->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        $this->patchJson($action, ['is_published' => 'invalid'])->assertUnprocessable()
            ->assertJsonValidationErrors('is_published');
        $this->patch($action, ['is_published' => false, 'fee' => 1])->assertRedirect('/admin/service-fees');
        $this->assertDatabaseHas('service_fees', ['id' => $fee->id, 'fee' => $fee->fee, 'is_published' => false]);
        $this->assertDatabaseHas('subscription_plan_service_fees', ['service_fee_id' => $fee->id, 'fee' => 700]);
        $this->get('/tarifs')->assertDontSee($fee->label);

        $this->patch($action, ['is_published' => true])->assertRedirect('/admin/service-fees');
        $this->get('/tarifs')->assertSee($fee->label);
    }

    public function test_modal_edit_saves_with_a_distinct_response_and_returns_field_errors(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $fee = ServiceFee::query()->where('code', 'tvm')->firstOrFail();
        $headers = ['X-Admin-Edit' => '1'];
        $data = [
            'label' => 'Nouveaux frais TVM',
            'request_type' => $fee->request_type,
            'fee' => 0,
            'is_published' => true,
        ];

        $this->patchJson(route('admin.service-fees.update', $fee), $data, $headers)
            ->assertUnprocessable()->assertJsonValidationErrors('fee');
        $this->assertDatabaseHas('service_fees', ['id' => $fee->id, 'fee' => $fee->fee]);
        $data['fee'] = 1600;
        $this->patchJson(route('admin.service-fees.update', $fee), $data, $headers)
            ->assertNoContent()->assertSessionHas('success', __('Tarif mis à jour.'));
        $this->assertDatabaseHas('service_fees', ['id' => $fee->id, 'label' => $data['label'], 'fee' => 1600]);
    }

    public function test_fee_actions_stay_on_the_current_catalog_page_after_deletion(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        config(['libertas.admin_list_per_page' => 4]);
        $fee = ServiceFee::create([
            'label' => 'Tarif de la dernière page',
            'request_type' => ServiceRequest::TYPE_TVM,
            'fee' => 500,
            'is_published' => true,
        ]);

        $this->patch(route('admin.service-fees.publication', ['serviceFee' => $fee, 'page' => 2]), ['is_published' => false])
            ->assertRedirect(route('admin.service-fees.index', ['page' => 2]));
        $this->delete(route('admin.service-fees.destroy', ['serviceFee' => $fee, 'page' => 2]))
            ->assertRedirect(route('admin.service-fees.index'));
    }

    public function test_admin_can_manage_fees_published_on_the_pricing_page(): void
    {
        $this->get('/')->assertOk()->assertDontSee('id="frais-de-service"', false)->assertDontSee('Formalités liées à la TVM');
        $this->get('/tarifs')->assertOk()->assertSee('id="frais-de-service"', false)->assertSee('Formalités liées à la TVM')->assertSee('5 000 FCFA');

        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->get('/admin/service-fees')->assertOk()->assertSee('Coûts des prestations')
            ->assertSee('href="'.route('public.tarifs').'#frais-de-service"', false);
        $this->get('/admin/service-fees/create')->assertOk()->assertSee('Prix de la prestation');

        $data = [
            'label' => 'Frais de retrait de dossier',
            'request_type' => ServiceRequest::TYPE_AUTRE,
            'fee' => 2300,
            'is_published' => false,
        ];

        $this->post('/admin/service-fees', $data)->assertRedirect('/admin/service-fees');
        $id = DB::table('service_fees')->where('label', $data['label'])->value('id');

        $this->get('/admin/service-fees')->assertOk()->assertSee($data['label'])->assertSee('Masqué');
        $this->get("/admin/service-fees/{$id}/edit")->assertOk()->assertSee($data['label']);
        $this->get('/')->assertOk()->assertDontSee($data['label']);
        $this->get('/tarifs')->assertOk()->assertDontSee($data['label']);

        $data['fee'] = 3400;
        $data['is_published'] = true;
        $this->patch("/admin/service-fees/{$id}", $data)->assertRedirect('/admin/service-fees');
        $this->get('/')->assertOk()->assertDontSee($data['label']);
        $this->get('/tarifs')->assertOk()->assertSee($data['label'])->assertSee('3 400 FCFA');

        $this->delete("/admin/service-fees/{$id}")->assertRedirect('/admin/service-fees');
        $this->assertDatabaseMissing('service_fees', ['id' => $id]);
        $this->get('/')->assertOk()->assertDontSee($data['label']);
        $this->get('/tarifs')->assertOk()->assertDontSee($data['label']);
    }

    public function test_catalog_requires_an_active_admin_and_valid_tariff_data(): void
    {
        $this->get('/admin/service-fees')->assertRedirect('/admin/login');

        foreach (['collaborateur', 'prestataire', 'partner', 'client'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]));
            $this->get('/admin/service-fees')->assertForbidden();
            $this->post('/admin/service-fees', [])->assertForbidden();
        }

        $this->actingAs(User::factory()->create(['role' => 'admin', 'status' => 'inactive']));
        $this->post('/admin/service-fees', [])->assertForbidden();

        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->postJson('/admin/service-fees', [
            'label' => '',
            'request_type' => 'invalid',
            'fee' => -500,
            'is_published' => 'invalid',
        ])->assertUnprocessable()->assertJsonValidationErrors(['label', 'request_type', 'fee', 'is_published']);
        $this->postJson('/admin/service-fees', [
            'label' => 'Devis assurance test',
            'request_type' => ServiceRequest::TYPE_ASSURANCE,
            'fee' => ServiceQuotePricing::MAX_TOTAL,
            'is_published' => true,
        ])->assertUnprocessable()->assertJsonValidationErrors('fee');
        $this->assertDatabaseCount('service_fees', 4);
    }

    public function test_new_quotes_use_current_fees_and_keep_their_original_details(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $id = DB::table('service_fees')->where('code', 'insurance_renewal')->value('id');
        $tariff = [
            'label' => 'Renouvellement assurance test',
            'request_type' => ServiceRequest::TYPE_ASSURANCE,
            'fee' => 1800,
            'is_published' => true,
        ];

        $this->patch("/admin/service-fees/{$id}", $tariff)->assertRedirect('/admin/service-fees');
        $request = ServiceRequest::create(['type_prestation' => ServiceRequest::TYPE_ASSURANCE]);

        $this->post("/admin/requests/{$request->id}/quote", [
            'tariff' => 'insurance_renewal',
            'external_amount' => 7000,
            'amount' => 1,
        ])->assertRedirect("/admin/requests/{$request->id}");
        $this->assertDatabaseHas('service_requests', [
            'id' => $request->id,
            'amount' => 8800,
            'quote_tariff_label' => $tariff['label'],
            'quote_service_fee' => 1800,
            'quote_external_amount' => 7000,
        ]);

        $this->delete("/admin/service-fees/{$id}")->assertRedirect('/admin/service-fees');
        $this->get("/admin/requests/{$request->id}")->assertOk()->assertSee('8 800 FCFA')->assertSee($tariff['label']);

        $pending = ServiceRequest::create(['type_prestation' => ServiceRequest::TYPE_ASSURANCE]);
        $this->postJson("/admin/requests/{$pending->id}/quote", ['amount' => 1])
            ->assertUnprocessable()->assertJsonValidationErrors('tariff');
    }

    public function test_quotes_require_review_when_the_displayed_fee_changes(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $request = ServiceRequest::create(['type_prestation' => ServiceRequest::TYPE_TVM]);
        $url = "/admin/requests/{$request->id}";
        $form = $this->get($url)->assertOk()->assertSee('1 000 FCFA');
        preg_match('/name="catalog_version" value="([^"]+)"/', $form->getContent(), $version);

        $id = DB::table('service_fees')->where('code', 'tvm')->value('id');
        $this->patch("/admin/service-fees/{$id}", [
            'label' => 'Formalités liées à la TVM',
            'request_type' => ServiceRequest::TYPE_TVM,
            'fee' => 1700,
            'is_published' => true,
        ])->assertRedirect('/admin/service-fees');

        $this->from($url)->post("{$url}/quote", [
            'tariff' => 'tvm',
            'catalog_version' => $version[1] ?? '',
        ])->assertRedirect($url)->assertSessionHasErrors('catalog_version');
        $this->assertNull($request->refresh()->amount);
        $updatedForm = $this->get($url)->assertOk()->assertSee('1 700 FCFA')->assertSee('Les tarifs ont changé.');
        $this->post("{$url}/quote", [
            'tariff' => 'tvm',
            'catalog_version' => $updatedForm->viewData('quoteCatalogVersion'),
        ])->assertRedirect($url)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('service_requests', ['id' => $request->id, 'amount' => 1700]);
    }

    public function test_manual_price_requires_review_if_a_tariff_was_published_in_the_meantime(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $request = ServiceRequest::create(['type_prestation' => ServiceRequest::TYPE_AUTRE]);
        $url = "/admin/requests/{$request->id}";
        $this->get($url)->assertOk()->assertSee('Montant du devis (FCFA)');

        $this->post('/admin/service-fees', [
            'label' => 'Service supplémentaire',
            'request_type' => ServiceRequest::TYPE_AUTRE,
            'fee' => 5900,
            'is_published' => true,
        ])->assertRedirect('/admin/service-fees');

        $this->postJson("{$url}/quote", ['amount' => 2100])
            ->assertUnprocessable()->assertJsonValidationErrors('catalog_version');
        $this->assertNull($request->refresh()->amount);
    }
}
