@extends(auth()->user()->panelLayoutView())

@section('header', __('Préférences de notification'))

@section('breadcrumb')
    <x-breadcrumb :items="[['label' => __('Préférences de notification')]]" />
@endsection

@section('content')
    @php
        $enabledChannels = collect([
            $preferences->email_enabled ? 'email' : null,
            $preferences->sms_enabled ? 'sms' : null,
            $preferences->whatsapp_enabled ? 'whatsapp' : null,
        ])->filter()->count();
        $allowedChannels = $channelAccess['allowed_channels'] ?? ['email'];
        $canUseSms = in_array('sms', $allowedChannels, true);
        $canUseWhatsapp = in_array('whatsapp', $allowedChannels, true);
        $activePlanBonus = $channelAccess['active_plan_bonus'] ?? null;
    @endphp

    <div class="card autosur-toolbar-card border-0 shadow-sm autosur-client-path-toolbar mb-4">
        <div class="card-body d-flex flex-wrap align-items-center gap-3">
            <div class="flex-grow-1">
                <p class="text-uppercase small fw-bold text-primary mb-1">{{ __('Notifications') }}</p>
                <h5 class="fw-bold text-dark mb-1">{{ __('Gardez le contrôle sur vos rappels automatiques') }}</h5>
                <p class="text-muted mb-0">{{ __('Choisissez les canaux à activer et définissez le canal prioritaire utilisé par défaut.') }}</p>
            </div>
            <div class="ms-auto flex-shrink-0">
                <a href="{{ route(auth()->user()->dashboardRouteName()) }}" class="btn btn-outline-secondary fw-bold">
                    <i class="bi bi-arrow-left me-1"></i>{{ __('Retour au tableau de bord') }}
                </a>
            </div>
        </div>
    </div>

    <div class="card content-card mb-4">
        <div class="card-body p-4 d-flex flex-column flex-lg-row align-items-lg-start justify-content-between gap-3">
            <div class="flex-grow-1">
                <p class="autosur-client-path-eyebrow mb-2">{{ __('Canaux inclus dans votre formule') }}</p>
                <h3 class="h5 fw-bold text-dark mb-2">
                    {{ __('Formule effective :plan', ['plan' => $channelAccess['effective_plan_label'] ?? __('Formule Starter')]) }}
                </h3>
                @if($activePlanBonus && !empty($activePlanBonus['expires_at']))
                    <p class="autosur-client-path-copy mb-0">
                        {{ __('Votre bonus temporaire débloque SMS et WhatsApp jusqu’au :date.', ['date' => \Carbon\Carbon::parse($activePlanBonus['expires_at'])->timezone(config('libertas.timezone_display'))->translatedFormat('d M Y')]) }}
                    </p>
                    <div class="autosur-client-path-meta">
                        <strong class="text-dark d-block mb-1">{{ __('Effet visible dans cet espace') }}</strong>
                        <span>{{ __('Les canaux supplémentaires restent activables tant que ce bonus reste actif sur votre abonnement.') }}</span>
                    </div>
                @else
                    <p class="autosur-client-path-copy mb-0">
                        {{ __('Votre formule actuelle définit les canaux activables dans cet espace. Passez à une formule supérieure ou obtenez un bonus de parrainage pour débloquer des canaux supplémentaires.') }}
                    </p>
                @endif
            </div>

            <div class="d-flex flex-column align-items-lg-end gap-2">
                <span class="badge text-bg-light border text-dark autosur-client-path-count">
                    {{ implode(' · ', array_map('strtoupper', $allowedChannels)) }}
                </span>
                @if($activePlanBonus)
                    <span class="badge text-bg-primary">{{ __('Bonus actif') }}</span>
                @endif
            </div>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-4">
            <div class="small-box text-bg-primary autosur-small-box h-100">
                <div class="inner">
                    <h3>{{ $preferences->reminders_enabled ? __('Oui') : __('Non') }}</h3>
                    <p>{{ __('Rappels automatiques') }}</p>
                </div>
                <div class="small-box-icon"><i class="bi bi-bell"></i></div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-4">
            <div class="info-box autosur-info-box h-100">
                <span class="info-box-icon text-bg-success shadow-sm">
                    <i class="bi bi-broadcast"></i>
                </span>
                <div class="info-box-content">
                    <span class="info-box-text">{{ __('Canaux activés') }}</span>
                    <span class="info-box-number">{{ $enabledChannels }}</span>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-4">
            <div class="info-box autosur-info-box h-100">
                <span class="info-box-icon text-bg-dark shadow-sm">
                    <i class="bi bi-sliders"></i>
                </span>
                <div class="info-box-content">
                    <span class="info-box-text">{{ __('Canal préféré') }}</span>
                    <span class="info-box-number fs-6">{{ $enabledChannels ? strtoupper($preferences->preferred_channel ?? 'email') : '—' }}</span>
                </div>
            </div>
        </div>
    </div>

    <div class="card content-card mb-4">
                <div class="card-header">
                    <h3 class="card-title fw-bold mb-0">
                        <i class="bi bi-bell-fill me-2"></i>{{ __('Préférences de notification') }}
                    </h3>
                </div>

                <form method="POST" action="{{ route('notification-preferences.update') }}">
                    @csrf
                    @method('PATCH')

                    <div class="card-body">
                        <div class="row g-4">
                            <div class="col-lg-8">
                                <div class="card bg-light border-0 mb-4">
                                    <div class="card-body">
                                        <div class="form-check form-switch">
                                            <input type="hidden" name="reminders_enabled" value="0">
                                            <input class="form-check-input" type="checkbox" role="switch" id="reminders_enabled" name="reminders_enabled" value="1" @checked(old('reminders_enabled', $preferences->reminders_enabled))>
                                            <label class="form-check-label fw-bold" for="reminders_enabled">{{ __('Activer ou suspendre tous les rappels automatiques.') }}</label>
                                        </div>
                                        @error('reminders_enabled')
                                            <div class="text-danger small mt-2">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>

                                <div class="d-flex align-items-center justify-content-between mb-3">
                                    <div>
                                        <h5 class="fw-bold mb-1">{{ __('Canaux disponibles') }}</h5>
                                        <p class="small text-muted mb-0">{{ __('Sélectionnez un ou plusieurs canaux. En cas d\'indisponibilité, Autosûr utilisera le canal de secours suivant.') }}</p>
                                    </div>
                                </div>

                                <ul class="list-group autosur-list-stat client-preference-channels mb-0">
                                    <li class="list-group-item d-flex justify-content-between align-items-center">
                                        <div class="d-flex align-items-center gap-3">
                                            <i class="bi bi-envelope-fill fs-4 text-primary"></i>
                                            <div>
                                                <h6 class="mb-0 fw-bold">Email</h6>
                                                @if (auth()->user()->usesPhoneAccess())
                                                    <a href="{{ route('profile.edit') }}" class="small">{{ __('client_phone.add_email') }}</a>
                                                @else
                                                    <small class="text-muted">{{ auth()->user()->email }}</small>
                                                @endif
                                            </div>
                                        </div>
                                        <div class="form-check form-switch">
                                            <input type="hidden" name="email_enabled" value="0">
                                            <input class="form-check-input" type="checkbox" role="switch" name="email_enabled" value="1" aria-label="{{ __('Email') }}" @disabled(auth()->user()->usesPhoneAccess()) @checked(old('email_enabled', $preferences->email_enabled))>
                                        </div>
                                    </li>
                                    <li class="list-group-item d-flex justify-content-between align-items-center">
                                        <div class="d-flex align-items-center gap-3">
                                            <i class="bi bi-chat-left-text-fill fs-4 text-primary"></i>
                                            <div>
                                                <h6 class="mb-0 fw-bold">SMS</h6>
                                                <small class="text-muted">
                                                    {{ auth()->user()->phone ?: __('Aucun numéro enregistré') }}
                                                    @unless($canUseSms)
                                                        <span class="d-block">{{ __('Disponible avec Pro ou Entreprise.') }}</span>
                                                    @endunless
                                                </small>
                                            </div>
                                        </div>
                                        <div class="form-check form-switch">
                                            <input type="hidden" name="sms_enabled" value="0">
                                            <input class="form-check-input" type="checkbox" role="switch" name="sms_enabled" value="1" aria-label="{{ __('SMS') }}" @checked(old('sms_enabled', $preferences->sms_enabled)) @disabled(!$canUseSms)>
                                        </div>
                                    </li>
                                    @error('sms_enabled')
                                        <li class="list-group-item border-0 pt-0">
                                            <div class="small text-danger">{{ $message }}</div>
                                        </li>
                                    @enderror
                                    <li class="list-group-item d-flex justify-content-between align-items-center">
                                        <div class="d-flex align-items-center gap-3">
                                            <i class="bi bi-whatsapp fs-4 text-success"></i>
                                            <div>
                                                <h6 class="mb-0 fw-bold">WhatsApp</h6>
                                                <small class="text-muted">
                                                    {{ auth()->user()->phone ?: __('Aucun numéro enregistré') }}
                                                    @unless($canUseWhatsapp)
                                                        <span class="d-block">{{ __('Disponible avec Pro ou Entreprise.') }}</span>
                                                    @endunless
                                                </small>
                                            </div>
                                        </div>
                                        <div class="form-check form-switch">
                                            <input type="hidden" name="whatsapp_enabled" value="0">
                                            <input class="form-check-input" type="checkbox" role="switch" name="whatsapp_enabled" value="1" aria-label="{{ __('WhatsApp') }}" @checked(old('whatsapp_enabled', $preferences->whatsapp_enabled)) @disabled(!$canUseWhatsapp)>
                                        </div>
                                    </li>
                                    @error('whatsapp_enabled')
                                        <li class="list-group-item border-0 pt-0">
                                            <div class="small text-danger">{{ $message }}</div>
                                        </li>
                                    @enderror
                                </ul>
                            </div>

                            <div class="col-lg-4">
                                <div class="card bg-light border-0 mb-3">
                                    <div class="card-body">
                                        <h6 class="fw-bold mb-2 text-uppercase text-secondary" style="font-size: 0.85rem;">{{ __('Canal préféré') }}</h6>
                                        <select id="preferred_channel" name="preferred_channel" class="form-select {{ $errors->has('preferred_channel') ? 'is-invalid' : '' }}">
                                            <option value="email"    @selected(old('preferred_channel', $preferences->preferred_channel) === 'email')>Email</option>
                                            <option value="sms"      @selected(old('preferred_channel', $preferences->preferred_channel) === 'sms') @disabled(!$canUseSms)>SMS</option>
                                            <option value="whatsapp" @selected(old('preferred_channel', $preferences->preferred_channel) === 'whatsapp') @disabled(!$canUseWhatsapp)>WhatsApp</option>
                                        </select>
                                        @error('preferred_channel')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>

                                <div class="alert alert-warning px-3 py-3 mb-3">
                                    <h6 class="fw-bold mb-2 text-uppercase" style="font-size: 0.8rem;"><i class="bi bi-info-circle me-1"></i>{{ __('Règles de secours') }}</h6>
                                    <ul class="mb-0 ps-3 small">
                                        <li>{{ __('WhatsApp → SMS → Email') }}</li>
                                        <li>{{ __('SMS → Email') }}</li>
                                        <li>{{ __('Si désactivé, aucune notification n\'est envoyée.') }}</li>
                                    </ul>
                                </div>

                                <div class="card autosur-effective-card border-0 shadow-sm mb-0">
                                    <div class="card-body d-flex align-items-start gap-3">
                                        <span class="autosur-effective-card__icon" aria-hidden="true">
                                            <i class="bi bi-clock-history"></i>
                                        </span>
                                        <div class="flex-grow-1">
                                            <p class="autosur-effective-card__eyebrow mb-2">{{ __('Prise d’effet') }}</p>
                                            <p class="autosur-effective-card__copy mb-0">{{ __('Les changements prennent effet lors du prochain traitement des rappels planifiés.') }}</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card-footer d-flex justify-content-end gap-2 bg-light">
                        <a href="{{ route(auth()->user()->dashboardRouteName()) }}" class="btn btn-secondary">{{ __('Annuler') }}</a>
                        <button type="submit" class="btn btn-primary fw-bold">{{ __('Enregistrer les préférences') }}</button>
                    </div>
                </form>
            </div>
@endsection
