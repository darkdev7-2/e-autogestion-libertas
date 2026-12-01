@extends('layouts.client')

@section('header', __('Paiements suivis'))

@section('breadcrumb')
    <x-breadcrumb :items="[['label' => __('Paiements suivis')]]" />
@endsection

@section('content')
    @php
        $paymentCollection = $payments->getCollection()->values();
        $approvedCount = $paymentCollection->where('status', 'approved')->count();
        $pendingCount = $paymentCollection->where('status', 'pending')->count();
        $failedCount = $paymentCollection->where('status', 'failed')->count();
        $visibleAmount = $paymentCollection->sum(fn ($payment): float => (float) $payment->amount);
        $statusLabel = [
            'approved' => __('Approuvé'),
            'pending' => __('En attente'),
            'failed' => __('Échoué'),
            'refunded' => __('Remboursé'),
        ];
    @endphp

    <div class="card autosur-toolbar-card autosur-request-toolbar autosur-client-path-toolbar border-0 shadow-sm mb-4">
        <div class="card-body d-flex flex-column flex-xl-row gap-3 align-items-xl-center justify-content-between">
            <div class="flex-grow-1">
                <p class="text-uppercase small fw-bold text-primary mb-1">{{ __('Paiements partenaire') }}</p>
                <h2 class="h4 fw-bold text-dark mb-2">{{ __('Repérez ce qui a été payé, ce qui attend encore une confirmation et quel dossier cela débloque') }}</h2>
                <p class="text-muted mb-0">{{ __('Cette page rattache les règlements visibles à vos prestations ou aux véhicules qui vous sont confiés.') }}</p>
            </div>

            <div class="autosur-request-toolbar__meta">
                <span class="badge text-bg-light border text-dark">{{ trans_choice(':count transaction visible|:count transactions visibles', $payments->total(), ['count' => $payments->total()]) }}</span>
                <a href="{{ route('partner.requests.index') }}" class="btn btn-outline-primary fw-semibold">{{ __('Voir les prestations') }}</a>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card content-card autosur-request-stat h-100">
                <div class="card-body">
                    <span class="autosur-request-stat__label">{{ __('Approuvés') }}</span>
                    <strong class="autosur-request-stat__value">{{ $approvedCount }}</strong>
                    <span class="autosur-request-stat__copy">{{ __('Les paiements déjà validés sur les dossiers visibles.') }}</span>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card content-card autosur-request-stat h-100">
                <div class="card-body">
                    <span class="autosur-request-stat__label">{{ __('En attente') }}</span>
                    <strong class="autosur-request-stat__value">{{ $pendingCount }}</strong>
                    <span class="autosur-request-stat__copy">{{ __('Les règlements qui n’ont pas encore verrouillé l’étape suivante.') }}</span>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card content-card autosur-request-stat h-100">
                <div class="card-body">
                    <span class="autosur-request-stat__label">{{ __('Échoués') }}</span>
                    <strong class="autosur-request-stat__value">{{ $failedCount }}</strong>
                    <span class="autosur-request-stat__copy">{{ __('Les transactions qui gardent encore un dossier bloqué.') }}</span>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card content-card autosur-request-stat h-100">
                <div class="card-body">
                    <span class="autosur-request-stat__label">{{ __('Montant visible') }}</span>
                    <strong class="autosur-request-stat__value">{{ number_format($visibleAmount, 0, ',', ' ') }}</strong>
                    <span class="autosur-request-stat__copy">{{ __('Le volume cumulé des règlements remontés sur vos dossiers.') }}</span>
                </div>
            </div>
        </div>
    </div>

    <div class="card content-card table-card border-0 shadow-sm overflow-hidden">
        <div class="card-header autosur-section-head bg-white border-bottom-0">
            <div>
                <h5 class="card-title fw-bold">{{ __('Transactions liées à vos dossiers') }}</h5>
                <p class="small mb-0">{{ __('Chaque ligne relie un règlement à son dossier opérationnel ou à son véhicule assigné.') }}</p>
            </div>
            <span class="badge text-bg-light border text-dark autosur-client-path-count">{{ __('Trié du plus récent au plus ancien') }}</span>
        </div>

        @if($payments->isEmpty())
            <div class="autosur-client-path-empty">
                <div class="autosur-client-path-empty__icon">
                    <i class="bi bi-credit-card"></i>
                </div>
                <h3 class="h5 fw-bold text-dark mb-2">{{ __('Aucun paiement visible pour le moment') }}</h3>
                <p class="autosur-client-path-empty__copy mb-0">{{ __('Les règlements liés à vos prestations ou à votre portefeuille de véhicules apparaîtront ici dès qu’ils seront initiés.') }}</p>
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="small text-uppercase text-muted">{{ __('Référence') }}</th>
                            <th class="small text-uppercase text-muted">{{ __('Dossier') }}</th>
                            <th class="small text-uppercase text-muted">{{ __('Client / véhicule') }}</th>
                            <th class="small text-uppercase text-muted">{{ __('Montant') }}</th>
                            <th class="small text-uppercase text-muted">{{ __('Statut') }}</th>
                            <th class="small text-uppercase text-muted text-end">{{ __('Action') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($payments as $payment)
                            @php
                                $serviceRequest = $payment->payable_type === \App\Models\ServiceRequest::class ? $payment->payable : null;
                                $vehicle = $serviceRequest?->vehicle ?? $payment->reminder?->vehicle;
                                $owner = $vehicle?->user ?? $payment->user;
                            @endphp
                            <tr>
                                <td>
                                    <code class="small fw-semibold">{{ $payment->transaction_ref ?? 'PAY-' . $payment->id }}</code>
                                    <div class="small text-muted">{{ ucfirst((string) $payment->gateway) }}</div>
                                </td>
                                <td>
                                    @if($serviceRequest)
                                        <div class="fw-semibold text-dark">{{ $serviceRequest->referenceNumber() }} · {{ ucfirst(str_replace('_', ' ', $serviceRequest->type_prestation)) }}</div>
                                        <div class="small text-muted">{{ __('Prestation liée') }}</div>
                                    @elseif($payment->reminder?->document)
                                        <div class="fw-semibold text-dark">{{ $payment->reminder->document->title ?? ucfirst(str_replace('_', ' ', $payment->reminder->document->type)) }}</div>
                                        <div class="small text-muted">{{ __('Rappel documentaire') }}</div>
                                    @else
                                        <div class="fw-semibold text-dark">{{ $payment->description }}</div>
                                        <div class="small text-muted">{{ __('Paiement rattaché au compte') }}</div>
                                    @endif
                                </td>
                                <td>
                                    <div class="fw-semibold text-dark">{{ $owner?->name ?? __('Client inconnu') }}</div>
                                    <div class="small text-muted">
                                        @if($vehicle?->immatriculation)
                                            <span class="font-monospace">{{ strtoupper($vehicle->immatriculation) }}</span>
                                        @else
                                            —
                                        @endif
                                    </div>
                                </td>
                                <td>
                                    <span class="fw-bold text-dark">{{ number_format((float) $payment->amount, 0, ',', ' ') }}</span>
                                    <span class="small text-muted">{{ $payment->currency }}</span>
                                </td>
                                <td><x-ui.badge :status="$payment->status ?? 'secondary'" :label="$statusLabel[$payment->status] ?? ucfirst((string) $payment->status)" /></td>
                                <td class="text-end">
                                    @if($serviceRequest)
                                        <a href="{{ route('partner.requests.show', $serviceRequest) }}" class="btn btn-sm btn-light border text-primary fw-semibold rounded-pill px-3">
                                            {{ __('Ouvrir le dossier') }}
                                        </a>
                                    @elseif($vehicle)
                                        <a href="{{ route('partner.vehicles.show', $vehicle) }}" class="btn btn-sm btn-light border text-primary fw-semibold rounded-pill px-3">
                                            {{ __('Voir le véhicule') }}
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if($payments->hasPages())
                <div class="p-3 border-top">{{ $payments->links() }}</div>
            @endif
        @endif
    </div>
@endsection
