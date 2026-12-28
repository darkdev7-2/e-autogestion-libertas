<?php

namespace Tests\Feature;

use App\Models\NotificationLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminNotificationLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_failure_filter_combines_search_and_channel_across_pages(): void
    {
        $recipient = User::factory()->create(['name' => 'Marie Recette']);
        foreach (range(1, 9) as $number) {
            $this->record($recipient, 'email', 'failed', 'Envoi de recette '.$number, 'notification_resource_missing');
        }
        $this->record($recipient, 'sms', 'failed', 'Échec SMS hors filtre');
        $this->record($recipient, 'email', 'sent', 'Email envoyé hors filtre');
        $this->record(User::factory()->create(['name' => 'Autre destinataire', 'email' => 'autre@example.test']), 'email', 'failed', 'Autre destinataire');
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        $filters = ['search' => 'Marie', 'channel' => 'email', 'status' => 'failed'];
        $response = $this->get(route('admin.notifications.index', $filters))->assertOk()
            ->assertSeeText('Document ou destinataire introuvable.');
        $rows = Str::between($response->getContent(), '<tbody>', '</tbody>');
        foreach (['Échec SMS hors filtre', 'Email envoyé hors filtre', 'Autre destinataire'] as $excluded) {
            $this->assertStringNotContainsString($excluded, $rows);
        }
        $logs = $response->viewData('logs');
        $this->assertSame(9, $logs->total());
        $this->assertSame(8, $logs->count());
        $this->assertSame($filters + ['page' => '2'], $this->queryParameters($logs->nextPageUrl()));
        $this->assertSame(['failed' => 9, 'skipped' => 0, 'sent' => 1, 'total' => 10], $response->viewData('overview'));
        $nextPage = $this->get($logs->nextPageUrl())->assertOk();
        $this->assertSame(['Envoi de recette 1'], $nextPage->viewData('logs')->pluck('subject')->all());
    }

    public function test_sent_filter_keeps_legacy_statuses_and_no_channel_is_filterable(): void
    {
        $recipient = User::factory()->create();
        $this->record($recipient, 'sms', 'envoyé', 'Historique francophone');
        $this->record($recipient, 'sms', 'success', 'Historique importé');
        $this->record($recipient, 'sms', 'sent', 'Envoi récent');
        $this->record($recipient, 'none', 'skipped', 'Notification ignorée', 'no_available_channel');
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        $sent = $this->get(route('admin.notifications.index', ['status' => 'sent']))->assertOk();
        $this->assertSame(['Envoi récent', 'Historique importé', 'Historique francophone'], $sent->viewData('logs')->pluck('subject')->all());
        $skipped = $this->get(route('admin.notifications.index', ['channel' => 'none', 'status' => 'skipped']))->assertOk()
            ->assertSeeText('Aucun canal d’envoi disponible.');
        $this->assertSame(['Notification ignorée'], $skipped->viewData('logs')->pluck('subject')->all());
    }

    public function test_failed_shortcut_retains_the_current_channel_and_reveals_an_empty_state(): void
    {
        $recipient = User::factory()->create();
        $this->record($recipient, 'whatsapp', 'sent', 'Confirmation réussie');
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        $filters = ['search' => 'Confirmation', 'channel' => 'whatsapp'];
        $failedUrl = route('admin.notifications.index', $filters + ['status' => 'failed']);
        $this->get(route('admin.notifications.index', $filters))->assertOk()->assertSee($failedUrl);
        $this->get($failedUrl)->assertOk()->assertSeeText('Aucun échec d’envoi pour ces filtres.')
            ->assertDontSee('<thead', false);
    }

    public function test_empty_journal_explains_what_will_appear(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get(route('admin.notifications.index'))->assertOk()
            ->assertSeeText("Aucune notification enregistrée pour l'instant.")
            ->assertDontSee('<thead', false);
    }

    private function record(User $user, string $channel, string $status, string $subject, ?string $error = null): void
    {
        NotificationLog::create([
            'client_id' => $user->id, 'recipient_email' => $user->email, 'type_notification' => 'manual_email',
            'subject' => $subject, 'canal' => $channel, 'statut_envoi' => $status, 'code_erreur' => $error,
            'data' => ['status' => $status, 'error' => $error],
        ]);
    }

    private function queryParameters(string $url): array
    {
        parse_str(parse_url($url, PHP_URL_QUERY), $parameters);

        return $parameters;
    }
}
