<?php

namespace App\Services;

use App\Models\User;
use App\Models\UserNotificationPreference;
use Illuminate\Support\Facades\DB;

class NotificationPreferenceService
{
    public function __construct(private readonly SubscriptionService $subscriptionService) {}

    public function getForUser(User $user): UserNotificationPreference
    {
        $preferences = UserNotificationPreference::query()->firstOrCreate(
            ['user_id' => $user->id],
            [
                'preferred_channel' => 'email',
                'reminders_enabled' => true,
                'email_enabled' => true,
                'sms_enabled' => false,
                'whatsapp_enabled' => false,
            ]
        );

        return $this->normalizeForUser($user, $preferences);
    }

    /**
     * @return array{allowed_channels: list<string>, locked_channels: list<string>, effective_plan_label: string, active_plan_bonus: array<string, mixed>|null}
     */
    public function channelAccessForUser(User $user): array
    {
        $planContext = $this->subscriptionService->effectivePlanContextForUser($user);
        $allowedChannels = $this->subscriptionService->allowedNotificationChannelsForUser($user);

        return [
            'allowed_channels' => $allowedChannels,
            'locked_channels' => collect(['email', 'sms', 'whatsapp'])
                ->reject(fn (string $channel): bool => in_array($channel, $allowedChannels, true))
                ->values()
                ->all(),
            'effective_plan_label' => $planContext['effective_plan_label'],
            'active_plan_bonus' => $planContext['active_plan_bonus'],
        ];
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    public function updateForUser(User $user, array $validated): UserNotificationPreference
    {
        return DB::transaction(function () use ($user, $validated) {
            $preferences = $this->getForUser($user);
            $allowedChannels = $this->subscriptionService->allowedNotificationChannelsForUser($user);

            $payload = [
                'preferred_channel' => (string) $validated['preferred_channel'],
                'reminders_enabled' => (bool) $validated['reminders_enabled'],
                'email_enabled' => filled($user->email) && in_array('email', $allowedChannels, true) && (bool) $validated['email_enabled'],
                'sms_enabled' => in_array('sms', $allowedChannels, true) && (bool) $validated['sms_enabled'],
                'whatsapp_enabled' => in_array('whatsapp', $allowedChannels, true) && (bool) $validated['whatsapp_enabled'],
            ];

            $preferences->fill([
                'preferred_channel' => $this->resolvePreferredChannel($payload),
                'reminders_enabled' => $payload['reminders_enabled'],
                'email_enabled' => $payload['email_enabled'],
                'sms_enabled' => $payload['sms_enabled'],
                'whatsapp_enabled' => $payload['whatsapp_enabled'],
            ]);

            $preferences->save();

            return $preferences;
        });
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function resolvePreferredChannel(array $validated): string
    {
        $enabled = collect([
            'email' => (bool) $validated['email_enabled'],
            'sms' => (bool) $validated['sms_enabled'],
            'whatsapp' => (bool) $validated['whatsapp_enabled'],
        ])
            ->filter()
            ->keys()
            ->all();

        if ($enabled === []) {
            return 'email';
        }

        $preferred = (string) $validated['preferred_channel'];

        if (in_array($preferred, $enabled, true)) {
            return $preferred;
        }

        return $enabled[0];
    }

    private function normalizeForUser(User $user, UserNotificationPreference $preferences): UserNotificationPreference
    {
        $allowedChannels = $this->subscriptionService->allowedNotificationChannelsForUser($user);

        $payload = [
            'preferred_channel' => (string) $preferences->preferred_channel,
            'reminders_enabled' => (bool) $preferences->reminders_enabled,
            'email_enabled' => filled($user->email) && in_array('email', $allowedChannels, true) && (bool) $preferences->email_enabled,
            'sms_enabled' => in_array('sms', $allowedChannels, true) && (bool) $preferences->sms_enabled,
            'whatsapp_enabled' => in_array('whatsapp', $allowedChannels, true) && (bool) $preferences->whatsapp_enabled,
        ];

        $enabledChannels = collect([
            'email' => $payload['email_enabled'],
            'sms' => $payload['sms_enabled'],
            'whatsapp' => $payload['whatsapp_enabled'],
        ])->filter()->keys()->all();

        if ($payload['reminders_enabled'] && $enabledChannels === [] && filled($user->email) && in_array('email', $allowedChannels, true)) {
            $payload['email_enabled'] = true;
        }
        if ($user->usesPhoneAccess() && $enabledChannels === []) {
            $payload['reminders_enabled'] = false;
        }

        $payload['preferred_channel'] = $this->resolvePreferredChannel($payload);

        if (
            $preferences->preferred_channel !== $payload['preferred_channel']
            || $preferences->email_enabled !== $payload['email_enabled']
            || $preferences->sms_enabled !== $payload['sms_enabled']
            || $preferences->whatsapp_enabled !== $payload['whatsapp_enabled']
        ) {
            $preferences->forceFill([
                'preferred_channel' => $payload['preferred_channel'],
                'email_enabled' => $payload['email_enabled'],
                'sms_enabled' => $payload['sms_enabled'],
                'whatsapp_enabled' => $payload['whatsapp_enabled'],
            ])->save();
        }

        return $preferences->refresh();
    }
}
