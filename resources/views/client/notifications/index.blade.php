@extends('layouts.client')

@section('header', __('Mes notifications'))

@section('breadcrumb')
    <x-breadcrumb :items="[['label' => __('Notifications')]]" />
@endsection

@section('content')
    @php
        $logItems = collect($logs->items());
        $successCount = $logItems->where('statut_envoi', 'sent')->count() + $logItems->where('statut_envoi', 'success')->count();
        $emailCount = $logItems->where('canal', 'email')->count();
        $smsCount = $logItems->where('canal', 'sms')->count();
    @endphp

    <div class="card autosur-toolbar-card border-0 shadow-sm mb-4">
        <div class="card-body d-flex flex-wrap align-items-center gap-3">
            <div class="flex-grow-1">
                <p class="text-uppercase small fw-bold text-primary mb-1">{{ __('Journal de notifications') }}</p>
                <h5 class="fw-bold text-dark mb-1">{{ __('Retrouvez les rappels envoyés sur votre compte') }}</h5>
                <p class="text-muted mb-0">{{ __('Email, SMS et futurs canaux sont centralisés ici pour garder une trace claire de vos alertes.') }}</p>
            </div>
            <div class="ms-auto flex-shrink-0">
                <a href="{{ route('notification-preferences.edit') }}" class="btn btn-outline-secondary fw-bold">
                    <i class="bi bi-sliders me-1"></i>{{ __('Préférences notifications') }}
                </a>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3">
            <div class="small-box text-bg-primary autosur-small-box h-100">
                <div class="inner">
                    <h3>{{ $logs->total() }}</h3>
                    <p>{{ __('Notifications listées') }}</p>
                </div>
                <div class="small-box-icon"><i class="bi bi-bell"></i></div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="info-box autosur-info-box h-100">
                <span class="info-box-icon text-bg-success shadow-sm">
                    <i class="bi bi-check2-circle"></i>
                </span>
                <div class="info-box-content">
                    <span class="info-box-text">{{ __('Envois réussis') }}</span>
                    <span class="info-box-number">{{ $successCount }}</span>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="info-box autosur-info-box h-100">
                <span class="info-box-icon text-bg-dark shadow-sm">
                    <i class="bi bi-envelope"></i>
                </span>
                <div class="info-box-content">
                    <span class="info-box-text">{{ __('Emails') }}</span>
                    <span class="info-box-number">{{ $emailCount }}</span>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="info-box autosur-info-box h-100">
                <span class="info-box-icon text-bg-warning shadow-sm">
                    <i class="bi bi-phone"></i>
                </span>
                <div class="info-box-content">
                    <span class="info-box-text">{{ __('SMS') }}</span>
                    <span class="info-box-number">{{ $smsCount }}</span>
                </div>
            </div>
        </div>
    </div>

    <div class="card content-card table-card">
        <div class="card-header autosur-section-head d-flex align-items-center justify-content-between">
            <h5 class="card-title mb-0 fw-bold">{{ __('Mes notifications reçues') }}</h5>
            <span class="badge text-bg-light text-dark border">{{ __('Historique récent') }}</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="small text-uppercase text-muted">{{ __('Date') }}</th>
                        <th class="small text-uppercase text-muted">{{ __('Document') }}</th>
                        <th class="small text-uppercase text-muted">{{ __('Type de rappel') }}</th>
                        <th class="small text-uppercase text-muted">{{ __('Canal') }}</th>
                        <th class="small text-uppercase text-muted">{{ __('Statut') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($logs as $log)
                        @php
                            $rawType = str_replace('document_expiry_', '', $log->type_notification);
                            if ($rawType === 'j0') $displayType = __('J-0 (Jour J)');
                            elseif ($rawType === 'j30') $displayType = 'J-30';
                            elseif ($rawType === 'j7') $displayType = 'J-7';
                            elseif ($rawType === 'j3') $displayType = 'J+3';
                            else $displayType = strtoupper($rawType);
                            $badgeType = ($displayType === __('J-0 (Jour J)')) ? 'danger' : 'info';
                            $sendStatus = strtolower((string) ($log->statut_envoi ?? 'success'));
                            $sendStatusLabel = match ($sendStatus) {
                                'sent' => __('Envoyé'),
                                'success' => __('Succès'),
                                'queued' => __('En file'),
                                'pending' => __('En attente'),
                                'failed' => __('Échoué'),
                                default => \Illuminate\Support\Str::headline($sendStatus),
                            };
                        @endphp
                        <tr>
                            <td class="small text-muted">{{ \Carbon\Carbon::parse($log->created_at)->format('d/m/Y H:i') }}</td>
                            <td class="small fw-semibold">{{ $log->document ? __(ucwords(str_replace('_', ' ', $log->document->type))) : __('Autre') }}</td>
                            <td>
                                <x-ui.badge :status="$badgeType" :label="$displayType" />
                            </td>
                            <td class="small text-muted">
                                @if($log->canal === 'email')
                                    <i class="bi bi-envelope me-1"></i>{{ __('Email') }}
                                @elseif($log->canal === 'sms')
                                    <i class="bi bi-phone me-1"></i>{{ __('SMS') }}
                                @else
                                    {{ ucfirst($log->canal) }}
                                @endif
                            </td>
                            <td>
                                <x-ui.badge :status="$sendStatus" :label="$sendStatusLabel" />
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-5">
                                <x-ui.empty-state :title="__('Aucun rappel reçu pour le moment.')" icon="bi-bell" />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($logs->hasPages())
            <div class="p-3 border-top">{{ $logs->links() }}</div>
        @endif
    </div>
@endsection
