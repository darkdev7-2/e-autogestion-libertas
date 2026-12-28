<?php

namespace Tests\Feature;

use App\Models\Payment;
use App\Models\PublicServiceRequest;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Services\Gateways\FedaPayConfiguration;
use App\Services\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class FedaPayIntegrationTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET = 'sk_sandbox_AUTOSUR_FIXTURE_ONLY';

    private const WEBHOOK = 'wh_sandbox_AUTOSUR_FIXTURE_ONLY';

    public function test_fedapay_settings_are_admin_only_and_keep_keys_encrypted_and_write_only(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'collaborateur']));
        $this->get('/admin/integrations')->assertForbidden();
        $this->post('/admin/integrations/fedapay', [])->assertForbidden();

        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->saveSandboxSettings();
        $page = $this->get('/admin/integrations')->assertOk();
        $page->assertDontSee(self::SECRET)->assertDontSee(self::WEBHOOK);
        $this->assertStringNotContainsString(self::SECRET, DB::table('settings')->where('key', 'payment.fedapay.configuration')->value('value'));

        $this->from('/admin/integrations')->post('/admin/integrations/fedapay', [
            'fedapay_mode' => 'sandbox', 'fedapay_enabled' => '1',
        ])->assertSessionHasNoErrors();

        Http::fake(['https://sandbox-api.fedapay.com/v1/transactions/search' => Http::response([])]);
        Http::preventStrayRequests();
        $this->post('/admin/integrations/fedapay/test')->assertSessionHas('success');
        Http::assertSent(fn ($request) => $request->method() === 'GET' && $request->hasHeader('Authorization', 'Bearer '.self::SECRET));
    }

    public function test_a_quote_remains_payable_and_settles_once_while_subscription_sales_are_paused(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->saveSandboxSettings();
        $this->patch('/admin/settings/subscriptions', ['enabled' => '0'])
            ->assertRedirect('/admin/settings?section=subscriptions');
        $client = User::factory()->create();
        $quote = ServiceRequest::create([
            'user_id' => $client->id, 'type_prestation' => ServiceRequest::TYPE_ASSURANCE,
            'amount' => 12000, 'status' => ServiceRequest::STATUS_QUOTED,
        ]);

        Http::preventStrayRequests();
        Http::fake([
            'sandbox-api.fedapay.com/v1/transactions' => Http::response(['v1/transaction' => ['id' => 745]]),
            'sandbox-api.fedapay.com/v1/transactions/745/token' => Http::response(['url' => 'https://checkout.fedapay.com/fixture']),
            'sandbox-api.fedapay.com/v1/transactions/745?*' => Http::sequence()
                ->push(['v1/transaction' => ['id' => 745, 'status' => 'approved', 'amount' => 10000, 'currency' => ['iso' => 'XOF']]])
                ->push(['v1/transaction' => ['id' => 745, 'status' => 'approved', 'amount' => 12000, 'currency' => ['iso' => 'XOF'], 'mode' => 'sbin']]),
        ]);
        try {
            app(PaymentService::class)->initiate(
                user: $client,
                amount: 5000,
                description: 'Forfait Pro',
                gatewayName: 'fedapay',
                callbackUrl: route('client.subscription.show'),
                cancelUrl: route('client.subscription.show'),
                metadata: ['purpose' => 'subscription_plan_change', 'subscription_plan' => 'pro'],
            );
            $this->fail('A subscription payment cannot be created during a pause.');
        } catch (\Illuminate\Validation\ValidationException $exception) {
            $this->assertArrayHasKey('subscription', $exception->errors());
        }
        Http::assertNothingSent();

        $this->actingAs($client);
        $data = ['service_request_id' => $quote->id, 'amount' => 1];
        // A form opened before the change may still submit a preselected method.
        $this->post('/app/payments', $data + ['payment_method' => 'mtn_open'])->assertRedirect('https://checkout.fedapay.com/fixture');
        $this->post('/app/payments', $data)->assertRedirect('https://checkout.fedapay.com/fixture');
        $this->assertDatabaseCount('payments', 1);
        $this->assertDatabaseHas('payments', ['amount' => 12000, 'gateway_environment' => 'sandbox', 'payment_method' => null]);
        $transactions = Http::recorded(fn ($request) => $request->url() === 'https://sandbox-api.fedapay.com/v1/transactions');
        $this->assertCount(1, $transactions);
        $this->assertArrayNotHasKey('mode', $transactions->first()[0]->data());
        $this->get(route('client.payments.create', ['service_request_id' => $quote->id]))->assertOk()
            ->assertSeeText('Continuer vers FedaPay')->assertDontSee('name="payment_method"', false);

        $url = '/api/webhooks/payments/fedapay/sandbox';
        $body = json_encode(['name' => 'transaction.approved', 'entity' => ['id' => 745]], JSON_THROW_ON_ERROR);
        $this->call('POST', $url, [], [], [], ['CONTENT_TYPE' => 'application/json'], $body)->assertBadRequest();
        $headers = ['CONTENT_TYPE' => 'application/json', 'HTTP_X_FEDAPAY_SIGNATURE' => $this->sign($body)];
        $this->call('POST', $url, [], [], [], $headers, $body)->assertOk();
        $this->assertSame('pending', Payment::firstOrFail()->status);
        $this->call('POST', $url, [], [], [], $headers, $body)->assertOk();
        $this->call('POST', $url, [], [], [], $headers, $body)->assertOk();
        $this->assertSame(ServiceRequest::STATUS_IN_PROGRESS, $quote->refresh()->status);
        $this->assertTrue(Payment::firstOrFail()->isPaid());
        $this->assertSame('sbin', Payment::firstOrFail()->payment_method);
    }

    public function test_reconciliation_completes_a_pro_payment_started_before_the_pause(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->saveSandboxSettings();
        $client = User::factory()->create();
        $payment = Payment::factory()->for($client)->create([
            'gateway' => 'fedapay', 'gateway_environment' => 'sandbox', 'gateway_transaction_id' => '746',
            'status' => 'pending', 'amount' => 5000, 'currency' => 'XOF', 'created_at' => now()->subMinutes(20),
            'metadata' => ['purpose' => 'subscription_plan_change', 'subscription_plan' => 'pro'],
        ]);
        $this->patch('/admin/settings/subscriptions', ['enabled' => '0'])
            ->assertRedirect('/admin/settings?section=subscriptions');

        Http::preventStrayRequests();
        Http::fake(['sandbox-api.fedapay.com/v1/transactions/746?*' => Http::response([
            'v1/transaction' => ['id' => 746, 'status' => 'transferred', 'amount' => 5000, 'currency_id' => 1],
            'v1/currency' => [['id' => 1, 'iso' => 'XOF']],
        ])]);

        $this->assertSame(1, app(PaymentService::class)->syncPendingPayments());
        $this->assertTrue($payment->refresh()->isPaid());
        $this->assertSame('pro', $client->activeSubscription()->firstOrFail()->plan);
        $this->assertSame('subscription_plan_change', $payment->metadata['purpose']);
    }

    public function test_pro_opens_hosted_checkout_and_records_the_method_from_the_verified_payment(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->saveSandboxSettings();
        $client = User::factory()->create();
        $this->actingAs($client);

        $transaction = ['id' => 748, 'amount' => 5000, 'currency' => ['iso' => 'XOF']];
        $checkoutUrl = 'https://checkout.fedapay.com/pro-hosted-fixture';
        Http::preventStrayRequests();
        Http::fake([
            'sandbox-api.fedapay.com/v1/transactions' => Http::response(['v1/transaction' => ['id' => 748]]),
            'sandbox-api.fedapay.com/v1/transactions/748/token' => Http::response(['url' => $checkoutUrl]),
            'sandbox-api.fedapay.com/v1/transactions/748?*' => Http::sequence()
                ->push(['v1/transaction' => $transaction + ['status' => 'pending', 'mode' => 'card']])
                ->push(['v1/transaction' => $transaction + ['status' => 'approved', 'mode' => 'moov']]),
        ]);

        $this->post(route('client.subscription.checkout'), ['plan' => 'pro'])->assertRedirect($checkoutUrl);
        $this->post(route('client.subscription.checkout'), [
            'plan' => 'pro',
            'payment_method' => 'mtn_open', // A form opened before the change may still submit this value.
        ])->assertRedirect($checkoutUrl);

        $payment = Payment::sole();
        $this->assertNull($payment->payment_method);
        $this->assertArrayNotHasKey('fedapay_payment_method', $payment->metadata);
        $createdTransactions = Http::recorded(fn ($request) => $request->url() === 'https://sandbox-api.fedapay.com/v1/transactions');
        $this->assertCount(1, $createdTransactions);
        $this->assertArrayNotHasKey('mode', $createdTransactions->first()[0]->data());

        $returnUrl = route('client.subscription.show', [
            'payment' => 'success', 'id' => '748', 'payment_reference' => $payment->reference,
            'payment_method' => 'card',
        ]);
        $this->get($returnUrl)->assertOk();
        $this->assertNull($payment->refresh()->payment_method);
        $this->assertFalse($payment->isPaid());

        $this->get($returnUrl)->assertOk();
        $this->assertTrue($payment->refresh()->isPaid());
        $this->assertSame('moov', $payment->payment_method);
        $this->assertSame('pro', $client->activeSubscription()->sole()->plan);

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get('/admin/payments/'.$payment->id)->assertOk()->assertSeeText('Moov Money');
    }

    public function test_a_signed_webhook_can_complete_an_approved_pro_payment_method_when_fedapay_supplies_it_later(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->saveSandboxSettings();
        $client = User::factory()->create();
        $payment = Payment::factory()->for($client)->create([
            'gateway' => 'fedapay', 'gateway_environment' => 'sandbox', 'gateway_transaction_id' => '749',
            'status' => 'pending', 'amount' => 5000, 'currency' => 'XOF', 'payment_method' => 'card',
            'metadata' => ['purpose' => 'subscription_plan_change', 'subscription_plan' => 'pro'],
        ]);

        $transaction = ['id' => 749, 'status' => 'approved', 'amount' => 5000, 'currency' => ['iso' => 'XOF']];
        Http::preventStrayRequests();
        Http::fake(['sandbox-api.fedapay.com/v1/transactions/749?*' => Http::sequence()
            ->push(['v1/transaction' => $transaction])
            ->push(['v1/transaction' => $transaction + ['mode' => 'sbin']]),
        ]);
        $body = json_encode([
            'name' => 'transaction.approved', 'entity' => ['id' => 749, 'mode' => 'moov'],
        ], JSON_THROW_ON_ERROR);
        $headers = ['CONTENT_TYPE' => 'application/json', 'HTTP_X_FEDAPAY_SIGNATURE' => $this->sign($body)];
        $webhook = '/api/webhooks/payments/fedapay/sandbox';

        $this->call('POST', $webhook, [], [], [], $headers, $body)->assertOk();
        $this->assertTrue($payment->refresh()->isPaid());
        $this->assertNull($payment->payment_method);
        $subscription = $client->activeSubscription()->sole();

        $this->call('POST', $webhook, [], [], [], $headers, $body)->assertOk();
        $this->assertSame('sbin', $payment->refresh()->payment_method);
        $this->assertSame($subscription->id, $client->activeSubscription()->sole()->id);
        $this->call('POST', $webhook, [], [], [], $headers, $body)->assertOk();
        Http::assertSentCount(2);

        $this->get('/admin/payments/'.$payment->id)->assertOk()->assertSeeText('Celtiis Cash');
    }

    public function test_public_visit_can_retry_after_an_authoritatively_cancelled_payment(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->saveSandboxSettings();
        auth()->logout();
        $visitor = PublicServiceRequest::create([
            'full_name' => 'Client Test', 'phone' => '2290100000000', 'immatriculation' => 'PAY-TEST-01',
            'requested_date' => now()->toDateString(), 'requested_time' => '12:00', 'pickup_mode' => 'dropoff',
        ]);
        $quote = ServiceRequest::create([
            'public_service_request_id' => $visitor->id, 'public_access_token' => 'local-visit-fixture',
            'public_access_token_expires_at' => now()->addDay(), 'type_prestation' => ServiceRequest::TYPE_VISITE_TECHNIQUE,
            'amount' => 5000, 'status' => ServiceRequest::STATUS_QUOTED,
        ]);
        $url = '/visite-technique/dossier/'.$quote->public_access_token;
        Http::preventStrayRequests();
        Http::fake([
            'sandbox-api.fedapay.com/v1/transactions' => Http::sequence()->push(['id' => 850])->push(['id' => 851]),
            'sandbox-api.fedapay.com/v1/transactions/850/token' => Http::sequence()
                ->push(['url' => 'https://checkout.fedapay.com/visit-first'])
                ->push(['url' => 'https://checkout.fedapay.com/visit-second']),
            'sandbox-api.fedapay.com/v1/transactions/851/token' => Http::response(['url' => 'https://checkout.fedapay.com/visit-new']),
            'sandbox-api.fedapay.com/v1/transactions/850?*' => Http::sequence()->push([
                'id' => 850, 'status' => 'canceled', 'amount' => 5000, 'currency' => ['iso' => 'XOF'],
            ])->push([
                'id' => 850, 'status' => 'expired', 'amount' => 5000, 'currency' => ['iso' => 'XOF'],
            ]),
            'sandbox-api.fedapay.com/v1/transactions/851?*' => Http::sequence()->push([
                'id' => 851, 'status' => 'approved', 'amount' => 5000, 'currency' => ['iso' => 'XOF'],
            ])->push([
                'id' => 851, 'status' => 'approved', 'amount' => 5000, 'currency' => ['iso' => 'XOF'], 'mode' => 'sbin',
            ]),
        ]);

        $this->get($url.'/paiement')->assertOk()
            ->assertSeeText('Continuer vers FedaPay')->assertDontSee('name="payment_method"', false);
        $this->post($url.'/paiement', ['payment_method' => 'moov'])->assertRedirect('https://checkout.fedapay.com/visit-first');
        $this->get($url.'/succes?id=850&status=approved')->assertRedirect($url)->assertSessionHas('error');
        $this->assertSame('quoted', $quote->refresh()->status);
        $this->assertDatabaseHas('payments', ['gateway_transaction_id' => '850', 'status' => 'cancelled']);
        $this->post($url.'/paiement', ['payment_method' => 'card'])->assertRedirect('https://checkout.fedapay.com/visit-second');
        $this->assertDatabaseCount('payments', 1);
        $this->get($url.'/succes?id=850')->assertRedirect($url)->assertSessionHas('error');
        $this->travel(1)->minutes();
        $this->post($url.'/paiement')->assertRedirect('https://checkout.fedapay.com/visit-new');
        $this->get($url.'/succes?id=851&status=canceled')->assertRedirect($url)->assertSessionHas('success');
        $this->assertSame('in_progress', $quote->refresh()->status);
        $this->assertDatabaseCount('payments', 2);
        $transactions = Http::recorded(fn ($request) => $request->url() === 'https://sandbox-api.fedapay.com/v1/transactions');
        $this->assertCount(2, $transactions);
        $this->assertArrayNotHasKey('mode', $transactions->first()[0]->data());
        $this->assertArrayNotHasKey('mode', $transactions->last()[0]->data());
        $this->assertDatabaseHas('payments', ['gateway_transaction_id' => '851', 'status' => 'approved', 'payment_method' => null]);

        $body = json_encode(['name' => 'transaction.approved', 'entity' => ['id' => 851]], JSON_THROW_ON_ERROR);
        $headers = ['CONTENT_TYPE' => 'application/json', 'HTTP_X_FEDAPAY_SIGNATURE' => $this->sign($body)];
        $this->call('POST', '/api/webhooks/payments/fedapay/sandbox', [], [], [], $headers, $body)->assertOk();
        $this->assertDatabaseHas('payments', ['gateway_transaction_id' => '851', 'status' => 'approved', 'payment_method' => 'sbin']);
        $this->assertSame('in_progress', $quote->refresh()->status);
    }

    public function test_client_payment_without_a_quote_delegates_the_choice_to_fedapay(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->saveSandboxSettings();
        $this->actingAs(User::factory()->create());

        Http::preventStrayRequests();
        Http::fake([
            'sandbox-api.fedapay.com/v1/transactions' => Http::response(['id' => 852]),
            'sandbox-api.fedapay.com/v1/transactions/852/token' => Http::response(['url' => 'https://checkout.fedapay.com/client-payment']),
            'sandbox-api.fedapay.com/v1/transactions/852?*' => Http::response([
                'id' => 852, 'status' => 'approved', 'amount' => 2500, 'currency' => ['iso' => 'XOF'], 'mode' => 'sbin',
            ]),
        ]);

        $this->get(route('client.payments.create'))->assertOk()
            ->assertSeeText('Continuer vers FedaPay')->assertDontSee('name="payment_method"', false);
        $this->post(route('client.payments.store'), ['amount' => 2500, 'description' => 'Paiement de test'])
            ->assertRedirect('https://checkout.fedapay.com/client-payment');
        $this->assertDatabaseHas('payments', ['gateway_transaction_id' => '852', 'payment_method' => null]);

        $payment = Payment::sole();
        $this->get(route('client.payments.success', ['id' => '852', 'payment_method' => 'moov']))
            ->assertRedirect(route('client.payments.show', $payment));
        $this->assertTrue($payment->refresh()->isPaid());
        $this->assertSame('sbin', $payment->payment_method);
    }

    public function test_mobile_checkout_uses_the_quote_and_can_retry_link_generation(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->saveSandboxSettings();
        $client = User::factory()->create();
        Sanctum::actingAs($client);
        $quote = ServiceRequest::create([
            'user_id' => $client->id, 'type_prestation' => ServiceRequest::TYPE_TVM,
            'amount' => 1000, 'status' => ServiceRequest::STATUS_QUOTED,
        ]);
        Http::preventStrayRequests();
        Http::fake([
            'sandbox-api.fedapay.com/v1/transactions' => Http::sequence()->push(['id' => 855]),
            'sandbox-api.fedapay.com/v1/transactions/855/token' => Http::sequence()->push([], 502)
                ->push(['url' => 'https://checkout.fedapay.com/mobile-visit']),
        ]);

        $data = ['service_request_id' => $quote->id, 'amount' => 100, 'payment_method' => 'card'];
        $this->postJson('/api/v1/paiements/initier', $data)->assertServiceUnavailable();
        $this->assertDatabaseHas('payments', ['gateway_transaction_id' => '855', 'amount' => 1000, 'status' => 'pending']);
        $this->postJson('/api/v1/paiements/initier', $data)->assertOk()
            ->assertJsonPath('data.payment_url', 'https://checkout.fedapay.com/mobile-visit');
        $this->assertDatabaseCount('payments', 1);
        Http::assertSentCount(3);
    }

    public function test_switching_environment_does_not_reuse_the_other_profiles_keys(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->saveSandboxSettings();
        $this->from('/admin/integrations')->post('/admin/integrations/fedapay', [
            'fedapay_mode' => 'live', 'fedapay_enabled' => '1', 'fedapay_secret_key' => self::SECRET,
        ])->assertSessionHasErrors('fedapay_secret_key')
            ->assertSessionMissing('_old_input.fedapay_secret_key');
        $this->from('/admin/integrations')->post('/admin/integrations/fedapay', [
            'fedapay_mode' => 'live', 'fedapay_enabled' => '1',
        ])->assertSessionHasErrors('fedapay_enabled');
        $this->post('/admin/integrations/fedapay', [
            'fedapay_mode' => 'live', 'fedapay_enabled' => '0',
            'fedapay_secret_key' => 'sk_live_AUTOSUR_FIXTURE_ONLY',
            'fedapay_webhook_secret' => 'wh_live_AUTOSUR_FIXTURE_ONLY',
        ])->assertRedirect('/admin/integrations')->assertSessionHasNoErrors();

        Http::preventStrayRequests();
        Http::fake([
            'https://api.fedapay.com/v1/transactions?*' => Http::response(['message' => 'Bad Request'], 400),
            'https://api.fedapay.com/v1/transactions/search' => Http::response([]),
            'https://sandbox-api.fedapay.com/v1/transactions/search' => Http::response([]),
        ]);
        $this->post('/admin/integrations/fedapay/test')->assertSessionHas('success');
        Http::assertSent(fn ($request) => $request->url() === 'https://api.fedapay.com/v1/transactions/search'
            && $request->method() === 'GET'
            && $request->hasHeader('Authorization', 'Bearer sk_live_AUTOSUR_FIXTURE_ONLY'));
        $this->post('/admin/integrations/fedapay', [
            'fedapay_mode' => 'sandbox', 'fedapay_enabled' => '1',
        ])->assertSessionHasNoErrors();
        $this->post('/admin/integrations/fedapay/test')->assertSessionHas('success');
        Http::assertSentCount(2);
    }

    public function test_sandbox_payments_are_never_fulfilled_on_the_production_site(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->saveSandboxSettings();
        $payment = Payment::factory()->create([
            'gateway' => 'fedapay', 'gateway_environment' => 'sandbox', 'gateway_transaction_id' => '847',
            'status' => 'pending', 'amount' => 12000, 'created_at' => now()->subMinutes(20),
        ]);

        $this->app->detectEnvironment(fn () => 'production');
        $configuration = app(FedaPayConfiguration::class);
        $this->assertFalse($configuration->allowsCheckout($configuration->active()));
        Http::fake();
        $this->assertSame(0, app(PaymentService::class)->syncPendingPayments());
        $this->assertSame('pending', $payment->refresh()->status);
        Http::assertNothingSent();
    }

    public function test_refund_webhooks_keep_a_partial_payment_paid_and_allow_a_later_full_refund(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->saveSandboxSettings();
        $payment = Payment::factory()->create([
            'gateway' => 'fedapay', 'gateway_environment' => 'sandbox', 'gateway_transaction_id' => '746',
            'status' => 'approved', 'paid_at' => now()->subDay(), 'amount' => 1000, 'currency' => 'XOF',
        ]);
        $paidAt = $payment->paid_at->toDateTimeString();
        $transaction = ['id' => 746, 'amount' => 1000, 'currency' => ['iso' => 'XOF']];
        Http::fake(['sandbox-api.fedapay.com/v1/transactions/746?*' => Http::sequence()
            ->push(['v1/transaction' => $transaction + ['status' => 'approved_partially_refunded']])
            ->push(['v1/transaction' => $transaction + ['status' => 'approved_partially_refunded']])
            ->push(['v1/transaction' => $transaction + ['status' => 'refunded']])]);
        Http::preventStrayRequests();
        $body = json_encode(['name' => 'transaction.refunded', 'entity' => ['id' => 746, 'amount' => 50]], JSON_THROW_ON_ERROR);
        $headers = ['CONTENT_TYPE' => 'application/json', 'HTTP_X_FEDAPAY_SIGNATURE' => $this->sign($body)];
        $url = '/api/webhooks/payments/fedapay/sandbox';

        $this->call('POST', $url, [], [], [], $headers, $body)->assertOk();
        $this->assertSame('approved_partially_refunded', $payment->refresh()->metadata['fedapay_status'] ?? null);
        $this->assertTrue($payment->isPaid());
        $this->assertFalse($payment->isRefunded());
        $this->assertDatabaseCount('payment_refund_reconciliations', 0);
        $this->call('POST', $url, [], [], [], $headers, $body)->assertOk();
        $this->call('POST', $url, [], [], [], $headers, $body)->assertOk();
        $this->assertTrue($payment->refresh()->isRefunded());
        $this->assertSame($paidAt, $payment->paid_at->toDateTimeString());
    }

    public function test_admin_can_check_a_live_refund_status_without_recording_a_guessed_amount(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->post('/admin/integrations/fedapay', [
            'fedapay_mode' => 'live', 'fedapay_enabled' => '1',
            'fedapay_secret_key' => 'sk_live_AUTOSUR_FIXTURE_ONLY', 'fedapay_webhook_secret' => 'wh_live_AUTOSUR_FIXTURE_ONLY',
        ])->assertSessionHasNoErrors();
        $payment = Payment::factory()->create([
            'gateway' => 'fedapay', 'gateway_environment' => 'live', 'gateway_transaction_id' => '747',
            'status' => 'approved', 'paid_at' => now()->subDay(), 'amount' => 1000, 'currency' => 'XOF',
        ]);
        $transaction = ['id' => 747, 'status' => 'transferred_partially_refunded', 'currency' => ['iso' => 'XOF']];
        Http::fake(['api.fedapay.com/v1/transactions/747?*' => Http::sequence()
            ->push(['v1/transaction' => $transaction + ['amount' => 999]])
            ->push(['v1/transaction' => $transaction + ['amount' => 1000, 'amount_transferred' => 600]])]);
        Http::preventStrayRequests();

        $path = '/admin/payments/'.$payment->id;
        $this->from($path)->post($path.'/refund-status')->assertRedirect($path)->assertSessionHas('error');
        $this->assertFalse($payment->refresh()->hasFedapayPartialRefund());
        $this->post($path.'/refund-status')->assertRedirect($path)->assertSessionHas('success');
        $this->get($path)->assertOk()->assertSee('FedaPay signale un remboursement partiel');
        $this->assertTrue($payment->refresh()->isPaid());
        $this->assertDatabaseCount('payment_refund_reconciliations', 0);
    }

    private function saveSandboxSettings(): void
    {
        $this->post('/admin/integrations/fedapay', [
            'fedapay_mode' => 'sandbox', 'fedapay_enabled' => '1',
            'fedapay_secret_key' => self::SECRET, 'fedapay_webhook_secret' => self::WEBHOOK,
        ])->assertRedirect('/admin/integrations')->assertSessionHasNoErrors();
    }

    private function sign(string $body): string
    {
        $timestamp = time();

        return "t={$timestamp},s=".hash_hmac('sha256', "{$timestamp}.{$body}", self::WEBHOOK);
    }
}
