@php
    $isActive = $client->isActive();
    $isVerified = $client->hasVerifiedContact();
    $lifecycleUrl = route('admin.clients.lifecycle.update', $client);
    $contact = [
        ['email', 'envelope', __('Email'), $client->email],
        ['phone', 'telephone', __('Téléphone'), $client->phone],
        ['city', 'geo-alt', __('Ville'), $client->client?->ville],
        ['address', 'signpost', __('Adresse'), $client->client?->adresse],
    ];
@endphp

<section class="admin-card client-profile" aria-labelledby="client-profile-name">
    <div class="client-profile-header">
        <div class="client-profile-identity">
            <span class="admin-record-icon client-profile-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($client->name, 0, 2)) }}</span>
            <div>
                <h2 id="client-profile-name">{{ $client->name }}</h2>
                <div class="client-profile-status">
                    <x-ui.badge :status="$isActive ? 'success' : 'secondary'" :label="$isActive ? __('Actif') : __('Inactif')" />
                    <x-ui.badge :status="$isVerified ? 'secondary' : 'warning'" :label="$client->usesPhoneAccess() ? __($isVerified ? 'client_phone.verified' : 'client_phone.pending') : ($isVerified ? __('Email confirmé') : __('Email à confirmer'))" />
                </div>
            </div>
        </div>

        @can('updateClient', $client)
            <div class="client-profile-actions">
                <a href="{{ route('admin.clients.edit', ['client' => $client, 'from' => 'record']) }}"
                   data-admin-edit aria-haspopup="dialog" class="btn btn-sm btn-outline-primary">
                    <i class="bi bi-pencil" aria-hidden="true"></i> {{ __('Modifier') }}
                </a>
                <x-admin.list-action :action="$lifecycleUrl" method="PATCH" :variant="$isActive ? 'outline-danger' : 'outline-success'"
                    :icon="$isActive ? 'bi-pause-circle' : 'bi-arrow-counterclockwise'"
                    :label="$isActive ? __('Suspendre') : __('Réactiver')"
                    :confirmation="$isActive ? __('Suspendre ce compte client ?') : __('Réactiver ce compte client ?')">
                    <input type="hidden" name="action" value="{{ $isActive ? 'suspend' : 'reactivate' }}">
                </x-admin.list-action>
            </div>
        @endcan
    </div>

    <div class="client-profile-contact">
        <h3>{{ __('Coordonnées') }}</h3>
        <dl>
            @foreach ($contact as [$field, $icon, $label, $value])
                <div class="client-profile-contact-{{ $field }}">
                    <dt><i class="bi bi-{{ $icon }}" aria-hidden="true"></i> {{ $label }}</dt>
                    <dd>{{ filled($value) ? $value : '—' }}</dd>
                </div>
            @endforeach
        </dl>
    </div>

    @if ($client->usesPhoneAccess() && ! $isVerified)
        <p class="mt-3 mb-0">{{ __('commercial.phone_created') }}</p>
    @endif
    @if (! $isVerified && ! $client->usesPhoneAccess())
        <div class="client-profile-verification">
            <div class="client-profile-verification-copy">
                <span class="client-profile-verification-icon" aria-hidden="true"><i class="bi bi-envelope-exclamation"></i></span>
                <div>
                    <h3>{{ __('Vérification de l’adresse email') }}</h3>
                    <p>{{ __('Le client doit encore confirmer son email pour ajouter des véhicules, des documents et payer un abonnement.') }}</p>
                </div>
            </div>
            @can('updateClient', $client)
                <div class="client-profile-actions">
                    @foreach ([
                        ['verify', 'check2-circle', __('Valider le compte'), 'btn-primary'],
                        ['resend_verification', 'envelope-arrow-up', __('Renvoyer le lien'), 'btn-outline-secondary'],
                        ['resend_invitation', 'key', __('Renvoyer l’invitation'), 'btn-outline-secondary'],
                    ] as [$action, $icon, $label, $variant])
                        <form action="{{ $lifecycleUrl }}" method="POST">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="action" value="{{ $action }}">
                            <button type="submit" class="btn btn-sm {{ $variant }}">
                                <i class="bi bi-{{ $icon }}" aria-hidden="true"></i> {{ $label }}
                            </button>
                        </form>
                    @endforeach
                </div>
            @endcan
        </div>
    @endif
</section>
