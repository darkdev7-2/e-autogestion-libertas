<?php

namespace Tests\Feature;

use App\Models\Document;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\Auth\ProfessionalLoginVerification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\ReadsLoginEmailCode;
use Tests\TestCase;

class ApiDocumentAuthorizationTest extends TestCase
{
    use RefreshDatabase;
    use ReadsLoginEmailCode;

    public function test_a_client_must_verify_their_email_and_own_the_vehicle_to_upload_a_document(): void
    {
        Storage::fake('local');
        $client = User::factory()->unverified()->create();
        $vehicle = Vehicle::factory()->for($client)->create();
        $otherVehicle = Vehicle::factory()->create();

        Sanctum::actingAs($client);
        $this->postJson('/api/v1/documents', $this->upload($vehicle))->assertForbidden();

        $client->markEmailAsVerified();
        $this->postJson('/api/v1/documents', $this->upload($otherVehicle))->assertForbidden();
        $this->assertDatabaseCount('documents', 0);

        $response = $this->postJson('/api/v1/documents', $this->upload($vehicle))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.user_id', $client->id)
            ->assertJsonPath('data.vehicle_id', $vehicle->id);

        Storage::disk('local')->assertExists($response->json('data.file_path'));
    }

    public function test_a_partner_can_list_only_documents_for_assigned_vehicles_and_cannot_upload(): void
    {
        $partner = User::factory()->create(['role' => 'partner']);
        $vehicle = Vehicle::factory()->create(['make' => 'Toyota', 'model' => 'Corolla']);
        $vehicle->partners()->attach($partner, ['access_level' => 'read']);
        $document = Document::factory()->for($vehicle)->create(['user_id' => $vehicle->user_id]);
        Document::factory()->create();

        $this->withToken($this->professionalTokenFixture($partner));
        $this->getJson('/api/v1/documents')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $document->id)
            ->assertJsonPath('data.0.vehicle.marque', 'Toyota')
            ->assertJsonPath('data.0.vehicle.modele', 'Corolla');
        $this->postJson('/api/v1/documents', $this->upload($vehicle))->assertForbidden();
        $this->assertDatabaseCount('documents', 2);
    }

    public function test_only_an_administrator_can_delete_a_document(): void
    {
        Storage::fake('local');
        $client = User::factory()->create();
        $vehicle = Vehicle::factory()->for($client)->create();
        $document = Document::factory()->for($vehicle)->create(['user_id' => $client->id]);
        $collaborator = User::factory()->create(['role' => 'collaborateur']);
        $provider = User::factory()->create(['role' => 'prestataire']);
        $admin = User::factory()->create(['role' => 'admin']);
        Storage::disk('local')->put($document->file_path, 'Document de test');
        $url = "/api/v1/documents/{$document->id}";

        foreach ([$client->createToken('Document test')->plainTextToken, $this->professionalTokenFixture($collaborator), $this->professionalTokenFixture($provider)] as $token) {
            Auth::forgetGuards();
            $this->withToken($token);
            $this->deleteJson($url)->assertForbidden()->assertJsonPath('success', false);
            $this->deleteJson('/api/v1/documents/0')->assertForbidden();
        }
        $this->assertNotSoftDeleted($document);
        Storage::disk('local')->assertExists($document->file_path);

        Notification::fake();
        $login = ['email' => $admin->email, 'password' => 'password'];
        $challenge = $this->postJson('/api/v1/auth/login', $login)->assertForbidden()->json('challenge');
        $token = $this->postJson('/api/v1/auth/login', $login + ['challenge' => $challenge, 'code' => $this->sentLoginEmailCode($admin)])
            ->assertOk()->json('access_token');

        Auth::forgetGuards();
        $this->withToken($token)->deleteJson('/api/v1/documents/0')->assertNotFound();
        $this->withToken($token)->deleteJson($url)->assertOk()->assertJsonPath('success', true);
        $this->assertSoftDeleted($document);
        Storage::disk('local')->assertMissing($document->file_path);
    }

    private function professionalTokenFixture(User $user): string
    {
        return $user->createToken('Document test', [app(ProfessionalLoginVerification::class)->tokenAbility($user)])->plainTextToken;
    }

    private function upload(Vehicle $vehicle): array
    {
        return [
            'vehicle_id' => $vehicle->id,
            'type' => 'assurance',
            'file' => UploadedFile::fake()->create('assurance.pdf', 12, 'application/pdf'),
        ];
    }
}
