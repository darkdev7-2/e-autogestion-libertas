@extends('layouts.admin')

@section('title', __('Gestion des Parrainages'))
@section('header', __('Programmes de parrainage'))

@push('styles')
    <style>
        .autosur-referrals-toolbar .card-body {
            padding: 1.35rem 1.4rem;
        }

        .autosur-referrals-toolbar__meta {
            display: flex;
            flex-wrap: wrap;
            gap: 0.65rem;
            align-items: center;
        }

        .autosur-referrals-toolbar__meta .badge {
            border-radius: 999px;
            font-size: 0.78rem;
            font-weight: 700;
            padding: 0.45rem 0.8rem;
        }

        .autosur-referrals-filters {
            border: 1px solid var(--autosur-line);
            border-radius: 1rem;
            background: linear-gradient(180deg, rgba(238, 242, 255, 0.78), rgba(255, 255, 255, 0.96));
            padding: 1rem;
        }

        .autosur-referrals-filters .form-label {
            color: var(--autosur-muted);
            font-size: 0.72rem;
            font-weight: 700;
            letter-spacing: 0.08em;
            margin-bottom: 0.35rem;
            text-transform: uppercase;
        }

        .autosur-referrals-filters .form-control,
        .autosur-referrals-filters .form-select {
            min-height: 2.75rem;
        }

        .autosur-referrals-table {
            margin-bottom: 0;
        }

        .autosur-referrals-table th {
            border-bottom: 1px solid #edf2fb;
            color: var(--autosur-ink);
            font-size: 0.8rem;
            font-weight: 800;
            letter-spacing: 0.06em;
            padding: 1rem 1.1rem;
            text-transform: uppercase;
            white-space: nowrap;
        }

        .autosur-referrals-table td {
            border-color: #edf2fb;
            color: var(--autosur-ink-soft);
            padding: 1rem 1.1rem;
            vertical-align: top;
        }

        .autosur-referrals-code {
            background: rgba(47, 85, 212, 0.1);
            border-radius: 999px;
            color: var(--autosur-primary);
            display: inline-flex;
            font-size: 0.78rem;
            font-weight: 700;
            padding: 0.32rem 0.7rem;
        }

        .autosur-referrals-reward-list {
            display: grid;
            gap: 0.35rem;
        }

        .autosur-referrals-reward-item {
            background: rgba(238, 242, 255, 0.82);
            border-radius: 0.8rem;
            color: var(--autosur-ink-soft);
            font-size: 0.88rem;
            line-height: 1.4;
            padding: 0.55rem 0.7rem;
        }

        .autosur-referrals-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 0.35rem;
        }

        .autosur-referrals-actions .btn {
            border-radius: 999px;
            font-weight: 700;
            min-width: 2.2rem;
        }

        .autosur-referrals-empty {
            align-items: center;
            display: flex;
            flex-direction: column;
            justify-content: center;
            min-height: 18rem;
            padding: 2rem 1.5rem;
            text-align: center;
        }

        .autosur-referrals-empty__icon {
            align-items: center;
            background: rgba(47, 85, 212, 0.08);
            border-radius: 1rem;
            color: var(--autosur-primary);
            display: inline-flex;
            font-size: 1.45rem;
            height: 3.25rem;
            justify-content: center;
            margin-bottom: 1rem;
            width: 3.25rem;
        }

        .autosur-referrals-empty__copy {
            color: var(--autosur-muted);
            margin: 0 auto;
            max-width: 36rem;
        }

        @media (max-width: 991.98px) {
            .autosur-referrals-toolbar .card-body {
                padding: 1.15rem;
            }

            .autosur-referrals-table th,
            .autosur-referrals-table td {
                padding: 0.85rem 0.9rem;
            }
        }
    </style>
@endpush

@section('content')
    @php
        $activeFilterCount = collect([
            request('search'),
            request('status'),
            request('date_from'),
            request('date_to'),
        ])->filter(fn ($value) => filled($value))->count();
    @endphp

    <div class="row">
        <div class="col-12">
            <div class="card autosur-toolbar-card border-0 shadow-sm autosur-referrals-toolbar mb-4">
                <div class="card-body d-flex flex-column flex-xl-row gap-3 align-items-xl-center justify-content-between">
                    <div class="flex-grow-1">
                        <p class="text-uppercase small fw-bold text-primary mb-1">{{ __('Parrainages') }}</p>
                        <h2 class="h4 fw-bold text-dark mb-2">{{ __('Liste des Invitations') }}</h2>
                        <p class="text-muted mb-0">{{ __('Cette vue sert à confirmer les parrainages, comprendre ce qui a été attribué et retrouver rapidement les cas à traiter.') }}</p>
                    </div>

                    <div class="autosur-referrals-toolbar__meta">
                        <span class="badge text-bg-light border text-dark">{{ trans_choice(':count invitation|:count invitations', $sponsorships->total(), ['count' => $sponsorships->total()]) }}</span>
                        @if($activeFilterCount > 0)
                            <span class="badge text-bg-primary">{{ trans_choice(':count filtre actif|:count filtres actifs', $activeFilterCount, ['count' => $activeFilterCount]) }}</span>
                        @endif
                        <a href="{{ route('admin.subscriptions.index') }}" class="btn btn-outline-primary fw-semibold">
                            <i class="fas fa-id-card-alt me-1"></i>{{ __('Voir les abonnements') }}
                        </a>
                    </div>
                </div>
            </div>

            <div class="card content-card border-0">
                <div class="card-body p-4 pb-3">
                    <form action="{{ route('admin.referrals.index') }}" method="GET" class="autosur-referrals-filters">
                        <div class="row g-3 align-items-end">
                            <div class="col-xl-4 col-lg-6">
                                <label for="search" class="form-label">{{ __('Recherche') }}</label>
                                <input
                                    id="search"
                                    type="text"
                                    name="search"
                                    class="form-control"
                                    placeholder="{{ __('Parrain, filleul ou code de parrainage') }}"
                                    value="{{ request('search') }}"
                                >
                            </div>

                            <div class="col-xl-2 col-md-4">
                                <label for="date_from" class="form-label">{{ __('Du') }}</label>
                                <input
                                    id="date_from"
                                    type="date"
                                    name="date_from"
                                    class="form-control"
                                    value="{{ request('date_from') }}"
                                >
                            </div>

                            <div class="col-xl-2 col-md-4">
                                <label for="date_to" class="form-label">{{ __('Au') }}</label>
                                <input
                                    id="date_to"
                                    type="date"
                                    name="date_to"
                                    class="form-control"
                                    value="{{ request('date_to') }}"
                                >
                            </div>

                            <div class="col-xl-2 col-md-4">
                                <label for="status" class="form-label">{{ __('Statut') }}</label>
                                <select id="status" name="status" class="form-select">
                                    <option value="">{{ __('Tous statuts') }}</option>
                                    <option value="pending" @selected(request('status') === 'pending')>{{ __('En attente') }}</option>
                                    <option value="validated" @selected(request('status') === 'validated')>{{ __('Validé') }}</option>
                                    <option value="rejected" @selected(request('status') === 'rejected')>{{ __('Rejeté') }}</option>
                                </select>
                            </div>

                            <div class="col-xl-2 d-flex flex-wrap gap-2">
                                <button type="submit" class="btn btn-primary fw-semibold flex-grow-1">
                                    <i class="fas fa-search me-1"></i>{{ __('Filtrer') }}
                                </button>
                                <a href="{{ route('admin.referrals.index') }}" class="btn btn-outline-secondary fw-semibold flex-grow-1">
                                    {{ __('Réinitialiser') }}
                                </a>
                            </div>
                        </div>
                    </form>
                </div>

                @if($sponsorships->count() > 0)
                    <div class="table-responsive">
                        <table class="table table-hover align-middle autosur-referrals-table">
                            <thead>
                                <tr>
                                    <th>{{ __('Date') }}</th>
                                    <th>{{ __('Parrain') }}</th>
                                    <th>{{ __('Filleul') }}</th>
                                    <th>{{ __('Code utilisé') }}</th>
                                    <th>{{ __('Statut') }}</th>
                                    <th>{{ __('Récompense') }}</th>
                                    <th>{{ __('Actions') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($sponsorships as $sponsorship)
                                    <tr>
                                        <td>
                                            <div class="fw-semibold text-dark">{{ $sponsorship->created_at->format('d/m/Y') }}</div>
                                            <div class="small text-muted">{{ $sponsorship->created_at->format('H:i') }}</div>
                                        </td>
                                        <td>
                                            <div class="fw-semibold text-dark">{{ $sponsorship->parrain->name ?? __('N/A') }}</div>
                                            <div class="small text-muted">{{ $sponsorship->parrain->email ?? '' }}</div>
                                        </td>
                                        <td>
                                            <div class="fw-semibold text-dark">{{ $sponsorship->filleul->name ?? __('N/A') }}</div>
                                            <div class="small text-muted">{{ $sponsorship->filleul->email ?? '' }}</div>
                                        </td>
                                        <td>
                                            <span class="autosur-referrals-code">{{ $sponsorship->code_parrainage }}</span>
                                        </td>
                                        <td>
                                            @if($sponsorship->statut === 'validated')
                                                <span class="badge text-bg-success">{{ __('Validé') }}</span>
                                            @elseif($sponsorship->statut === 'pending')
                                                <span class="badge text-bg-warning">{{ __('En attente') }}</span>
                                            @else
                                                <span class="badge text-bg-danger">{{ __('Rejeté') }}</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if($sponsorship->reward_awarded && !empty($sponsorship->reward_snapshot['rewards']))
                                                <div class="autosur-referrals-reward-list">
                                                    @foreach($sponsorship->reward_snapshot['rewards'] as $reward)
                                                        <div class="autosur-referrals-reward-item">{{ $reward['label'] ?? '—' }}</div>
                                                    @endforeach
                                                </div>
                                            @elseif($sponsorship->reward_awarded)
                                                <span class="badge text-bg-success">{{ __('Attribuée') }}</span>
                                            @else
                                                <span class="text-muted">—</span>
                                            @endif
                                        </td>
                                        <td>
                                            <div class="autosur-referrals-actions">
                                                @if($sponsorship->statut === 'pending')
                                                    <form action="{{ route('admin.referrals.validate', $sponsorship->id) }}" method="POST" class="d-inline">
                                                        @csrf
                                                        @method('PATCH')
                                                        <button type="submit" class="btn btn-success btn-sm" title="{{ __('Valider et attribuer la récompense') }}">
                                                            <i class="fas fa-check"></i>
                                                        </button>
                                                    </form>

                                                    <form action="{{ route('admin.referrals.reject', $sponsorship->id) }}" method="POST" class="d-inline">
                                                        @csrf
                                                        @method('PATCH')
                                                        <button
                                                            type="submit"
                                                            class="btn btn-outline-danger btn-sm"
                                                            title="{{ __('Rejeter') }}"
                                                            onclick="return confirm('{{ __('Confirmer le rejet ?') }}')"
                                                        >
                                                            <i class="fas fa-times"></i>
                                                        </button>
                                                    </form>
                                                @endif

                                                <form action="{{ route('admin.referrals.destroy', $sponsorship->id) }}" method="POST" class="d-inline">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button
                                                        type="submit"
                                                        class="btn btn-outline-dark btn-sm"
                                                        title="{{ __('Supprimer définitivement ce parrainage') }}"
                                                        onclick="return confirm('{{ __('Supprimer définitivement ce parrainage ?') }}')"
                                                    >
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="card-footer bg-white border-top-0 pt-3">
                        {{ $sponsorships->links() }}
                    </div>
                @else
                    <div class="autosur-referrals-empty">
                        <span class="autosur-referrals-empty__icon">
                            <i class="fas fa-user-plus"></i>
                        </span>

                        <h3 class="h4 fw-bold text-dark mb-2">
                            {{ $activeFilterCount > 0 ? __('Aucun résultat pour ces filtres') : __('Aucun parrainage enregistré pour le moment') }}
                        </h3>

                        <p class="autosur-referrals-empty__copy mb-4">
                            {{ $activeFilterCount > 0
                                ? __('Ajustez vos filtres pour élargir la recherche ou réinitialisez-les pour revoir toutes les invitations.')
                                : __('Les invitations validées, rejetées ou encore en attente apparaîtront ici dès que les premiers codes de parrainage seront utilisés.') }}
                        </p>

                        <div class="d-flex flex-wrap justify-content-center gap-2">
                            @if($activeFilterCount > 0)
                                <a href="{{ route('admin.referrals.index') }}" class="btn btn-primary fw-semibold">
                                    {{ __('Voir toutes les invitations') }}
                                </a>
                            @endif

                            <a href="{{ route('admin.subscriptions.index') }}" class="btn btn-outline-primary fw-semibold">
                                {{ __('Configurer les récompenses') }}
                            </a>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
