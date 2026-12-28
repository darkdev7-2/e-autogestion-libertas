<?php

namespace Tests\Feature;

use App\Models\ServiceLocation;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NearbyServicesTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_an_admin_manages_addresses_and_only_published_matching_services_are_visible(): void
    {
        $address = $this->address('Atelier Rive Sud', [
            'lavage' => ['auto', 'moto'],
            'garage' => ['auto'],
        ]);
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs(User::factory()->create(['role' => 'prestataire']))
            ->post('/admin/etablissements-partenaires', $address)->assertForbidden();
        $this->actingAs($admin)->get('/admin/etablissements-partenaires')->assertOk();
        $this->post('/admin/etablissements-partenaires', $address)
            ->assertRedirect('/admin/etablissements-partenaires')->assertSessionHasNoErrors();
        $location = ServiceLocation::query()->sole();
        $this->assertCount(3, $location->offerings);
        $this->get('/admin/etablissements-partenaires')->assertOk()->assertSeeText($location->name);
        $this->post('/logout');

        $this->get('/services-a-proximite?service=lavage&vehicule=moto&zone=Zongo')->assertOk()
            ->assertSeeText($location->name)
            ->assertSee('href="tel:+2290197000071"', false)
            ->assertSee('https://www.google.com/maps/dir/?api=1', false);
        $this->get('/services-a-proximite?service=garage&vehicule=moto')->assertOk()
            ->assertDontSeeText($location->name);
        $this->get('/services-a-proximite?service=lavage&zone=Porto-Novo')->assertOk()
            ->assertDontSeeText($location->name);

        $this->actingAs($admin)->put('/admin/etablissements-partenaires/'.$location->id, array_replace($address, [
            'is_published' => false,
            'services' => ['garage' => ['moto']],
        ]))->assertSessionHasNoErrors();
        $this->assertSame(['moto'], $location->offerings()->pluck('vehicle_type')->all());
        $this->get('/services-a-proximite')->assertOk()->assertDontSeeText($location->name);
    }

    public function test_location_search_sorts_matching_addresses_by_distance_and_keeps_coordinates_out_of_the_url(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $store = '/admin/etablissements-partenaires';
        $this->post($store, $this->address('Lavage plus loin', ['lavage' => ['moto']], 6.45))->assertSessionHasNoErrors();
        $this->post($store, $this->address('Lavage plus proche', ['lavage' => ['moto']], 6.37))->assertSessionHasNoErrors();
        $this->post($store, $this->address('Garage uniquement', ['garage' => ['moto']], 6.37))->assertSessionHasNoErrors();
        $this->post($store, array_replace($this->address('Adresse masquée', ['lavage' => ['moto']], 6.37), [
            'is_published' => false,
        ]))->assertSessionHasNoErrors();
        $this->post('/logout');

        $this->post('/services-a-proximite/recherche', [
            'service' => 'lavage', 'vehicule' => 'moto', 'zone' => 'Cotonou',
            'latitude' => 6.3676543, 'longitude' => 2.42,
        ])->assertOk()->assertSeeInOrder(['Lavage plus proche', 'Lavage plus loin'])
            ->assertDontSeeText('Garage uniquement')->assertDontSeeText('Adresse masquée')->assertDontSee('6.3676543');

        $this->postJson('/services-a-proximite/recherche', ['latitude' => 91, 'longitude' => 2.42])
            ->assertUnprocessable()->assertJsonValidationErrors('latitude');
        $this->post('/services-a-proximite/recherche', ['latitude' => 6.3676543, 'longitude' => 2.42, 'service' => 'invalid'])
            ->assertUnprocessable()->assertJsonValidationErrors('service')->assertSessionMissing('_old_input');
    }

    public function test_the_client_can_open_both_searches_with_the_vehicle_type_preselected(): void
    {
        $client = User::factory()->create();
        $vehicle = Vehicle::factory()->for($client)->create(['type_vehicule' => 'moto']);
        $this->actingAs($client)->get(route('vehicles.show', $vehicle))->assertOk()
            ->assertSee('/services-a-proximite?service=lavage&amp;vehicule=moto', false)
            ->assertSee('/services-a-proximite?service=garage&amp;vehicule=moto', false);
        $this->get(route('client.dashboard'))->assertOk()->assertSee('/services-a-proximite', false);
    }

    private function address(string $name, array $services, float $latitude = 6.37): array
    {
        return [
            'name' => $name, 'commune' => 'Cotonou', 'neighborhood' => 'Zongo',
            'address' => 'Rue de recette', 'phone' => '+229 01 97 00 00 71', 'opening_hours' => 'Lun–sam, 8 h–18 h',
            'latitude' => $latitude, 'longitude' => 2.42, 'services' => $services, 'is_published' => true,
        ];
    }
}
