<?php

namespace App\Http\Requests;

use App\Services\SubscriptionService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateNotificationPreferenceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'preferred_channel' => ['required', 'string', Rule::in(config('libertas.notification_channels', ['email', 'sms', 'whatsapp']))],
            'reminders_enabled' => ['required', 'boolean'],
            'email_enabled' => ['required', 'boolean'],
            'sms_enabled' => ['required', 'boolean'],
            'whatsapp_enabled' => ['required', 'boolean'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $remindersEnabled = (bool) $this->input('reminders_enabled');
            $allowedChannels = app(SubscriptionService::class)->allowedNotificationChannelsForUser($this->user());
            $enabledChannels = collect([
                'email' => (bool) $this->input('email_enabled'),
                'sms' => (bool) $this->input('sms_enabled'),
                'whatsapp' => (bool) $this->input('whatsapp_enabled'),
            ])
                ->filter()
                ->keys()
                ->all();

            if ($this->user()->usesPhoneAccess() && $this->boolean('email_enabled')) {
                $validator->errors()->add('email_enabled', __('client_phone.add_email'));
            }
            if ($remindersEnabled && $enabledChannels === []) {
                $validator->errors()->add('reminders_enabled', __('Enable at least one channel when reminders are active.'));
            }

            if ($remindersEnabled && !in_array($this->input('preferred_channel'), $enabledChannels, true)) {
                $validator->errors()->add('preferred_channel', __('The preferred channel must also be enabled.'));
            }

            if (!in_array((string) $this->input('preferred_channel'), $allowedChannels, true)) {
                $validator->errors()->add('preferred_channel', __('This preferred channel is not included in your current access level.'));
            }

            if ((bool) $this->input('sms_enabled') && !in_array('sms', $allowedChannels, true)) {
                $validator->errors()->add('sms_enabled', __('SMS notifications require a Pro or Entreprise access level.'));
            }

            if ((bool) $this->input('whatsapp_enabled') && !in_array('whatsapp', $allowedChannels, true)) {
                $validator->errors()->add('whatsapp_enabled', __('WhatsApp notifications require a Pro or Entreprise access level.'));
            }
        });
    }
}
