<?php

namespace Tests\Feature;

use App\Models\PublicServiceRequest;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPublicRequestPresentationTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_public_inspection_requires_a_vehicle_type_and_rejects_motorcycles(): void
    {
        $form = route('public.technical-visit');
        $this->get($form)->assertOk()
            ->assertSee('value="auto"', false)
            ->assertDontSee('value="moto"', false);
        $payload = [
            'full_name' => 'Awa Démo', 'phone' => '+2290197000101', 'email' => 'moto@example.test',
            'immatriculation' => 'MO-PUBLIC-01', 'vehicle_make' => 'Yamaha', 'vehicle_model' => 'Crypton',
            'requested_date' => now()->addWeek()->toDateString(), 'requested_time' => '09:30',
            'pickup_mode' => PublicServiceRequest::PICKUP_CALLBACK,
        ];
        $submit = route('public.technical-visit.submit');
        $this->from($form)->post($submit, $payload + ['type_vehicule' => 'moto'])
            ->assertRedirect($form)->assertSessionHasErrors('type_vehicule');
        $this->from($form)->post($submit, $payload)->assertRedirect($form)->assertSessionHasErrors('type_vehicule');
        $this->assertDatabaseMissing('public_service_requests', ['immatriculation' => 'MO-PUBLIC-01']);
    }

    public function test_a_public_inspection_keeps_its_vehicle_type_after_conversion(): void
    {
        $payload = [
            'full_name' => 'Awa Démo', 'phone' => '+2290197000101', 'email' => 'auto@example.test',
            'immatriculation' => 'AU-PUBLIC-01', 'vehicle_make' => 'Honda', 'vehicle_model' => 'Civic',
            'requested_date' => now()->addWeek()->toDateString(), 'requested_time' => '09:30',
            'pickup_mode' => PublicServiceRequest::PICKUP_CALLBACK, 'type_vehicule' => 'auto',
        ];
        $this->post(route('public.technical-visit.submit'), $payload)->assertSessionHasNoErrors();
        $entry = PublicServiceRequest::where('immatriculation', 'AU-PUBLIC-01')->sole();
        $this->assertSame('auto', $entry->type_vehicule);

        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->get(route('admin.public-service-requests.show', $entry))->assertOk()->assertSeeText('Voiture · Honda Civic');
        $this->post(route('admin.public-service-requests.convert', $entry))->assertSessionHasNoErrors();
        $service = ServiceRequest::where('public_service_request_id', $entry->id)->sole();
        $this->assertNull($service->vehicle_id);
        $this->get(route('admin.requests.show', $service))->assertOk()->assertSeeText('Voiture · AU-PUBLIC-01');
        $this->get(route('public.technical-visit.dossier.show', $service->public_access_token))->assertOk()->assertSeeText('Voiture');
    }

    public function test_the_record_surfaces_contact_and_conversion_and_replaces_the_action_after_conversion(): void
    {
        $entry = PublicServiceRequest::factory()->create([
            'full_name' => 'Awa Démo',
            'phone' => '+229 01 97 12 34 56',
            'email' => 'contact@example.test',
            'immatriculation' => 'BZ-2048-AA',
        ]);
        $url = route('admin.public-service-requests.show', $entry);

        $this->actingAs(User::factory()->create(['role' => 'admin']))->get($url)->assertOk()
            ->assertSee('href="tel:+2290197123456"', false)
            ->assertSee('href="mailto:contact@example.test"', false)
            ->assertSeeInOrder(['Coordonnées', 'Awa Démo', 'BZ-2048-AA', 'Convertir en prestation', 'Suivi interne']);

        $this->post($url.'/convert', [])->assertSessionHasNoErrors();
        $service = ServiceRequest::where('public_service_request_id', $entry->id)->sole();
        $this->assertNull($service->user_id);
        $this->get($url)->assertOk()->assertSee('Converti')
            ->assertSee(route('admin.requests.show', $service))->assertSee('Ouvrir le lien public')
            ->assertDontSee('Convertir en prestation');
    }

    public function test_invalid_vehicle_selection_reopens_conversion_and_read_only_staff_see_no_edit_actions(): void
    {
        $entry = PublicServiceRequest::factory()->create();
        $client = User::factory()->create(['role' => 'client']);
        $vehicle = Vehicle::factory()->for($client)->create();
        $url = route('admin.public-service-requests.show', $entry);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->from($url)->post($url.'/convert', ['vehicle_id' => $vehicle->id])
            ->assertRedirect($url)->assertSessionHasErrors('vehicle_id');
        $response = $this->get($url)->assertOk()->assertSee('Choisissez d’abord un client AutoSûr');
        $this->assertMatchesRegularExpression('/<details\b[^>]*\bid="conversion"[^>]*\bopen\b/', $response->getContent());
        $this->post($url.'/convert', ['client_id' => $client->id, 'vehicle_id' => $vehicle->id])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('service_requests', [
            'public_service_request_id' => $entry->id,
            'vehicle_id' => $vehicle->id,
            'user_id' => $client->id,
        ]);

        $other = PublicServiceRequest::factory()->create(['admin_notes' => 'Appel à prévoir.']);
        $this->actingAs(User::factory()->create(['role' => 'collaborateur']))
            ->get(route('admin.public-service-requests.show', $other))
            ->assertOk()->assertSee('Appel à prévoir.')
            ->assertDontSee('Convertir en prestation')->assertDontSee('Enregistrer le suivi');
    }
}
