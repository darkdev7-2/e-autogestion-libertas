@extends('layouts.client')

@section('header', __('Paiement') . ' · ' . ($payment->transaction_ref ?? 'PAY-' . $payment->id))

@section('breadcrumb')
    <x-breadcrumb :items="[
        ['label' => __('Mes paiements'), 'url' => route('client.payments.index')],
        ['label' => $payment->transaction_ref ?? 'PAY-' . $payment->id],
    ]" />
@endsection

@section('content')
    @php
        $statusLabel = ['approved' => __('Approuvé'), 'pending' => __('En attente'), 'failed' => __('Échoué'), 'refunded' => __('Remboursé')];
        $linkedReminderLabel = $payment->reminder
            ? ucfirst(str_replace('_', ' ', $payment->reminder->type))
            : __('Aucun rappel');
    @endphp

    <div class="card autosur-toolbar-card border-0 shadow-sm mb-4">
        <div class="card-body d-flex flex-wrap align-items-center gap-3">
            <div class="flex-grow-1">
                <p class="text-uppercase small fw-bold text-primary mb-1">{{ __('Détail paiement') }}</p>
                <h5 class="fw-bold text-dark mb-1">{{ __('Paiement') }} <code class="text-muted fw-normal">{{ $payment->transaction_ref ?? 'PAY-' . $payment->id }}</code></h5>
                <p class="text-muted mb-0">{{ __('Consultez le statut, la passerelle et le rappel lié à cette transaction.') }}</p>
            </div>
            <div class="ms-auto flex-shrink-0">
                <x-ui.badge :status="$payment->status ?? 'secondary'" :label="$statusLabel[$payment->status] ?? ucfirst($payment->status)" class="fs-6 px-3 py-2" />
            </div>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="info-box autosur-info-box h-100">
                <span class="info-box-icon text-bg-primary shadow-sm">
                    <i class="bi bi-currency-exchange"></i>
                </span>
                <div class="info-box-content">
                    <span class="info-box-text">{{ __('Montant') }}</span>
                    <span class="info-box-number">{{ number_format((float) $payment->amount, 0, ',', ' ') }} <small>{{ $payment->currency }}</small></span>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="info-box autosur-info-box h-100">
                <span class="info-box-icon text-bg-dark shadow-sm">
                    <i class="bi bi-shield-check"></i>
                </span>
                <div class="info-box-content">
                    <span class="info-box-text">{{ __('Passerelle') }}</span>
                    <span class="info-box-number">{{ ucfirst($payment->gateway) }}</span>
                    <span class="text-muted small">{{ $payment->gateway_transaction_id ?: __('En attente d’identifiant') }}</span>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="info-box autosur-info-box h-100">
                <span class="info-box-icon text-bg-warning shadow-sm">
                    <i class="bi bi-bell"></i>
                </span>
                <div class="info-box-content">
                    <span class="info-box-text">{{ __('Rappel lié') }}</span>
                    <span class="info-box-number fs-6">{{ $linkedReminderLabel }}</span>
                    <span class="text-muted small">{{ $payment->reminder?->due_date?->format('d/m/Y') ?? __('Aucune échéance liée') }}</span>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">

        {{-- Résumé de la transaction --}}
        <div class="col-md-6">
            <div class="card content-card h-100">
                <div class="card-header">
                    <h6 class="card-title mb-0 fw-bold text-uppercase small text-muted">{{ __('Résumé de la transaction') }}</h6>
                </div>
                <div class="card-body p-0">
                    <dl class="mb-0">
                        <div class="d-flex justify-content-between align-items-baseline px-4 py-2 border-bottom">
                            <dt class="small text-muted fw-normal mb-0">{{ __('Référence') }}</dt>
                            <dd class="small font-monospace fw-bold mb-0 text-truncate ms-3">{{ $payment->transaction_ref ?? 'PAY-' . $payment->id }}</dd>
                        </div>
                        @if($payment->gateway_transaction_id)
                            <div class="d-flex justify-content-between align-items-baseline px-4 py-2 border-bottom">
                                <dt class="small text-muted fw-normal mb-0">{{ __('ID passerelle') }}</dt>
                                <dd class="small font-monospace text-muted mb-0 text-truncate ms-3">{{ $payment->gateway_transaction_id }}</dd>
                            </div>
                        @endif
                        <div class="d-flex justify-content-between align-items-baseline px-4 py-2 border-bottom">
                            <dt class="small text-muted fw-normal mb-0">{{ __('Passerelle') }}</dt>
                            <dd class="small fw-semibold mb-0">{{ ucfirst($payment->gateway) }}</dd>
                        </div>
                        <div class="d-flex justify-content-between align-items-baseline px-4 py-2 border-bottom">
                            <dt class="small text-muted fw-normal mb-0">{{ __('Montant') }}</dt>
                            <dd class="mb-0">
                                <span class="fw-bold">{{ number_format((float) $payment->amount, 0, ',', ' ') }}</span>
                                <span class="small text-muted ms-1">{{ $payment->currency }}</span>
                            </dd>
                        </div>
                        @if($payment->description)
                            <div class="d-flex justify-content-between align-items-start px-4 py-2 border-bottom">
                                <dt class="small text-muted fw-normal mb-0 flex-shrink-0">{{ __('Description') }}</dt>
                                <dd class="small fw-semibold mb-0 ms-3 text-end">{{ $payment->description }}</dd>
                            </div>
                        @endif
                        <div class="d-flex justify-content-between align-items-baseline px-4 py-2 border-bottom">
                            <dt class="small text-muted fw-normal mb-0">{{ __('Créé le') }}</dt>
                            <dd class="small text-muted mb-0">{{ $payment->created_at->format('d/m/Y H:i') }}</dd>
                        </div>
                        <div class="d-flex justify-content-between align-items-baseline px-4 py-2 {{ $payment->refunded_at ? 'border-bottom' : '' }}">
                            <dt class="small text-muted fw-normal mb-0">{{ __('Payé le') }}</dt>
                            <dd class="small text-muted mb-0">{{ $payment->paid_at?->format('d/m/Y H:i') ?? __('—') }}</dd>
                        </div>
                        @if($payment->refunded_at)
                            <div class="d-flex justify-content-between align-items-baseline px-4 py-2">
                                <dt class="small text-muted fw-normal mb-0">{{ __('Remboursé le') }}</dt>
                                <dd class="small text-muted mb-0">{{ $payment->refunded_at->format('d/m/Y H:i') }}</dd>
                            </div>
                        @endif
                    </dl>
                </div>
            </div>
        </div>

        {{-- Rappel associé --}}
        <div class="col-md-6">
            <div class="card content-card h-100">
                <div class="card-header">
                    <h6 class="card-title mb-0 fw-bold text-uppercase small text-muted">{{ __('Rappel associé') }}</h6>
                </div>
                @if($payment->reminder)
                    <div class="card-body p-0">
                        <dl class="mb-0">
                            <div class="d-flex justify-content-between align-items-baseline px-4 py-2 border-bottom">
                                <dt class="small text-muted fw-normal mb-0">{{ __('Type') }}</dt>
                                <dd class="small fw-semibold mb-0">{{ ucfirst(str_replace('_', ' ', $payment->reminder->type)) }}</dd>
                            </div>
                            <div class="d-flex justify-content-between align-items-baseline px-4 py-2 border-bottom">
                                <dt class="small text-muted fw-normal mb-0">{{ __('Échéance') }}</dt>
                                <dd class="small fw-semibold mb-0">{{ $payment->reminder->due_date->format('d/m/Y') }}</dd>
                            </div>
                            <div class="d-flex justify-content-between align-items-baseline px-4 py-2 border-bottom">
                                <dt class="small text-muted fw-normal mb-0">{{ __('Véhicule') }}</dt>
                                <dd class="small font-monospace fw-bold mb-0">{{ strtoupper($payment->reminder->vehicle?->immatriculation ?? __('—')) }}</dd>
                            </div>
                            <div class="d-flex justify-content-between align-items-start px-4 py-2">
                                <dt class="small text-muted fw-normal mb-0 flex-shrink-0">{{ __('Document') }}</dt>
                                <dd class="small fw-semibold mb-0 ms-3 text-end">
                                    {{ $payment->reminder->document?->title ?? ucfirst(str_replace('_', ' ', $payment->reminder->document?->type ?? $payment->reminder->type)) }}
                                </dd>
                            </div>
                        </dl>
                    </div>
                @else
                    <div class="card-body d-flex align-items-center justify-content-center py-5">
                        <p class="small text-muted mb-0">{{ __('Aucun rappel associé à ce paiement.') }}</p>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <div class="card content-card mt-4">
        <div class="card-body d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
            <p class="text-muted mb-0">{{ __('Besoin de retrouver un autre règlement ou de lancer un nouveau paiement ?') }}</p>
            <div class="d-flex gap-2">
                <a href="{{ route('client.payments.index') }}" class="btn btn-outline-secondary fw-semibold">
                    <i class="bi bi-arrow-left me-1"></i>{{ __('Retour à mes paiements') }}
                </a>
                <a href="{{ route('client.payments.create') }}" class="btn btn-primary fw-semibold">
                    <i class="bi bi-plus-lg me-1"></i>{{ __('Nouveau paiement') }}
                </a>
            </div>
        </div>
    </div>
@endsection
