<div class="settings-row">
    <div class="settings-row-content">
        <h3>{{ __('admin_settings.sections.notifications') }}</h3>
        <p>{{ __('admin_settings.notification_help') }}</p>
    </div>
    @can('manageIntegrations', \App\Models\User::class)
        <a class="btn btn-primary settings-row-action" href="{{ route('admin.integrations.index', ['section' => 'notifications']) }}">
            {{ __('admin_settings.notification_integrations') }} <i class="bi bi-arrow-right" aria-hidden="true"></i>
        </a>
    @endcan
</div>
<div class="settings-note">
    <h3>{{ __('admin_settings.notification_channels') }}</h3>
    <p>{{ __('admin_settings.notification_hosting') }}</p>
</div>
<dl class="settings-values">
    <div>
        <dt>{{ __('Canaux configurés') }}</dt>
        <dd>
            @forelse ($settings['notifications']['channels'] as $channel)
                <x-ui.badge status="primary" :label="match ($channel) {
                    'email' => __('E-mail'),
                    'sms' => 'SMS',
                    'whatsapp' => 'WhatsApp',
                    default => ucfirst($channel),
                }" />
            @empty
                {{ __('admin_settings.no_channels') }}
            @endforelse
        </dd>
    </div>
    @foreach (['SendGrid' => 'sendgrid_ready', 'Twilio SMS' => 'twilio_ready', 'Meta WhatsApp' => 'meta_whatsapp_ready'] as $label => $key)
        <div>
            <dt>{{ $label }}</dt>
            <dd>
                <x-ui.badge :status="$settings['notifications'][$key] ? 'active' : 'secondary'"
                    :label="__($settings['notifications'][$key] ? 'admin_settings.ready' : 'admin_settings.not_ready')" />
            </dd>
        </div>
    @endforeach
</dl>
