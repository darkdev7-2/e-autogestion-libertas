<?php

namespace Tests\Feature;

use App\Models\Document;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminDocumentFormTest extends TestCase
{
    use RefreshDatabase;

    public function test_document_form_from_a_vehicle_keeps_the_selection_and_a_return_link(): void
    {
        $owner = User::factory()->create(['name' => 'Émile Démo']);
        $vehicle = Vehicle::factory()->for($owner)->create();
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        $response = $this->from(route('admin.documents.index'))
            ->get(route('admin.documents.create', ['vehicle_id' => $vehicle]))
            ->assertOk()->assertSee('assets/js/admin-document-form.js')
            ->assertSee('Émile Démo')
            ->assertSee(route('admin.vehicles.show', $vehicle));
        $html = new \DOMDocument;
        @$html->loadHTML($response->getContent());
        $xpath = new \DOMXPath($html);
        $this->assertSame((string) $vehicle->id, $xpath->evaluate('string(//*[@id="vehicle_id"]/option[@selected]/@value)'));
    }

    public function test_a_permanent_document_accepts_an_issue_date_without_an_expiry(): void
    {
        config(['libertas.protected_files_disk' => 'local']);
        Storage::fake('local');
        $owner = User::factory()->create();
        $vehicle = Vehicle::factory()->for($owner)->create();
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        $data = [
            'vehicle_id' => $vehicle->id,
            'type' => 'carte_grise',
            'title' => '',
            'start_date' => '2026-06-15',
            'expiry_date' => '',
            'file' => UploadedFile::fake()->create('justificatif.pdf', 10, 'application/pdf'),
        ];
        $this->post(route('documents.store'), [...$data, 'expiry_date' => '2026-06-14'])
            ->assertSessionHasErrors('start_date');

        $this->post(route('documents.store'), $data)->assertRedirect(route('documents.index'))->assertSessionHasNoErrors();
        $document = Document::where('vehicle_id', $vehicle->id)->sole();
        $this->assertSame('2026-06-15', $document->start_date->toDateString());
        $this->assertNull($document->expiry_date);
        $this->assertNotEmpty($document->title);
        $this->assertDatabaseMissing('reminders', ['document_id' => $document->id]);
        Storage::disk('local')->assertExists($document->file_path);
    }

    public function test_document_renewal_identifies_the_vehicle_and_starts_after_the_previous_expiry(): void
    {
        $owner = User::factory()->create();
        $vehicle = Vehicle::factory()->for($owner)->create();
        $previous = Document::factory()->for($owner)->for($vehicle)->create([
            'title' => 'Assurance de démonstration',
            'type' => 'assurance',
            'expiry_date' => '2027-01-31',
        ]);
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        $this->get(route('documents.renew', $previous))->assertOk()
            ->assertSee($vehicle->immatriculation)
            ->assertSee('name="vehicle_id" value="'.$vehicle->id.'"', false)
            ->assertSee('name="type" value="assurance"', false)
            ->assertSee('value="2027-02-01"', false);
    }

    public function test_document_form_preserves_valid_entries_after_a_validation_error(): void
    {
        $owner = User::factory()->create();
        $vehicle = Vehicle::factory()->for($owner)->create();
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $form = route('admin.documents.create');

        $this->from($form)->post(route('documents.store'), [
            'vehicle_id' => $vehicle->id,
            'type' => 'assurance',
            'title' => 'Attestation de décembre',
            'expiry_date' => '2027-12-01',
            'amount' => [10000],
        ])->assertRedirect($form)->assertSessionHasErrors(['amount', 'file']);

        $this->get($form)->assertOk()
            ->assertSee('value="Attestation de décembre"', false)
            ->assertSee('value="2027-12-01"', false)
            ->assertSee('Un justificatif est obligatoire.');
    }

    public function test_document_form_explains_when_a_vehicle_must_be_added_first(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        $this->get(route('admin.documents.create'))->assertOk()
            ->assertSee('Ajoutez un véhicule avant d’enregistrer un document.')
            ->assertSee(route('admin.vehicles.create'))
            ->assertDontSee('name="file"', false);
    }
}
