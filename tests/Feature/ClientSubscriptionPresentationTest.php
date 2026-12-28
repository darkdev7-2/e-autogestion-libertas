<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Str;

class ClientSubscriptionPresentationTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_temporary_bonus_keeps_the_base_formula_visible_in_the_subscription_summary(): void
    {
        $client = User::factory()->create();
        $bonusEndsAt = now(config('libertas.timezone_display'))->addWeek()->startOfDay()->addHours(12);
        $client->subscriptionRewardGrants()->create([
            'type' => 'plan_access',
            'label' => 'Bonus Pro de parrainage',
            'metadata' => ['plan_code' => 'pro'],
            'granted_at' => now()->subDay(),
            'starts_at' => now()->subDay(),
            'ends_at' => $bonusEndsAt,
        ]);

        $response = $this->actingAs($client)->withSession(['locale' => 'fr'])
            ->get(route('client.subscription.show'))->assertOk()
            ->assertSee('href="#plan-offers"', false)
            ->assertSee('href="'.route('client.referrals.index').'"', false);

        $summary = Str::betweenFirst($response->getContent(), '<section id="current-subscription"', '</section>');

        $this->assertStringContainsString('Formule de base', $summary);
        $this->assertStringContainsString('Formule Starter', $summary);
        $this->assertStringContainsString('Formule Pro', $summary);
        $this->assertStringContainsString('Bonus Pro de parrainage', $summary);
        $this->assertStringContainsString('datetime="'.$bonusEndsAt->toDateString().'"', $summary);

        $comparison = Str::betweenFirst($response->getContent(), '<section id="plan-offers"', '</section>');
        $this->assertStringContainsString('Formule de base', $comparison);
        $this->assertStringContainsString('Accès temporaire', $comparison);
    }

    public function test_checkout_options_reflect_payment_availability_and_email_verification(): void
    {
        config(['services.fedapay.secret_key' => '', 'services.fedapay.webhook_secret' => '']);

        $this->actingAs(User::factory()->create())->withSession(['locale' => 'fr']);
        $this->get(route('client.subscription.show'))->assertOk()
            ->assertSeeText('Le paiement en ligne est momentanément indisponible.')
            ->assertDontSee('name="payment_method"', false);

        config(['services.fedapay.secret_key' => 'checkout-fixture-only', 'services.fedapay.webhook_secret' => 'webhook-fixture-only']);
        $checkout = 'action="'.route('client.subscription.checkout').'"';
        $this->get(route('client.subscription.show'))->assertOk()
            ->assertSee($checkout, false)
            ->assertSeeText('Passer à Pro')
            ->assertSeeText('Choisissez votre moyen de paiement sur FedaPay.')
            ->assertDontSee('name="payment_method"', false)
            ->assertSee('href="'.route('public.contact').'"', false);

        $this->actingAs(User::factory()->unverified()->create());
        $this->get(route('client.subscription.show'))->assertOk()
            ->assertSeeText('Confirmer mon email pour payer')
            ->assertSee('href="'.route('verification.notice').'"', false)
            ->assertDontSee($checkout, false);
    }

    public function test_the_payment_feedback_precedes_the_plan_comparison(): void
    {
        config(['services.fedapay.secret_key' => 'checkout-fixture-only', 'services.fedapay.webhook_secret' => 'webhook-fixture-only']);

        $this->actingAs(User::factory()->create())->withSession(['locale' => 'fr']);
        $url = route('client.subscription.show');
        $this->get($url.'?payment=cancelled')->assertOk()->assertSeeInOrder([
            'Paiement interrompu',
            'id="current-subscription"',
            'id="plan-offers"',
        ], false);
    }
}
