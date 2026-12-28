<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use App\Services\Notification\MessagingConfiguration;
use App\Services\NotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MessagingIntegrationTest extends TestCase
{
    use RefreshDatabase;

    private const SMS_TOKEN = 'sms-token-for-tests-only';

    private const META_TOKEN = 'meta-token-for-tests-only';

    public function test_notification_tokens_are_write_only_and_a_blank_field_preserves_the_token(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->saveProfiles();
        $this->get('/admin/integrations?section=notifications')->assertOk()
            ->assertDontSee(self::SMS_TOKEN)->assertDontSee(self::META_TOKEN);
        $this->assertStringNotContainsString(self::SMS_TOKEN, Setting::where('key', 'notification.sms.twilio_token')->value('value'));
        $this->assertStringNotContainsString(self::META_TOKEN, Setting::where('key', 'notification.whatsapp.token')->value('value'));

        $this->post('/admin/integrations', ['whatsapp_phone_id' => '101011', 'whatsapp_token' => ''])
            ->assertRedirect('/admin/integrations?section=notifications');
        $this->from('/admin/integrations?section=notifications')
            ->post('/admin/integrations', ['whatsapp_phone_id' => 'invalid', 'whatsapp_token' => self::META_TOKEN])
            ->assertSessionHasErrors('whatsapp_phone_id')->assertSessionMissing('_old_input.whatsapp_token');

        Http::preventStrayRequests();
        Http::fake(['https://graph.facebook.com/*/101011/messages' => Http::response(['messages' => [['id' => 'wamid-fixture']]])]);
        $this->post('/admin/integrations/test', ['channel' => 'whatsapp', 'target' => '+1 (202) 555-0123'])
            ->assertSessionHas('success');
        Http::assertSent(fn ($request) => $request->hasHeader('Authorization', 'Bearer '.self::META_TOKEN)
            && $request['to'] === '12025550123');
    }

    public function test_admin_test_and_normal_sms_delivery_use_the_saved_profile(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $sid = $this->saveProfiles();
        Http::preventStrayRequests();
        Http::fake(["https://api.twilio.com/2010-04-01/Accounts/{$sid}/Messages.json" => Http::response(['sid' => 'SM-fixture'], 201)]);

        $this->post('/admin/integrations/test', ['channel' => 'sms', 'target' => '+1 202 555 0123'])
            ->assertRedirect('/admin/integrations?section=notifications#sms')->assertSessionHas('success');
        app(NotificationService::class)->deliverManualSms('+12025550123', 'Message de recette');

        Http::assertSentCount(2);
        Http::assertSent(fn ($request) => $request->hasHeader('Authorization', 'Basic '.base64_encode($sid.':'.self::SMS_TOKEN))
            && $request['From'] === '+12025550100' && $request['To'] === '+12025550123');
    }

    public function test_message_tests_reject_invalid_numbers_and_report_provider_errors(): void
    {
        config(['services.twilio.sid' => null, 'services.twilio.token' => null, 'services.twilio.from' => null]);
        Http::preventStrayRequests();
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->from('/admin/integrations?section=notifications')
            ->post('/admin/integrations/test', ['channel' => 'sms', 'target' => '123'])
            ->assertSessionHasErrors('target');
        $this->post('/admin/integrations/test', ['channel' => 'sms', 'target' => '+12025550123'])
            ->assertSessionHas('error')->assertSessionMissing('success');
        Http::assertNothingSent();

        $this->saveProfiles();
        Http::fake(['https://graph.facebook.com/*/101010/messages' => Http::response(['error' => ['message' => 'raw-provider-detail']], 401)]);
        $this->post('/admin/integrations/test', ['channel' => 'whatsapp', 'target' => '+12025550123'])
            ->assertSessionHas('error')->assertSessionMissing('success');
        $this->get('/admin/integrations?section=notifications')->assertOk()->assertDontSee('raw-provider-detail');
    }

    public function test_existing_notification_tokens_still_work_after_encryption(): void
    {
        Setting::set('notification.sms.twilio_token', self::SMS_TOKEN, 'notification');
        Setting::set('notification.whatsapp.token', self::META_TOKEN, 'notification');

        $migration = require database_path('migrations/2026_12_02_000020_encrypt_notification_integration_tokens.php');
        $migration->up();

        $configuration = app(MessagingConfiguration::class);
        $this->assertSame(self::SMS_TOKEN, $configuration->sms()['twilio_token']);
        $this->assertSame(self::META_TOKEN, $configuration->whatsapp()['whatsapp_token']);
        $this->assertDatabaseHas('settings', ['key' => 'notification.whatsapp.token', 'type' => 'encrypted']);
    }

    private function saveProfiles(): string
    {
        $sid = 'AC'.str_repeat('a', 32);
        $this->from('/admin/integrations?section=notifications')->post('/admin/integrations', [
            'twilio_sid' => $sid, 'twilio_token' => self::SMS_TOKEN, 'twilio_from' => '+12025550100',
            'whatsapp_phone_id' => '101010', 'whatsapp_token' => self::META_TOKEN,
        ])->assertSessionHasNoErrors();

        return $sid;
    }
}
