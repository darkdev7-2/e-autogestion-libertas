@extends('layouts.client')

@section('header', __('Mes Paiements'))

@section('breadcrumb')
    <x-breadcrumb :items="[['label' => __('Mes Paiements')]]" />
@endsection

@section('content')
    @php
        $paymentCollection = $payments->getCollection()->values();
        $statusLabel = [
            'approved' => __('Approuvé'),
            'pending' => __('En attente'),
            'failed' => __('Échoué'),
            'refunded' => __('Remboursé'),
        ];
        $approvedCount = $paymentCollection->where('status', 'approved')->count();
        $pendingCount = $paymentCollection->where('status', 'pending')->count();
        $failedCount = $paymentCollection->where('status', 'failed')->count();
        $actionablePayments = $paymentCollection->whereIn('status', ['pending', 'failed'])->values();
        $visibleAmount = $paymentCollection->sum(fn ($payment): float => (float) $payment->amount);
        $actionableAmount = $actionablePayments->sum(fn ($payment): float => (float) $payment->amount);
    @endphp

    <div class="row g-4 mb-4">
        <div class="col-xl-8">
            <div class="card autosur-priority-card border-0 h-100">
                <div class="card-body p-4 p-lg-5 d-flex flex-column flex-lg-row justify-content-between gap-4">
                    <div class="autosur-priority-copy">
                        <span class="badge rounded-pill text-bg-light text-dark fw-bold mb-3">{{ __('Mes Paiements') }}</span>
                        @if($payments->isEmpty())
                            <h2 class="display-6 fw-bold text-white mb-3">{{ __('Vos paiements apparaîtront ici dès que vous lancez un règlement') }}</h2>
                            <p class="text-white text-opacity-75 mb-0">
                                {{ __('Utilisez cette page pour lancer un paiement, suivre sa confirmation et retrouver l’historique de vos règlements.') }}
                            </p>
                        @elseif($actionablePayments->isNotEmpty())
                            <h2 class="display-6 fw-bold text-white mb-3">
                                {{ trans_choice('{1} 1 paiement attend votre attention|[2,*] :count paiements attendent votre attention', $actionablePayments->count(), ['count' => $actionablePayments->count()]) }}
                            </h2>
                            <p class="text-white text-opacity-75 mb-0">
                                {{ __('Commencez par les paiements en attente ou en échec. Cela débloque les dossiers liés à vos rappels et renouvellements.') }}
                            </p>
                        @else
                            <h2 class="display-6 fw-bold text-white mb-3">{{ __('Vos règlements récents sont sous contrôle') }}</h2>
                            <p class="text-white text-opacity-75 mb-0">
                                {{ __('Gardez ce tableau pour vérifier vos montants, vos passerelles et retrouver rapidement une transaction passée.') }}
                            </p>
                        @endif

                        <div class="d-flex flex-wrap gap-2 mt-4">
                            <a href="{{ route('client.payments.create') }}" class="btn btn-light fw-bold">
                                <i class="bi bi-credit-card me-1"></i>{{ __('Initier un paiement') }}
                            </a>
                            <a href="{{ route('client.reminders.index') }}" class="btn btn-outline-light fw-semibold">{{ __('Voir les rappels') }}</a>
                        </div>
                    </div>

                    <div class="autosur-priority-rail flex-shrink-0">
                        <div class="autosur-priority-rail-item">
                            <span>{{ __('Transactions visibles') }}</span>
                            <strong>{{ $payments->total() }}</strong>
                        </div>
                        <div class="autosur-priority-rail-item">
                            <span>{{ __('En attente') }}</span>
                            <strong>{{ $pendingCount }}</strong>
                        </div>
                        <div class="autosur-priority-rail-item">
                            <span>{{ __('Échoués') }}</span>
                            <strong>{{ $failedCount }}</strong>
                        </div>
                        <div class="autosur-priority-rail-item">
                            <span>{{ __('Montant à revoir') }}</span>
                            <strong>{{ number_format($actionableAmount, 0, ',', ' ') }}</strong>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-4">
            <div class="card content-card h-100">
                <div class="card-body">
                    <p class="text-uppercase small fw-bold text-primary mb-3">{{ __('Vue rapide') }}</p>
                    <dl class="autosur-overview-list mb-0">
                        <div>
                            <dt>{{ __('Approuvés') }}</dt>
                            <dd>{{ $approvedCount }}</dd>
                        </div>
                        <div>
                            <dt>{{ __('En attente') }}</dt>
                            <dd>{{ $pendingCount }}</dd>
                        </div>
                        <div>
                            <dt>{{ __('Échoués') }}</dt>
                            <dd>{{ $failedCount }}</dd>
                        </div>
                        <div>
                            <dt>{{ __('Montant visible') }}</dt>
                            <dd>{{ number_format($visibleAmount, 0, ',', ' ') }}</dd>
                        </div>
                    </dl>
                </div>
            </div>
        </div>
    </div>

    @if($actionablePayments->isNotEmpty())
        <div class="card content-card table-card mb-4">
            <div class="card-header autosur-section-head d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2">
                <div>
                    <h5 class="card-title float-none fw-bold mb-0">{{ __('À traiter maintenant') }}</h5>
                    <p class="small text-muted mb-0">{{ __('Les paiements qui demandent encore une action ou une vérification.') }}</p>
                </div>
                <a href="{{ route('client.reminders.index') }}" class="btn btn-outline-secondary btn-sm fw-semibold">{{ __('Voir les rappels') }}</a>
            </div>
            <div class="list-group list-group-flush autosur-action-list">
                @foreach($actionablePayments->take(4) as $payment)
                    <div class="list-group-item">
                        <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3">
                            <div class="min-w-0">
                                <div class="d-flex align-items-center flex-wrap gap-2 mb-1">
                                    <p class="fw-semibold mb-0">{{ $payment->description }}</p>
                                    <x-ui.badge :status="$payment->status ?? 'secondary'" :label="$statusLabel[$payment->status] ?? ucfirst((string) $payment->status)" />
                                </div>
                                <p class="small text-muted mb-1">
                                    {{ number_format((float) $payment->amount, 0, ',', ' ') }} {{ $payment->currency }}
                                    · {{ ucfirst((string) $payment->gateway) }}
                                </p>
                                @if($payment->reminder?->document)
                                    <p class="small text-muted mb-0">
                                        {{ $payment->reminder->document->title ?? ucfirst(str_replace('_', ' ', $payment->reminder->document->type)) }}
                                        @if($payment->reminder?->vehicle?->immatriculation)
                                            · <span class="font-monospace">{{ strtoupper($payment->reminder->vehicle->immatriculation) }}</span>
                                        @endif
                                    </p>
                                @endif
                            </div>
                            <div class="d-flex flex-wrap gap-2">
                                <a href="{{ route('client.payments.show', $payment) }}" class="btn btn-primary btn-sm fw-bold">{{ __('Voir le détail') }}</a>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <div class="card content-card table-card">
        <div class="card-header autosur-section-head d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2">
            <div>
                <h5 class="card-title float-none fw-bold mb-0">{{ __('Historique détaillé') }}</h5>
                <p class="small text-muted mb-0">{{ __('Retrouvez vos transactions, leurs montants et leur état de confirmation.') }}</p>
            </div>
            <span class="badge text-bg-light text-dark border">{{ __('Trié du plus récent au plus ancien') }}</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="small text-uppercase text-muted">{{ __('Référence') }}</th>
                        <th class="small text-uppercase text-muted">{{ __('Description') }}</th>
                        <th class="small text-uppercase text-muted">{{ __('Passerelle') }}</th>
                        <th class="small text-uppercase text-muted">{{ __('Montant') }}</th>
                        <th class="small text-uppercase text-muted">{{ __('Statut') }}</th>
                        <th class="small text-uppercase text-muted">{{ __('Date') }}</th>
                        <th class="small text-uppercase text-muted text-end">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($payments as $payment)
                        <tr>
                            <td>
                                <code class="small fw-semibold">{{ $payment->transaction_ref ?? 'PAY-' . $payment->id }}</code>
                                @if($payment->gateway_transaction_id)
                                    <p class="small text-muted mb-0">{{ $payment->gateway_transaction_id }}</p>
                                @endif
                            </td>
                            <td>
                                <p class="small fw-semibold mb-0">{{ $payment->description }}</p>
                                @if($payment->reminder?->document)
                                    <p class="small text-muted mb-0">{{ $payment->reminder->document->title ?? ucfirst(str_replace('_', ' ', $payment->reminder->document->type)) }}</p>
                                @endif
                            </td>
                            <td class="small text-muted">{{ ucfirst((string) $payment->gateway) }}</td>
                            <td>
                                <span class="fw-bold">{{ number_format((float) $payment->amount, 0, ',', ' ') }}</span>
                                <span class="small text-muted ms-1">{{ $payment->currency }}</span>
                            </td>
                            <td>
                                <x-ui.badge :status="$payment->status ?? 'secondary'" :label="$statusLabel[$payment->status] ?? ucfirst((string) $payment->status)" />
                            </td>
                            <td class="small text-muted">{{ $payment->created_at->timezone('Africa/Porto-Novo')->format('d/m/Y H:i') }}</td>
                            <td class="text-end">
                                <a href="{{ route('client.payments.show', $payment) }}" class="btn btn-link btn-sm fw-bold text-primary p-0">{{ __('Voir le détail') }} →</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-5">
                                <x-ui.empty-state
                                    :title="__('Aucun paiement enregistré.')"
                                    :description="__('Lancez un premier paiement pour retrouver ensuite son suivi complet ici.')"
                                    icon="bi-credit-card"
                                />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($payments->hasPages())
            <div class="p-3 border-top">{{ $payments->links() }}</div>
        @endif
    </div>
@endsection
