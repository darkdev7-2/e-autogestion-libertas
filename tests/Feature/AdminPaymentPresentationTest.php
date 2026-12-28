<?php

namespace Tests\Feature;

use App\Models\Payment;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPaymentPresentationTest extends TestCase
{
    use RefreshDatabase;

    public function test_live_payment_summarizes_the_balances_before_the_reconciliation_form(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $payment = Payment::factory()->approved()->create([
            'gateway_environment' => 'live',
            'amount' => 10000,
        ]);
        $entry = $payment->refundReconciliations()->create([
            'refunded_amount' => 2500,
            'evidence' => 'Remboursement confirmé RF-001',
            'recorded_by' => $admin->id,
        ]);

        $this->actingAs($admin)->get(route('admin.payments.show', $payment))->assertOk()
            ->assertSeeInOrder(['10 000 FCFA', '2 500 FCFA', '7 500 FCFA', 'Rapprochement des remboursements FedaPay'])
            ->assertSee(route('admin.payments.refund-status', $payment))
            ->assertSee(route('admin.payments.refund-reconciliation', $payment))
            ->assertSee('data-refund-net', false)
            ->assertSee('name="refund_revision" value="'.$entry->id.'"', false)
            ->assertSee('Remboursement confirmé RF-001')
            ->assertDontSee('Aucun rappel associé');
    }

    public function test_fully_refunded_payment_shows_zero_net_without_reconciliation_actions(): void
    {
        $payment = Payment::factory()->approved()->create([
            'gateway_environment' => 'live',
            'amount' => 10000,
            'status' => 'refunded',
            'refunded_at' => now(),
        ]);

        $this->actingAs(User::factory()->create(['role' => 'admin']))->get(route('admin.payments.show', $payment))
            ->assertOk()
            ->assertSeeInOrder(['Montant du paiement', '10 000 FCFA', 'Cumul rapproché', '10 000 FCFA', 'Montant net enregistré', '0 FCFA'])
            ->assertDontSee(route('admin.payments.refund-reconciliation', $payment))
            ->assertDontSee(route('admin.payments.refund-status', $payment));
    }

    public function test_backoffice_viewer_can_open_the_related_request_without_seeing_refund_notes(): void
    {
        $client = User::factory()->create();
        $request = ServiceRequest::factory()->create(['user_id' => $client->id]);
        $payment = Payment::factory()->approved()->create([
            'user_id' => $client->id,
            'gateway_environment' => 'live',
            'payable_type' => ServiceRequest::class,
            'payable_id' => $request->id,
            'amount' => 10000,
        ]);
        $payment->refundReconciliations()->create([
            'refunded_amount' => 1500,
            'evidence' => 'Note de rapprochement réservée',
            'recorded_by' => User::factory()->create(['role' => 'admin'])->id,
        ]);

        $this->actingAs(User::factory()->create(['role' => 'collaborateur']))->get(route('admin.payments.show', $payment))
            ->assertOk()
            ->assertSee(route('admin.requests.show', $request))
            ->assertSee($request->referenceNumber())
            ->assertDontSee('Note de rapprochement réservée')
            ->assertDontSee('Montant net enregistré')
            ->assertDontSee(route('admin.payments.refund-reconciliation', $payment));
    }
}
