<?php

namespace Tests\Feature;

use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminTicketPresentationTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_ticket_displays_its_conversation_and_preserves_the_reply_workflow(): void
    {
        config(['libertas.protected_files_disk' => 'local']);
        Storage::fake('local');
        $client = User::factory()->create(['role' => 'client']);
        $admin = User::factory()->create(['role' => 'admin']);
        $ticket = Ticket::create(['user_id' => $client->id, 'subject' => 'Aide avec mon dossier', 'status' => 'open', 'priority' => 'high']);
        $ticket->messages()->create(['user_id' => $client->id, 'message' => 'Comment ouvrir mon dossier ?']);
        $url = route('admin.tickets.show', $ticket);

        $this->actingAs($admin)->get($url)->assertOk()
            ->assertSeeInOrder(['Aide avec mon dossier', 'Conversation', 'Comment ouvrir mon dossier ?', 'Ajouter une réponse'])
            ->assertSee('id="ticket-reply"', false)->assertSee('Fermer le ticket');

        $this->from($url)->post(route('admin.tickets.reply', $ticket), [
            'message' => 'Brouillon conservé.', 'attachment' => UploadedFile::fake()->create('note.txt', 1, 'text/plain'),
        ])->assertSessionHasErrors('attachment');
        $this->get($url)->assertOk()->assertSee('Brouillon conservé.');

        $response = $this->from($url)->post(route('admin.tickets.reply', $ticket), [
            'message' => 'Voici les étapes.', 'attachment' => UploadedFile::fake()->create('guide.pdf', 5, 'application/pdf'),
        ])->assertSessionHasNoErrors();
        $message = $ticket->messages()->latest('id')->firstOrFail();
        $response->assertRedirect($url.'#message-'.$message->id);
        Storage::disk('local')->assertExists($message->attachment_path);
        $this->get($url)->assertOk()
            ->assertSee('Voici les étapes.')->assertSee(route('admin.tickets.messages.download', $message));
        $this->get(route('admin.tickets.messages.download', $message))->assertDownload();

        $this->from($url)->patch(route('admin.tickets.status', $ticket), ['status' => 'closed'])->assertRedirect($url);
        $this->get($url)->assertOk()->assertSee('Rouvrir le ticket')->assertDontSee('Envoyer la réponse');
        $this->from($url)->patch(route('admin.tickets.status', $ticket), ['status' => 'open'])->assertRedirect($url);
        $this->get($url)->assertOk()->assertSee('Envoyer la réponse');
    }

    public function test_history_remains_readable_with_a_deleted_author_and_status_respects_ticket_permissions(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $removedAuthor = User::factory()->create(['role' => 'admin']);
        $ticket = Ticket::create(['user_id' => $client->id, 'subject' => 'Besoin d’assistance', 'status' => 'open', 'priority' => 'medium']);
        $ticket->messages()->create(['user_id' => $removedAuthor->id, 'message' => 'Une réponse précédente.']);
        $removedAuthor->delete();

        $this->actingAs(User::factory()->create(['role' => 'collaborateur']))
            ->get(route('admin.tickets.show', $ticket))->assertOk()
            ->assertSee('Une réponse précédente.')->assertSee('Envoyer la réponse')->assertDontSee('Fermer le ticket');
    }
}
