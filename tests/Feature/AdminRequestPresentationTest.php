<?php

namespace Tests\Feature;

use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminRequestPresentationTest extends TestCase
{
    use RefreshDatabase;

    public function test_pending_request_shows_quote_before_secondary_actions(): void
    {
        $client = User::factory()->create(['name' => 'Client de recette']);
        $request = ServiceRequest::factory()->create([
            'user_id' => $client->id,
            'type_prestation' => ServiceRequest::TYPE_IMMATRICULATION,
            'description' => 'Le client souhaite faire immatriculer son véhicule.',
        ]);
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        $this->get(route('admin.requests.show', $request))->assertOk()
            ->assertSeeInOrder([
                $request->referenceNumber(),
                'Émettre un devis',
                route('admin.requests.quote', $request),
                'Demandeur et véhicule',
                $client->name,
                'Modifier l’affectation',
                route('admin.requests.assign', $request),
                'Détails de la demande',
            ])
            ->assertSee($request->description)
            ->assertDontSee(route('admin.requests.remind-payment', $request));
    }

    public function test_assignment_opens_again_when_the_broker_selection_is_invalid(): void
    {
        $request = ServiceRequest::factory()->create();
        $page = route('admin.requests.show', $request);
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        $this->from($page)->patch(route('admin.requests.assign', $request), ['partner_id' => $request->user_id])
            ->assertRedirect($page)
            ->assertSessionHasErrors('partner_id');

        $response = $this->get($page)->assertOk();
        $html = new \DOMDocument;
        @$html->loadHTML($response->getContent());
        $xpath = new \DOMXPath($html);
        $this->assertSame(1.0, $xpath->evaluate('count(//details[@class="request-record-assignment"][@open])'));
    }

    public function test_a_payable_guest_request_offers_the_public_payment_link_once(): void
    {
        $request = ServiceRequest::factory()->guest()->create([
            'status' => ServiceRequest::STATUS_QUOTED,
            'amount' => 15000,
        ]);
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        $response = $this->get(route('admin.requests.show', $request))->assertOk()
            ->assertSee(route('admin.requests.remind-payment', $request))
            ->assertSee('15 000 FCFA')
            ->assertSee(route('public.technical-visit.dossier.show', $request->public_access_token))
            ->assertDontSee(route('admin.requests.quote', $request));
        $paymentUrl = route('public.technical-visit.dossier.payment', $request->public_access_token);
        $this->assertSame(1, substr_count($response->getContent(), 'href="'.$paymentUrl.'"'));
    }

    public function test_completed_request_recap_hides_mutations_for_a_closed_case(): void
    {
        $request = ServiceRequest::factory()->create([
            'status' => ServiceRequest::STATUS_COMPLETED,
            'amount' => 4700,
        ]);
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        $this->get(route('admin.requests.show', $request))->assertOk()
            ->assertSee('Devis enregistré')
            ->assertSee('4 700 FCFA')
            ->assertDontSee('Modifier l’affectation')
            ->assertDontSee(route('admin.requests.quote', $request))
            ->assertDontSee(route('admin.requests.complete', $request))
            ->assertDontSee('Supprimer la prestation');
    }
}
