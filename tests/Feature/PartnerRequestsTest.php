<?php

namespace Tests\Feature;

use App\Models\PublicServiceRequest;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PartnerRequestsTest extends TestCase
{
    use RefreshDatabase;

    public function test_vehicle_type_filters_match_the_linked_vehicle_or_public_request_and_keep_partner_scope(): void
    {
        $partner = User::factory()->create(['role' => 'partner']);
        $client = User::factory()->create(['name' => 'Client Moto']);
        $moto = Vehicle::factory()->for($client)->create(['type_vehicule' => 'moto', 'immatriculation' => 'MO-COURTIER']);
        $car = Vehicle::factory()->for($client)->create(['type_vehicule' => 'auto']);
        $public = PublicServiceRequest::factory()->create(['type_vehicule' => 'moto']);
        $assigned = ServiceRequest::factory()->create([
            'partner_id' => $partner->id, 'user_id' => $client->id, 'vehicle_id' => $moto->id,
            'status' => ServiceRequest::STATUS_IN_PROGRESS,
        ]);
        $guest = ServiceRequest::factory()->guest()->create([
            'partner_id' => $partner->id, 'public_service_request_id' => $public->id, 'status' => ServiceRequest::STATUS_QUOTED,
        ]);
        $carRequest = ServiceRequest::factory()->create([
            'partner_id' => $partner->id, 'user_id' => $client->id, 'vehicle_id' => $car->id,
            'public_service_request_id' => $public->id,
        ]);
        $otherMoto = ServiceRequest::factory()->create(['user_id' => $client->id, 'vehicle_id' => $moto->id]);

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get(route('admin.requests.index', ['type_vehicule' => 'moto']))->assertOk()
            ->assertSee($assigned->referenceNumber())->assertSee($guest->referenceNumber())
            ->assertSee($otherMoto->referenceNumber())->assertDontSee($carRequest->referenceNumber());

        $this->actingAs($partner)->get(route('partner.requests.index', ['type_vehicule' => 'moto']))->assertOk()
            ->assertViewHas('counts', ['ready' => 1, 'started' => 0, 'waiting' => 1, 'history' => 0, 'all' => 2])
            ->assertSee($assigned->referenceNumber())->assertSee($guest->referenceNumber())
            ->assertDontSee($otherMoto->referenceNumber())->assertDontSee($carRequest->referenceNumber());
        $this->get(route('partner.requests.index', [
            'type_vehicule' => 'moto', 'stage' => 'ready', 'search' => 'MO-COURTIER',
        ]))->assertOk()->assertSee($assigned->referenceNumber())->assertDontSee($guest->referenceNumber());
        $this->get(route('partner.requests.show', $guest))->assertOk()->assertSeeText('Moto');
    }

    public function test_the_partner_can_search_and_paginate_only_their_assigned_requests(): void
    {
        $partner = User::factory()->create(['role' => 'partner']);
        $other = User::factory()->create(['role' => 'partner']);
        $client = User::factory()->create(['name' => 'Awa Recette']);
        $vehicle = Vehicle::factory()->for($client, 'user')->create(['immatriculation' => 'BJ-COURTIER']);
        $ready = ServiceRequest::factory()->count(9)->create([
            'partner_id' => $partner->id, 'user_id' => $client->id, 'vehicle_id' => $vehicle->id,
            'status' => ServiceRequest::STATUS_IN_PROGRESS,
        ]);
        $publicRequest = PublicServiceRequest::factory()->create([
            'full_name' => 'Client Public Demo', 'immatriculation' => 'PUBLIC-001',
        ]);
        $waiting = ServiceRequest::factory()->guest()->create([
            'partner_id' => $partner->id, 'status' => ServiceRequest::STATUS_QUOTED, 'public_service_request_id' => $publicRequest->id,
        ]);
        $unassigned = ServiceRequest::factory()->create(['user_id' => $client->id, 'vehicle_id' => $vehicle->id, 'partner_id' => $other->id]);

        $this->actingAs($partner)->get(route('partner.dashboard'))->assertOk()
            ->assertSee(route('partner.requests.index', ['stage' => 'ready']))
            ->assertSee(route('partner.requests.index', ['stage' => 'waiting']))
            ->assertDontSee($unassigned->referenceNumber());

        $filters = ['stage' => 'ready', 'search' => 'BJ-COURTIER'];
        $page = $this->get(route('partner.requests.index', $filters))->assertOk()
            ->assertSee('Awa Recette')->assertDontSee($waiting->referenceNumber())->assertDontSee($unassigned->referenceNumber());
        $this->assertCount(8, $page->viewData('requests'));
        $this->assertSame(['ready' => 9, 'started' => 0, 'waiting' => 0, 'history' => 0, 'all' => 9], $page->viewData('counts'));
        $this->get(route('partner.requests.index', $filters + ['page' => 2]))->assertOk()->assertSee($ready->first()->referenceNumber());
        $this->get(route('partner.requests.index', ['search' => strtolower($ready->first()->referenceNumber())]))
            ->assertOk()->assertSee($ready->first()->referenceNumber())->assertDontSee($ready->last()->referenceNumber());
        $this->get(route('partner.requests.index', ['stage' => 'waiting', 'search' => 'PUBLIC-001']))
            ->assertOk()->assertSee($waiting->referenceNumber())->assertSee('Client Public Demo');
        $this->get(route('partner.requests.show', $unassigned))->assertForbidden();
    }

    public function test_the_partner_can_take_charge_and_complete_when_the_request_is_ready(): void
    {
        $this->freezeSecond();
        $partner = User::factory()->create(['role' => 'partner']);
        $other = User::factory()->create(['role' => 'partner']);
        $request = ServiceRequest::factory()->create(['partner_id' => $partner->id, 'status' => ServiceRequest::STATUS_IN_PROGRESS]);
        $waiting = ServiceRequest::factory()->create(['partner_id' => $partner->id, 'status' => ServiceRequest::STATUS_QUOTED]);
        $show = route('partner.requests.show', $request);
        $start = $show.'/start';

        $this->actingAs($other)->post($start)->assertForbidden();
        $this->post(route('partner.requests.complete', $request))->assertForbidden();
        $this->actingAs($partner)->post(route('partner.requests.show', $waiting).'/start')->assertForbidden();
        $this->post(route('partner.requests.complete', $waiting))->assertForbidden();
        $this->get($show)->assertOk()->assertSee('Prendre en charge');
        $this->post($start)->assertRedirect($show);
        $this->assertTrue($request->refresh()->partner_started_at->equalTo(now()));
        $this->assertSame(ServiceRequest::STATUS_IN_PROGRESS, $request->status);
        $this->get($show)->assertOk()->assertSee('Pris en charge')->assertSee('Marquer comme terminée');
        $this->get(route('partner.requests.index', ['stage' => 'ready']))->assertOk()->assertDontSee($request->referenceNumber());
        $this->get(route('partner.requests.index', ['stage' => 'started']))->assertOk()->assertSee($request->referenceNumber());

        $this->post(route('partner.requests.complete', $request))->assertRedirect($show);
        $this->assertSame(ServiceRequest::STATUS_COMPLETED, $request->refresh()->status);
        $this->post($start)->assertForbidden();
        $this->get(route('partner.requests.index', ['stage' => 'history']))->assertOk()->assertSee($request->referenceNumber());
    }

    public function test_reassigning_a_request_clears_the_previous_partners_takeover(): void
    {
        $old = User::factory()->create(['role' => 'partner']);
        $replacement = User::factory()->create(['role' => 'partner']);
        $request = ServiceRequest::factory()->create(['partner_id' => $old->id, 'status' => ServiceRequest::STATUS_IN_PROGRESS]);
        $start = route('partner.requests.start', $request);

        $this->actingAs($old)->post($start)->assertRedirect();
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->get(route('admin.requests.show', $request))->assertOk()->assertSee('Prise en charge le');
        $this->patch(route('admin.requests.assign', $request), ['partner_id' => $replacement->id])->assertRedirect();
        $this->assertNull($request->refresh()->partner_started_at);
        $this->actingAs($old)->post($start)->assertForbidden();
        $this->actingAs($replacement)->get(route('partner.requests.index', ['stage' => 'ready']))
            ->assertOk()->assertSee($request->referenceNumber());
    }
}
