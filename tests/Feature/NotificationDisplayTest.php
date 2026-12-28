<?php

namespace Tests\Feature;

use App\Models\Document;
use App\Models\NotificationLog;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\NotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class NotificationDisplayTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_sees_readable_titles_for_existing_notifications(): void
    {
        $recipient = User::factory()->create();
        $this->recordLog($recipient, 'request_completed', 'request_completed via none', 'none', 'skipped');
        $this->recordLog($recipient, 'request_assigned', 'request_assigned via email', 'email', 'failed');
        $this->recordLog($recipient, 'document_expiry_j7', 'Rappel fictif', 'sms', 'envoyé');
        $this->recordLog($recipient, 'old_event', 'old_event via email', 'email', 'pending');

        $this->actingAs(User::factory()->create(['role' => 'admin']))->withSession(['locale' => 'fr']);

        $this->get('/admin/subscriptions/pro/service-fees')->assertOk()
            ->assertSeeText('Prestation terminée')
            ->assertSeeText('Nouvelle prestation assignée')
            ->assertSeeText('Rappel fictif')
            ->assertDontSeeText('request_completed via none')
            ->assertDontSeeText('request_assigned via email')
            ->assertDontSeeText('old_event via email');

        $this->get('/admin/notifications')->assertOk()
            ->assertSeeText('Aucun canal')
            ->assertSeeText('Non envoyé')
            ->assertSeeText('Aucun canal d’envoi disponible.')
            ->assertDontSeeText('request_completed via none');

        $this->get('/admin/reports')->assertOk()
            ->assertSeeText('Nouvelle prestation assignée')
            ->assertDontSeeText('request_assigned via email');
    }

    public function test_client_notification_history_uses_the_selected_language(): void
    {
        $client = User::factory()->create();
        $this->recordLog($client, 'request_completed', 'request_completed via none', 'none', 'skipped');
        $this->recordLog($client, 'document_reminder_processed', 'Rappel document via sms', 'sms', 'sent');
        $this->recordLog(User::factory()->create(), 'manual_email', 'Private reminder', 'email', 'sent');

        $this->actingAs($client)->withSession(['locale' => 'en'])->get('/app/notifications')->assertOk()
            ->assertSeeText('Service completed')
            ->assertSeeText('Document reminder')
            ->assertSeeText('Not sent')
            ->assertDontSeeText('REQUEST_COMPLETED')
            ->assertDontSeeText('Rappel document via sms')
            ->assertDontSeeText('Private reminder');
    }

    public function test_client_notification_channel_filter_paginates_only_matching_notifications(): void
    {
        $client = User::factory()->create();
        foreach (range(1, 9) as $number) {
            $this->recordLog($client, 'manual_email', "Avis de test numéro {$number}", 'email', 'sent');
        }
        $this->recordLog($client, 'manual_sms', 'Rappel SMS de test', 'sms', 'sent');
        $this->recordLog(User::factory()->create(), 'manual_email', 'Message privé de test', 'email', 'sent');

        $url = route('client.notifications.index');
        $this->actingAs($client)->withSession(['locale' => 'fr']);
        $response = $this->get($url.'?channel=email')->assertOk()->assertSee('channel=email&amp;page=2', false);
        $items = Str::betweenFirst($response->getContent(), '<ul id="notification-history-items"', '</ul>');
        $this->assertStringContainsString('Avis de test numéro 9', $items);
        $this->assertStringNotContainsString('Avis de test numéro 1', $items);
        $this->assertStringNotContainsString('Rappel SMS de test', $items);
        $this->assertStringNotContainsString('Message privé de test', $items);

        $this->get($url.'?channel=email&page=2')->assertOk()->assertSeeText('Avis de test numéro 1');
        $this->get($url.'?channel=whatsapp')->assertOk()->assertSeeText('Aucune notification sur ce canal.');
        $this->get($url.'?channel[]=email')->assertOk()->assertSeeText('Rappel SMS de test');
    }

    public function test_new_notification_logs_use_a_readable_default_or_the_provided_subject(): void
    {
        $user = User::factory()->create();
        $service = app(NotificationService::class);

        $this->assertSame('Devis disponible', $service->log($user, 'email', 'queued', 'request_quoted')->subject);
        $this->assertSame('Votre dossier est disponible', $service->log($user, 'email', 'queued', 'request_completed', [
            'subject' => 'Votre dossier est disponible',
        ])->subject);
    }

    public function test_expiry_notification_opens_the_prefilled_form_and_then_the_existing_request(): void
    {
        $client = User::factory()->create();
        $vehicle = Vehicle::factory()->for($client)->create();
        $document = Document::factory()->for($client)->for($vehicle)->create(['expiry_date' => today()->subDay()]);
        $this->recordLog($client, 'document_reminder_processed', 'Rappel assurance', 'email', 'sent', $document);

        $this->actingAs($client)->withSession(['locale' => 'fr']);
        $formUrl = route('client.requests.renewal.create', $document);

        $this->get('/app/tableau-de-bord')->assertOk()->assertSee('href="'.$formUrl.'"', false);
        $this->assertStringContainsString('href="'.$formUrl.'"', $this->notificationRows());
        $this->get($formUrl)->assertOk()->assertSeeText($vehicle->immatriculation)
            ->assertSeeText('Le montant sera validé par l’équipe avant que vous puissiez payer.');

        $response = $this->post(route('client.requests.renewal.store', $document), [
            'expiry_date' => $document->expiry_date->toDateString(),
            'description' => 'Renouvellement de mon assurance',
        ]);
        $request = $client->serviceRequests()->sole();
        $requestUrl = route('client.requests.show', $request);

        $response->assertRedirect($requestUrl);
        $this->assertSame(ServiceRequest::STATUS_PENDING, $request->status);
        $this->assertNull($request->amount);
        $this->get('/app/tableau-de-bord')->assertOk()->assertSee('href="'.$requestUrl.'"', false)
            ->assertDontSee('href="'.$formUrl.'"', false);
        $this->assertStringContainsString('href="'.$requestUrl.'"', $this->notificationRows());
    }

    public function test_renewal_actions_are_limited_to_expired_current_documents_in_expiry_reminders(): void
    {
        $client = User::factory()->create();
        $vehicle = Vehicle::factory()->for($client)->create();
        $notExpired = Document::factory()->for($client)->for($vehicle)->create(['expiry_date' => today()->addDay()]);
        $replaced = Document::factory()->for($client)->for($vehicle)->create([
            'expiry_date' => today()->subDay(), 'status' => 'expired',
        ]);
        $unrelated = Document::factory()->for($client)->for($vehicle)->create([
            'expiry_date' => today()->subWeek(), 'type' => 'tvm',
        ]);
        $otherClient = User::factory()->create();
        $otherVehicle = Vehicle::factory()->for($otherClient)->create();
        $foreign = Document::factory()->for($otherClient)->for($otherVehicle)->create(['expiry_date' => today()->subDay()]);
        $legacy = Document::factory()->for($client)->for($vehicle)->create([
            'expiry_date' => today()->subDays(3), 'type' => 'visite_technique',
        ]);

        foreach ([$notExpired, $replaced, $foreign] as $document) {
            $this->recordLog($client, 'document_reminder_processed', 'Rappel de document', 'email', 'sent', $document);
        }
        $this->recordLog($client, 'request_completed', 'Prestation terminée', 'email', 'sent', $unrelated);
        $this->recordLog($client, 'document_expiry_j3', 'Rappel visite technique', 'email', 'sent', data: ['document_id' => $legacy->id]);

        $this->actingAs($client);
        $dashboard = $this->get('/app/tableau-de-bord')->assertOk();
        $rows = $this->notificationRows();

        foreach ([$notExpired, $replaced, $foreign, $unrelated] as $document) {
            $link = 'href="'.route('client.requests.renewal.create', $document).'"';
            $dashboard->assertDontSee($link, false);
            $this->assertStringNotContainsString($link, $rows);
        }

        $legacyLink = 'href="'.route('client.requests.renewal.create', $legacy).'"';
        $dashboard->assertSee($legacyLink, false);
        $this->assertStringContainsString($legacyLink, $rows);
    }

    private function notificationRows(): string
    {
        return Str::betweenFirst($this->get('/app/notifications')->assertOk()->getContent(), '<ul id="notification-history-items"', '</ul>');
    }

    private function recordLog(User $user, string $type, string $subject, string $channel, string $status, ?Document $document = null, array $data = []): void
    {
        NotificationLog::create([
            'client_id' => $user->id,
            'type_notification' => $type,
            'recipient_email' => $user->email,
            'subject' => $subject,
            'canal' => $channel,
            'statut_envoi' => $status,
            'code_erreur' => $status === 'skipped' ? 'no_available_channel' : null,
            'document_id' => $document?->id,
            'data' => ['status' => $status, ...$data],
        ]);
    }
}
