@php
    $envLabels = ['sandbox' => __('Sandbox / Test'), 'live' => __('Production / Live')];
    $saved = $fedapay['environment'];
@endphp

<section class="admin-card integration-section" aria-labelledby="fedapay-title">
    <div class="admin-record-summary">
        <span class="admin-record-icon"><i class="bi bi-credit-card" aria-hidden="true"></i></span>
        <div class="flex-grow-1">
            <h2 id="fedapay-title">FedaPay</h2>
            <p>{{ __('admin_integrations.saved_environment') }} · {{ $envLabels[$saved] }}</p>
        </div>
        <x-ui.badge :status="$fedapay['allows_checkout'] ? 'active' : 'secondary'"
            :label="__($fedapay['allows_checkout'] ? 'admin_settings.payment_on' : 'admin_settings.payment_off')" />
    </div>

    <div class="integration-layout">
        <form action="{{ route('admin.integrations.fedapay.update') }}" method="POST" class="integration-panel"
              x-data="{ mode: @js(old('fedapay_mode', $saved)) }">
            @csrf
            <h3>{{ __('admin_integrations.configuration') }}</h3>
            <div class="integration-fields">
                <div>
                    <label for="fedapay-mode" class="form-label">{{ __('Environnement FedaPay') }}</label>
                    <select id="fedapay-mode" name="fedapay_mode" class="form-select" x-model="mode">
                        @foreach ($envLabels as $environment => $label)
                            <option value="{{ $environment }}" @selected(old('fedapay_mode', $saved) === $environment)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('fedapay_mode')" />
                </div>
                <div class="integration-switch">
                    <input type="hidden" name="fedapay_enabled" value="0">
                    <div class="form-check form-switch">
                        <input id="fedapay-enabled" class="form-check-input" type="checkbox" role="switch"
                               name="fedapay_enabled" value="1" @checked(old('fedapay_enabled', $fedapay['enabled']))>
                        <label class="form-check-label" for="fedapay-enabled">{{ __('Autoriser les nouveaux paiements avec cet environnement') }}</label>
                    </div>
                    <x-input-error :messages="$errors->get('fedapay_enabled')" />
                </div>

                <p class="integration-wide form-text mb-0" id="fedapay-key-help">{{ __('admin_integrations.keep_keys') }}</p>
                @foreach ([
                    'secret_key' => __('Clé secrète API'),
                    'webhook_secret' => __('Secret webhook'),
                    'public_key' => __('Clé publique (facultative)'),
                ] as $key => $label)
                    <div>
                        <label for="fedapay-{{ $key }}" class="form-label">{{ $label }}</label>
                        <input id="fedapay-{{ $key }}" type="password" name="fedapay_{{ $key }}" maxlength="512"
                               autocomplete="new-password" spellcheck="false"
                               aria-describedby="fedapay-key-help fedapay-status-{{ $key }}" class="form-control">
                        <div id="fedapay-status-{{ $key }}" class="form-text">
                            @foreach ($fedapay['profiles'] as $environment => $fields)
                                @php $currentMode = old('fedapay_mode', $saved) === $environment; @endphp
                                <span @unless ($currentMode) style="display: none" @endunless
                                      x-show="mode === @js($environment)">
                                    {{ __($fields[$key] ? 'admin_integrations.key_present' : 'admin_integrations.key_missing') }}
                                </span>
                            @endforeach
                        </div>
                        <x-input-error :messages="$errors->get('fedapay_'.$key)" />
                    </div>
                @endforeach

                <div class="integration-wide integration-webhook">
                    @foreach ($envLabels as $environment => $label)
                        <div @unless (old('fedapay_mode', $saved) === $environment) style="display: none" @endunless
                             x-show="mode === @js($environment)">
                            <label class="form-label" for="fedapay-webhook-{{ $environment }}">{{ __('URL du webhook à copier dans FedaPay') }}</label>
                            <div class="integration-copy">
                                <input id="fedapay-webhook-{{ $environment }}" class="form-control font-monospace" readonly
                                       value="{{ route('api.payments.webhook', ['gateway' => 'fedapay', 'environment' => $environment]) }}">
                                <button type="button" class="btn btn-outline-secondary d-none" data-copy-webhook
                                        data-copied="{{ __('admin_integrations.copied') }}" data-select="{{ __('admin_integrations.select_copy') }}">
                                    <i class="bi bi-copy" aria-hidden="true"></i> {{ __('admin_integrations.copy_webhook') }}
                                </button>
                            </div>
                            <span class="form-text d-block" role="status" data-copy-status></span>
                        </div>
                    @endforeach
                    <p class="form-text mb-0">{{ __('Utilisez une adresse HTTPS accessible depuis FedaPay. Sélectionnez les événements de transaction dans le tableau de bord FedaPay.') }}</p>
                </div>
            </div>

            <button type="submit" class="btn btn-primary">{{ __('Enregistrer FedaPay') }}</button>
        </form>

        <form id="fedapay-connection-test" action="{{ route('admin.integrations.fedapay.test') }}" method="POST"
              class="integration-panel integration-test">
            @csrf
            <h3>{{ __('admin_integrations.connection_test') }}</h3>
            <p><strong>{{ $envLabels[$saved] }}</strong></p>
            <p class="admin-record-meta">{{ __('admin_integrations.api_test_help') }}</p>
            @unless ($fedapay['profiles'][$saved]['secret_key'])
                <p class="admin-record-meta">{{ __('admin_integrations.save_first') }}</p>
            @endunless
            <button type="submit" class="btn btn-outline-primary" @disabled(!$fedapay['profiles'][$saved]['secret_key'])>
                <i class="bi bi-arrow-repeat" aria-hidden="true"></i> {{ __('Tester la connexion enregistrée') }}
            </button>
        </form>
    </div>
</section>

@push('scripts')
    <script src="{{ asset('assets/js/admin-integrations.js') }}?v={{ filemtime(public_path('assets/js/admin-integrations.js')) }}" defer></script>
@endpush
