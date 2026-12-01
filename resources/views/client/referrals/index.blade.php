@extends('layouts.client')

@section('header', __('Mon parrainage'))

@push('styles')
    <style>
        .autosur-referral-code {
            align-items: center;
            background: linear-gradient(135deg, rgba(47, 85, 212, 0.1), rgba(47, 85, 212, 0.16));
            border: 1px solid rgba(47, 85, 212, 0.12);
            border-radius: 1rem;
            color: var(--autosur-primary);
            display: flex;
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", monospace;
            font-size: clamp(1.3rem, 2vw, 1.75rem);
            font-weight: 800;
            justify-content: center;
            letter-spacing: 0.06em;
            min-height: 5rem;
            padding: 1rem 1.25rem;
        }

        .autosur-referral-code-panel {
            background: linear-gradient(180deg, rgba(238, 242, 255, 0.72), rgba(255, 255, 255, 0.98));
            border: 1px solid rgba(47, 85, 212, 0.1);
            border-radius: 1rem;
            padding: 1rem;
        }

        .autosur-referral-code-note {
            color: var(--autosur-muted);
            font-size: 0.9rem;
            line-height: 1.55;
        }

        .autosur-referral-link {
            background: #f8faff;
            border: 1px solid var(--autosur-line);
            border-radius: 999px;
            padding: 0.35rem;
        }

        .autosur-referral-link .form-control {
            background: transparent;
            border: 0;
            box-shadow: none;
            color: var(--autosur-muted);
            font-size: 0.92rem;
            min-height: 2.75rem;
        }

        .autosur-referral-link .btn {
            border-radius: 999px;
            min-width: 7rem;
        }

        .autosur-referral-share {
            display: flex;
            flex-wrap: wrap;
            gap: 0.65rem;
        }

        .autosur-referral-share .btn {
            border-radius: 999px;
            font-weight: 700;
        }

        .autosur-referral-summary {
            display: grid;
            gap: 0.9rem;
        }

        .autosur-referral-summary__header {
            display: flex;
            flex-wrap: wrap;
            gap: 0.75rem;
            justify-content: space-between;
            align-items: end;
            margin-bottom: 1rem;
        }

        .autosur-referral-summary__header-copy {
            max-width: 20rem;
        }

        .autosur-referral-summary__item {
            align-items: start;
            border-bottom: 1px solid #edf2fb;
            display: grid;
            gap: 0.3rem;
            grid-template-columns: minmax(0, 1fr) auto;
            padding-bottom: 0.9rem;
        }

        .autosur-referral-summary__item:last-child {
            border-bottom: 0;
            padding-bottom: 0;
        }

        .autosur-referral-summary__eyebrow {
            color: var(--autosur-muted);
            font-size: 0.72rem;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
        }

        .autosur-referral-summary__value {
            color: var(--autosur-ink);
            font-size: 2rem;
            font-weight: 800;
            line-height: 1;
        }

        .autosur-referral-summary__copy {
            color: var(--autosur-muted);
            font-size: 0.92rem;
            line-height: 1.5;
        }

        .autosur-referral-history {
            margin-bottom: 0;
        }

        .autosur-referral-history__head {
            align-items: end;
            display: flex;
            flex-wrap: wrap;
            gap: 0.8rem;
            justify-content: space-between;
        }

        .autosur-referral-history th {
            border-bottom: 1px solid #edf2fb;
            color: var(--autosur-ink);
            font-size: 0.78rem;
            font-weight: 800;
            letter-spacing: 0.06em;
            padding: 0.95rem 1rem;
            text-transform: uppercase;
            white-space: nowrap;
        }

        .autosur-referral-history td {
            border-color: #edf2fb;
            color: var(--autosur-ink-soft);
            padding: 1rem;
            vertical-align: top;
        }

        .autosur-referral-reward {
            background: rgba(238, 242, 255, 0.9);
            border-radius: 0.85rem;
            color: var(--autosur-ink-soft);
            display: inline-flex;
            font-size: 0.88rem;
            line-height: 1.4;
            padding: 0.55rem 0.7rem;
        }

        @media (max-width: 991.98px) {
            .autosur-referral-history th,
            .autosur-referral-history td {
                padding: 0.85rem 0.9rem;
            }
        }
    </style>
@endpush

@section('breadcrumb')
    <x-breadcrumb :items="[['label' => __('Parrainage')]]" />
@endsection

@section('content')
    <div class="card autosur-toolbar-card border-0 shadow-sm autosur-client-path-toolbar mb-4">
        <div class="card-body d-flex flex-column flex-xl-row gap-3 align-items-xl-center justify-content-between">
            <div class="flex-grow-1">
                <p class="text-uppercase small fw-bold text-primary mb-1">{{ __('Parrainage') }}</p>
                <h2 class="h4 fw-bold text-dark mb-2">{{ __('Invitez, suivez les validations et voyez ce qui a déjà été gagné') }}</h2>
                <p class="text-muted mb-0">{{ __('Votre code reste partageable à tout moment. Dès qu’un parrainage est validé, la récompense apparaît dans votre espace.') }}</p>
            </div>

            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('client.subscription.show') }}" class="btn btn-outline-primary fw-semibold">
                    <i class="bi bi-id-card me-1"></i>{{ __('Voir mon abonnement') }}
                </a>
            </div>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-xl-8">
            <div class="card content-card h-100">
                <div class="card-body p-4">
                    <div class="row g-4 align-items-start">
                        <div class="col-lg-7">
                            <p class="text-uppercase small fw-bold text-primary mb-2">{{ __('Mon code parrain') }}</p>
                            <h3 class="h4 fw-bold text-dark mb-2">{{ __('Partagez votre lien, puis suivez les validations sans quitter votre espace') }}</h3>
                            <p class="text-muted mb-4">{{ __('Votre code reste actif en continu. Utilisez-le quand vous voulez pour inviter un proche, puis revenez ici voir ce qui a déjà été validé et récompensé.') }}</p>

                            <div class="mb-3">
                                <p class="text-uppercase small fw-bold text-muted mb-2">{{ __('Lien d’invitation') }}</p>
                                <div class="input-group autosur-referral-link">
                                    <input
                                        type="text"
                                        readonly
                                        value="{{ route('client.register', ['ref' => $user->referral_code]) }}"
                                        class="form-control"
                                        id="referralLink"
                                    >
                                    <button
                                        type="button"
                                        class="btn btn-primary fw-bold"
                                        onclick="navigator.clipboard.writeText(document.getElementById('referralLink').value).then(() => this.textContent = '{{ __('Copié') }}').catch(() => this.textContent = '{{ __('Copier') }}')"
                                    >
                                        {{ __('Copier') }}
                                    </button>
                                </div>
                            </div>

                            <div class="autosur-referral-share">
                                <a
                                    href="https://wa.me/?text=Inscris-toi%20sur%20Autos%C3%BBr%20avec%20mon%20code%20{{ $user->referral_code }}%20:%20{{ urlencode(route('client.register', ['ref' => $user->referral_code])) }}"
                                    target="_blank"
                                    class="btn btn-success"
                                >
                                    <i class="bi bi-whatsapp me-1"></i>{{ __('Partager sur WhatsApp') }}
                                </a>
                                <a
                                    href="mailto:?subject={{ rawurlencode(__('Invitation Autosûr')) }}&body={{ rawurlencode(__('Rejoins-moi sur Autosûr avec ce lien : :link', ['link' => route('client.register', ['ref' => $user->referral_code])])) }}"
                                    class="btn btn-outline-secondary"
                                >
                                    <i class="bi bi-envelope me-1"></i>{{ __('Envoyer par email') }}
                                </a>
                            </div>
                        </div>

                        <div class="col-lg-5">
                            <div class="autosur-referral-code-panel">
                                <p class="text-uppercase small fw-bold text-muted mb-2">{{ __('Code à partager') }}</p>
                                <div class="autosur-referral-code user-select-all mb-3">{{ $user->referral_code }}</div>
                                <p class="autosur-referral-code-note mb-0">{{ __('Dès qu’une inscription issue de ce code est validée, la récompense apparaît sur votre carte d’abonné et dans l’historique ci-dessous.') }}</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-4">
            <div class="card content-card h-100">
                <div class="card-body p-4">
                    <div class="autosur-referral-summary__header">
                        <div class="autosur-referral-summary__header-copy">
                            <p class="text-uppercase small fw-bold text-primary mb-1">{{ __('Vue rapide') }}</p>
                            <p class="text-muted small mb-0">{{ __('Trois repères pour savoir où en est votre parrainage sans relire tout l’historique.') }}</p>
                        </div>
                        <span class="badge text-bg-light border text-dark autosur-client-path-count">{{ __('Suivi en direct') }}</span>
                    </div>

                    <div class="autosur-referral-summary">
                        <div class="autosur-referral-summary__item">
                            <div>
                                <div class="autosur-referral-summary__eyebrow">{{ __('Filleuls inscrits') }}</div>
                                <div class="autosur-referral-summary__copy">{{ __('Toutes les personnes qui ont démarré avec votre code.') }}</div>
                            </div>
                            <div class="autosur-referral-summary__value">{{ $totalReferrals }}</div>
                        </div>

                        <div class="autosur-referral-summary__item">
                            <div>
                                <div class="autosur-referral-summary__eyebrow">{{ __('Validés') }}</div>
                                <div class="autosur-referral-summary__copy">{{ __('Les validations déjà confirmées par l’équipe.') }}</div>
                            </div>
                            <div class="autosur-referral-summary__value">{{ $validatedReferrals }}</div>
                        </div>

                        <div class="autosur-referral-summary__item">
                            <div>
                                <div class="autosur-referral-summary__eyebrow">{{ __('En attente') }}</div>
                                <div class="autosur-referral-summary__copy">{{ __('Les inscriptions en cours de vérification ou encore à confirmer.') }}</div>
                            </div>
                            <div class="autosur-referral-summary__value">{{ $pendingReferrals }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card content-card table-card">
        <div class="card-header autosur-section-head bg-white border-bottom-0 pt-4 px-4">
            <div class="autosur-referral-history__head">
                <div>
                    <h5 class="card-title mb-1 fw-bold">{{ __('Historique des parrainages') }}</h5>
                    <p class="text-muted mb-0 small">{{ __('Retrouvez ici les personnes inscrites avec votre code, leur statut et la récompense associée quand elle a déjà été attribuée.') }}</p>
                </div>
                <span class="badge text-bg-light border text-dark autosur-client-path-count">
                    {{ trans_choice(':count entrée|:count entrées', $sponsorships->total(), ['count' => $sponsorships->total()]) }}
                </span>
            </div>
        </div>

        @if($sponsorships->count() > 0)
            <div class="table-responsive">
                <table class="table table-hover align-middle autosur-referral-history">
                    <thead>
                        <tr>
                            <th>{{ __('Filleul') }}</th>
                            <th>{{ __('Date d’inscription') }}</th>
                            <th>{{ __('Statut') }}</th>
                            <th>{{ __('Récompense') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($sponsorships as $sponsorship)
                            <tr>
                                <td>
                                    <div class="fw-semibold text-dark">{{ $sponsorship->filleul->name ?? __('Utilisateur supprimé') }}</div>
                                    @if($sponsorship->filleul?->email)
                                        <div class="small text-muted">{{ $sponsorship->filleul->email }}</div>
                                    @endif
                                </td>
                                <td>
                                    <div class="fw-semibold text-dark">{{ $sponsorship->created_at->format('d/m/Y') }}</div>
                                    <div class="small text-muted">{{ $sponsorship->created_at->format('H:i') }}</div>
                                </td>
                                <td>
                                    @if($sponsorship->statut === 'validated')
                                        <x-ui.badge status="success" :label="__('Validé')" />
                                    @elseif($sponsorship->statut === 'pending')
                                        <x-ui.badge status="pending" :label="__('En attente')" />
                                    @else
                                        <x-ui.badge status="failed" :label="__('Rejeté')" />
                                    @endif
                                </td>
                                <td>
                                    @if($sponsorship->reward_awarded && !empty($sponsorship->reward_snapshot['rewards']))
                                        <div class="d-grid gap-2">
                                            @foreach($sponsorship->reward_snapshot['rewards'] as $reward)
                                                <span class="autosur-referral-reward">{{ $reward['label'] ?? '—' }}</span>
                                            @endforeach
                                        </div>
                                    @elseif($sponsorship->reward_awarded)
                                        <span class="autosur-referral-reward">{{ __('Récompense attribuée') }}</span>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="autosur-client-path-empty">
                <span class="autosur-client-path-empty__icon">
                    <i class="bi bi-people"></i>
                </span>
                <h3 class="h4 fw-bold text-dark mb-2">{{ __('Aucun filleul pour le moment') }}</h3>
                <p class="autosur-client-path-empty__copy mb-4">{{ __('Partagez votre code pour démarrer. Les validations et les récompenses apparaîtront ici dès que les premières inscriptions seront confirmées.') }}</p>
                <div class="autosur-referral-share justify-content-center">
                    <a
                        href="https://wa.me/?text=Inscris-toi%20sur%20Autos%C3%BBr%20avec%20mon%20code%20{{ $user->referral_code }}%20:%20{{ urlencode(route('client.register', ['ref' => $user->referral_code])) }}"
                        target="_blank"
                        class="btn btn-success"
                    >
                        <i class="bi bi-whatsapp me-1"></i>{{ __('Partager sur WhatsApp') }}
                    </a>
                    <a href="{{ route('client.subscription.show') }}" class="btn btn-outline-primary">
                        {{ __('Voir ma carte d’abonné') }}
                    </a>
                </div>
            </div>
        @endif

        @if($sponsorships->hasPages())
            <div class="p-3 border-top">{{ $sponsorships->links() }}</div>
        @endif
    </div>
@endsection
