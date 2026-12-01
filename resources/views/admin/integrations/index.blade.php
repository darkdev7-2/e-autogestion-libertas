@extends('layouts.admin')

@section('header', __('Intégrations & API'))

@section('breadcrumb')
    <x-breadcrumb :items="[['label' => __('Intégrations & API')]]" />
@endsection

@section('content')
    @if (session('success'))
        <x-ui.flash class="mb-4" type="success" :message="session('success')" />
    @endif

    <div class="card card-outline card-primary border-0 shadow-sm autosur-toolbar-card mb-4">
        <div class="card-body">
            <div class="row g-3 align-items-center">
                <div class="col-lg-8">
                    <h2 class="h4 fw-bold text-dark mb-1">{{ __('Intégrations & Configuration') }}</h2>
                    <p class="text-secondary mb-0">
                        {{ __('Pilotez les paiements, notifications et réglages de stockage depuis un seul écran back-office.') }}
                    </p>
                </div>
                <div class="col-lg-4">
                    <div class="callout callout-info mb-0 py-3">
                        <h5 class="mb-1">{{ __('Conseil') }}</h5>
                        <p class="mb-0 small">{{ __('Enregistrez les clés par lot et testez vos canaux avant passage en production.') }}</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <form action="{{ route('admin.integrations.update') }}" method="POST" x-data="{ activeTab: 'payments' }">
        @csrf

        <div class="card content-card shadow-sm">
            <div class="card-header p-0 border-bottom-0">
                <ul class="nav nav-pills nav-fill p-3 gap-2 autosur-admin-pills">
                    <li class="nav-item">
                        <button type="button" @click="activeTab = 'payments'" :class="{ 'active': activeTab === 'payments' }" class="nav-link w-100">
                            <i class="bi bi-credit-card-2-front-fill me-1"></i>{{ __('Paiements') }}
                        </button>
                    </li>
                    <li class="nav-item">
                        <button type="button" @click="activeTab = 'notifications'" :class="{ 'active': activeTab === 'notifications' }" class="nav-link w-100">
                            <i class="bi bi-bell-fill me-1"></i>{{ __('Notifications') }}
                        </button>
                    </li>
                    <li class="nav-item">
                        <button type="button" @click="activeTab = 'storage'" :class="{ 'active': activeTab === 'storage' }" class="nav-link w-100">
                            <i class="bi bi-hdd-stack-fill me-1"></i>{{ __('Stockage & Email') }}
                        </button>
                    </li>
                </ul>
            </div>

            <div class="card-body">
                <div x-show="activeTab === 'payments'">
                    <div class="row g-4">
                        <div class="col-12">
                            <div class="card card-outline card-warning h-100">
                                <div class="card-header d-flex align-items-center justify-content-between">
                                    <div class="d-flex align-items-center gap-3">
                                        <span class="admin-avatar avatar-prestataire">F</span>
                                        <div>
                                            <h3 class="card-title fw-semibold mb-0">FedaPay</h3>
                                            <div class="text-muted small">{{ __('Passerelle unique pour les paiements client et abonnements Pro') }}</div>
                                        </div>
                                    </div>
                                    <div class="form-check form-switch mb-0">
                                        <input class="form-check-input" type="checkbox" role="switch" name="fedapay_enabled" value="1" @checked(($settings['fedapay_enabled'] ?? '0') == '1')>
                                    </div>
                                </div>
                                <div class="card-body">
                                    <div class="row g-3">
                                        <div class="col-md-4">
                                            <label class="form-label small fw-semibold text-secondary mb-1">Public Key</label>
                                            <input type="text" name="fedapay_public_key" value="{{ $settings['fedapay_public'] ?? '' }}" class="form-control font-monospace">
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label small fw-semibold text-secondary mb-1">Secret Key</label>
                                            <input type="password" name="fedapay_secret_key" value="{{ $settings['fedapay_secret'] ?? '' }}" class="form-control font-monospace">
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label small fw-semibold text-secondary mb-1">{{ __('Secret webhook') }}</label>
                                            <input type="password" name="fedapay_webhook_secret" value="{{ $settings['fedapay_webhook_secret'] ?? '' }}" class="form-control font-monospace">
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label small fw-semibold text-secondary mb-1">{{ __('Mode') }}</label>
                                            <select name="fedapay_mode" class="form-select">
                                                <option value="sandbox" @selected(($settings['fedapay_mode'] ?? '') == 'sandbox')>{{ __('Sandbox / Test') }}</option>
                                                <option value="live" @selected(($settings['fedapay_mode'] ?? '') == 'live')>{{ __('Production / Live') }}</option>
                                            </select>
                                        </div>
                                        <div class="col-md-8">
                                            <label class="form-label small fw-semibold text-secondary mb-1">{{ __('Moyens de paiement exposés') }}</label>
                                            <div class="d-flex flex-wrap gap-2 pt-1">
                                                @foreach([__('MTN Mobile Money'), __('Moov Money'), __('Carte de crédit')] as $method)
                                                    <span class="badge text-bg-light border text-dark">{{ $method }}</span>
                                                @endforeach
                                            </div>
                                        </div>
                                        <div class="col-12">
                                            <div class="callout callout-warning mb-0 py-3">
                                                <h5 class="mb-1">{{ __('Point de configuration important') }}</h5>
                                                <p class="mb-0 small">{{ __('Autorisez votre domaine dans Checkout.js FedaPay et gardez uniquement MTN, Moov et Visa/MasterCard actifs dans votre compte marchand.') }}</p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div x-show="activeTab === 'notifications'" x-cloak>
                    <div class="row g-4">
                        <div class="col-xl-6">
                            <div class="card card-outline card-success h-100">
                                <div class="card-header">
                                    <h3 class="card-title fw-semibold">
                                        <i class="bi bi-whatsapp me-1 text-success"></i>WhatsApp Business API
                                    </h3>
                                </div>
                                <div class="card-body">
                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <label class="form-label small fw-semibold text-secondary mb-1">Phone Number ID</label>
                                            <input type="text" name="whatsapp_phone_id" value="{{ $settings['whatsapp_phone_id'] ?? '' }}" class="form-control">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label small fw-semibold text-secondary mb-1">Access Token</label>
                                            <input type="password" name="whatsapp_token" value="{{ $settings['whatsapp_token'] ?? '' }}" class="form-control">
                                        </div>
                                    </div>
                                    <div class="form-check form-switch mt-4">
                                        <input class="form-check-input" type="checkbox" role="switch" checked>
                                        <label class="form-check-label">{{ __('Envoyer les rappels d\'expiration (J-7, J-2, J-0)') }}</label>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-xl-6">
                            <div class="card card-outline card-info h-100">
                                <div class="card-header">
                                    <h3 class="card-title fw-semibold">
                                        <i class="bi bi-chat-dots-fill me-1 text-info"></i>SMS (Twilio)
                                    </h3>
                                </div>
                                <div class="card-body">
                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <label class="form-label small fw-semibold text-secondary mb-1">Account SID</label>
                                            <input type="text" name="twilio_sid" value="{{ $settings['twilio_sid'] ?? '' }}" class="form-control font-monospace">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label small fw-semibold text-secondary mb-1">Auth Token</label>
                                            <input type="password" name="twilio_token" value="{{ $settings['twilio_token'] ?? '' }}" class="form-control font-monospace">
                                        </div>
                                        <div class="col-12">
                                            <label class="form-label small fw-semibold text-secondary mb-1">From Number</label>
                                            <input type="text" name="twilio_from" value="{{ $settings['twilio_from'] ?? '' }}" class="form-control font-monospace">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-12">
                            <div class="card card-outline card-secondary">
                                <div class="card-header">
                                    <h3 class="card-title fw-semibold">{{ __('Tester la configuration') }}</h3>
                                </div>
                                <div class="card-body">
                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <label for="test_sms_target" class="form-label small fw-semibold text-secondary">{{ __('Tester SMS') }}</label>
                                            <div class="input-group">
                                                <input type="text" id="test_sms_target" placeholder="+229 97000000" class="form-control">
                                                <button type="button" onclick="sendTest('sms')" class="btn btn-primary">
                                                    {{ __('Envoyer SMS de Test') }}
                                                </button>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <label for="test_whatsapp_target" class="form-label small fw-semibold text-secondary">{{ __('Tester WhatsApp') }}</label>
                                            <div class="input-group">
                                                <input type="text" id="test_whatsapp_target" placeholder="+229 97000000" class="form-control">
                                                <button type="button" onclick="sendTest('whatsapp')" class="btn btn-success">
                                                    {{ __('Envoyer WhatsApp de Test') }}
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div x-show="activeTab === 'storage'" x-cloak>
                    <div class="row g-4">
                        <div class="col-xl-6">
                            <div class="card card-outline card-primary h-100">
                                <div class="card-header">
                                    <h3 class="card-title fw-semibold">{{ __('Stockage de Documents') }}</h3>
                                </div>
                                <div class="card-body">
                                    <label class="form-label small fw-semibold text-secondary mb-1">{{ __('Fournisseur de Stockage') }}</label>
                                    <select name="storage_provider" class="form-select mb-3">
                                        <option value="local">{{ __('Serveur Local (Défaut)') }}</option>
                                        <option value="s3">Amazon S3</option>
                                        <option value="google">Google Drive</option>
                                    </select>
                                    <div class="callout callout-warning mb-0">
                                        <p class="mb-0">
                                            {{ __('Le stockage local enregistre les fichiers dans le dossier') }}
                                            <code>storage/app/public</code>.
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-xl-6">
                            <div class="card card-outline card-secondary h-100">
                                <div class="card-header">
                                    <h3 class="card-title fw-semibold">Configuration SMTP (Email)</h3>
                                </div>
                                <div class="card-body">
                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <label class="form-label small fw-semibold text-secondary mb-1">Host</label>
                                            <input type="text" value="smtp.mailtrap.io" class="form-control">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label small fw-semibold text-secondary mb-1">Port</label>
                                            <input type="text" value="2525" class="form-control">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card-footer d-flex justify-content-end">
                <button type="submit" class="btn btn-dark">
                    <i class="bi bi-check2-circle me-1"></i>{{ __('Enregistrer les modifications') }}
                </button>
            </div>
        </div>
    </form>

    @push('scripts')
        <script>
            function sendTest(channel) {
                const targetInput = document.getElementById('test_' + channel + '_target');
                const target = targetInput.value;

                if (!target) {
                    alert(@json(__('Veuillez entrer un numéro')));
                    return;
                }

                const form = document.createElement('form');
                form.method = 'POST';
                form.action = @json(route('admin.integrations.test'));

                const csrf = document.createElement('input');
                csrf.type = 'hidden';
                csrf.name = '_token';
                csrf.value = @json(csrf_token());
                form.appendChild(csrf);

                const channelInput = document.createElement('input');
                channelInput.type = 'hidden';
                channelInput.name = 'channel';
                channelInput.value = channel;
                form.appendChild(channelInput);

                const targetField = document.createElement('input');
                targetField.type = 'hidden';
                targetField.name = 'target';
                targetField.value = target;
                form.appendChild(targetField);

                document.body.appendChild(form);
                form.submit();
            }
        </script>
    @endpush
@endsection
