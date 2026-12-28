<?php

namespace Tests\Feature;

use App\Models\Payment;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClientPaymentPresentationTest extends TestCase
{
    use RefreshDatabase;

    public function test_client_filters_their_entire_payment_history_and_keeps_the_filter_on_page_two(): void
    {
        $client = User::factory()->create();
        $older = Payment::factory()->for($client)->approved()->create([
            'description' => 'Assurance avec Celtiis', 'payment_method' => 'sbin', 'created_at' => now()->subDay(),
        ]);
        Payment::factory()->count(8)->for($client)->approved()->create();
        Payment::factory()->for($client)->create(['description' => 'Dossier en attente']);
        Payment::factory()->approved()->create(['description' => 'Paiement d’un autre client']);

        $this->actingAs($client)->get(route('client.payments.index', ['status' => 'approved']))->assertOk()
            ->assertViewHas('payments', fn ($payments) => $payments->total() === 9 && $payments->count() === 8)
            ->assertDontSeeText('Dossier en attente')
            ->assertDontSeeText('Paiement d’un autre client')
            ->assertSee('status=approved&amp;page=2', false);

        $this->get(route('client.payments.index', ['status' => 'approved', 'page' => 2]))->assertOk()
            ->assertSeeText('Assurance avec Celtiis')->assertSeeText('Celtiis Cash')
            ->assertSee(route('client.payments.show', $older));
    }

    public function test_a_filter_with_no_transactions_can_be_cleared(): void
    {
        $client = User::factory()->create();
        Payment::factory()->for($client)->create(['description' => 'Paiement en cours']);

        $this->actingAs($client)->get(route('client.payments.index', ['status' => 'failed']))->assertOk()
            ->assertDontSeeText('Paiement en cours')->assertSeeText('Voir tous les paiements');
        $this->get(route('client.payments.index', ['status' => ['invalid']]))->assertOk()
            ->assertSeeText('Paiement en cours');
    }

    public function test_payment_details_show_the_confirmed_method_and_link_to_the_clients_quote(): void
    {
        $client = User::factory()->create();
        $quote = ServiceRequest::factory()->for($client, 'client')->create();
        $payment = Payment::factory()->for($client)->approved()->create([
            'payable_type' => ServiceRequest::class,
            'payable_id' => $quote->id,
            'amount' => 15000,
            'payment_method' => 'sbin',
        ]);

        $this->actingAs($client)->get(route('client.payments.show', $payment))->assertOk()
            ->assertSeeText('Détail du paiement')
            ->assertSeeText('15 000')
            ->assertSeeText('FCFA')
            ->assertSeeText('Celtiis Cash')
            ->assertSeeText($payment->transaction_ref)
            ->assertSeeText($payment->gateway_transaction_id)
            ->assertSeeText('Confirmé le')
            ->assertSee(route('client.requests.show', $quote));
    }

    public function test_pending_payment_details_hide_provisional_methods_and_unrelated_quotes(): void
    {
        $client = User::factory()->create();
        $quote = ServiceRequest::factory()->create();
        $payment = Payment::factory()->for($client)->create([
            'payable_type' => ServiceRequest::class,
            'payable_id' => $quote->id,
            'payment_method' => 'moov',
        ]);

        $this->actingAs($client)->get(route('client.payments.show', $payment))->assertOk()
            ->assertSeeText('En attente')
            ->assertDontSeeText('Moov Money')
            ->assertDontSeeText('Aucun rappel associé à ce paiement.')
            ->assertDontSee(route('client.requests.show', $quote));

        $this->actingAs(User::factory()->create())->get(route('client.payments.show', $payment))->assertForbidden();
    }
}
