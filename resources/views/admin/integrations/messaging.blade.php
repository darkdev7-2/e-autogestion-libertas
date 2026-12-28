@foreach ([
    'sms' => ['chat-dots', 'SMS · Twilio', 'twilio_token'],
    'whatsapp' => ['whatsapp', 'WhatsApp Business · Meta', 'whatsapp_token'],
] as $channel => [$icon, $label, $token])
    @php
        $profile = $messaging[$channel];
        $hasTestError = old('channel') === $channel;
    @endphp
    <section id="{{ $channel }}" class="admin-card integration-section" aria-labelledby="{{ $channel }}-title">
        <div class="admin-record-summary">
            <span class="admin-record-icon"><i class="bi bi-{{ $icon }}" aria-hidden="true"></i></span>
            <h2 class="flex-grow-1" id="{{ $channel }}-title">{{ $label }}</h2>
            <x-ui.badge :status="$profile['ready'] ? 'active' : 'secondary'"
                :label="__($profile['ready'] ? 'admin_integrations.ready' : 'admin_integrations.incomplete')" />
        </div>
        <div class="integration-layout">
            <form action="{{ route('admin.integrations.update') }}" method="POST" class="integration-panel">
                @csrf
                <h3>{{ __('admin_integrations.configuration') }}</h3>
                <div class="integration-fields">
                    @foreach ($profile['fields'] as $name => $value)
                        <div>
                            <label for="{{ $name }}" class="form-label">{{ __('admin_integrations.'.$name) }}</label>
                            <input id="{{ $name }}" name="{{ $name }}" value="{{ is_scalar(old($name, $value)) ? old($name, $value) : '' }}"
                                   class="form-control" type="text" @if ($name === 'whatsapp_phone_id') inputmode="numeric" @endif>
                            <x-input-error :messages="$errors->get($name)" />
                        </div>
                    @endforeach
                    <div class="integration-wide">
                        <label for="{{ $token }}" class="form-label">{{ __('admin_integrations.'.$token) }}</label>
                        <input id="{{ $token }}" name="{{ $token }}" class="form-control" type="password" autocomplete="new-password"
                               aria-describedby="{{ $channel }}-token-status {{ $channel }}-token-help">
                        <div id="{{ $channel }}-token-status" class="form-text">
                            {{ __($profile['has_token'] ? 'admin_integrations.key_present' : 'admin_integrations.key_missing') }}
                        </div>
                        <p class="form-text mb-0" id="{{ $channel }}-token-help">{{ __('admin_integrations.keep_token') }}</p>
                        <x-input-error :messages="$errors->get($token)" />
                    </div>
                </div>
                <button type="submit" class="btn btn-primary">{{ __('admin_integrations.save_'.$channel) }}</button>
            </form>

            <form action="{{ route('admin.integrations.test') }}" method="POST" class="integration-panel integration-test"
                  aria-labelledby="{{ $channel }}-test-title">
                @csrf
                <input type="hidden" name="channel" value="{{ $channel }}">
                <h3 id="{{ $channel }}-test-title">{{ __('admin_integrations.send_test') }}</h3>
                @if (session('tested_channel') === $channel)
                    <x-ui.flash :type="session('error') ? 'error' : 'success'"
                        :message="session('error') ?? session('success')" />
                @endif
                <label for="{{ $channel }}-recipient" class="form-label">{{ __('admin_integrations.recipient') }}</label>
                <input id="{{ $channel }}-recipient" name="target" type="tel" class="form-control" autocomplete="tel" required maxlength="40"
                       aria-describedby="{{ $channel }}-recipient-help"
                       value="{{ $hasTestError && is_scalar(old('target')) ? old('target') : '' }}">
                <p class="form-text" id="{{ $channel }}-recipient-help">{{ __('admin_integrations.recipient_help') }}</p>
                @if ($hasTestError)
                    <x-input-error :messages="$errors->get('target')" />
                @endif
                @if ($channel === 'whatsapp')
                    <p class="admin-record-meta">{{ __('admin_integrations.whatsapp_test_help') }}</p>
                @endif
                @unless ($profile['ready'])
                    <p class="admin-record-meta">{{ __('admin_integrations.save_first') }}</p>
                @endunless
                <button type="submit" class="btn btn-outline-primary" @disabled(!$profile['ready'])>
                    <i class="bi bi-send" aria-hidden="true"></i> {{ __('admin_integrations.send_'.$channel) }}
                </button>
            </form>
        </div>
    </section>
@endforeach
