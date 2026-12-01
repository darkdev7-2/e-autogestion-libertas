@extends('layouts.client')

@section('header', __('Mes rappels'))

@section('breadcrumb')
    <x-breadcrumb :items="[['label' => __('Mes rappels')]]" />
@endsection

@section('content')
    @php
        $humanizeKey = static fn (?string $value): ?string => $value
            ? \Illuminate\Support\Str::of($value)->replace('_', ' ')->title()->toString()
            : null;

        $typeLabels = [
            'expiry_warning_30d' => __('30 jours avant expiration'),
            'expiry_warning_7d'  => __('7 jours avant expiration'),
            'expiry_warning_1d'  => __('1 jour avant expiration'),
            'expiry_today'       => __('Jour d\'expiration'),
            'expiry_overdue_3d'  => __('3 jours après expiration'),
        ];

        $statusLabels = [
            'pending' => __('En attente'),
            'sent' => __('Envoyé'),
            'failed' => __('Échoué'),
            'cancelled' => __('Annulé'),
            'queued' => __('En file'),
        ];

        $visibleReminders = $reminders->getCollection()->values();
        $actionableReminders = $visibleReminders
            ->filter(function ($reminder): bool {
                $status = $reminder->status ?? 'pending';
                $dueDate = $reminder->due_date;

                if ($dueDate === null) {
                    return in_array($status, ['pending', 'failed', 'queued'], true);
                }

                return $dueDate->isPast() || $dueDate->isToday() || in_array($status, ['failed', 'queued'], true);
            })
            ->values();
    @endphp

    <div class="row g-4 mb-4">
        <div class="col-xl-8">
            <div class="card autosur-priority-card border-0 h-100">
                <div class="card-body p-4 p-lg-5 d-flex flex-column flex-lg-row justify-content-between gap-4">
                    <div class="autosur-priority-copy">
                        <span class="badge rounded-pill text-bg-light text-dark fw-bold mb-3">{{ __('Mes rappels') }}</span>
                        @if($reminders->isEmpty())
                            <h2 class="display-6 fw-bold text-white mb-3">{{ __('Vos rappels apparaîtront dès que vos documents seront planifiés') }}</h2>
                            <p class="text-white text-opacity-75 mb-0">
                                {{ __('Ajoutez ou complétez vos documents pour faire apparaître les prochaines alertes utiles dans cet espace.') }}
                            </p>
                        @elseif($summary['overdue'] > 0 || $summary['due_today'] > 0)
                            <h2 class="display-6 fw-bold text-white mb-3">
                                {{ trans_choice('{1} 1 rappel demande une action immédiate|[2,*] :count rappels demandent une action immédiate', $summary['overdue'] + $summary['due_today'], ['count' => $summary['overdue'] + $summary['due_today']]) }}
                            </h2>
                            <p class="text-white text-opacity-75 mb-0">
                                {{ __('Commencez par les rappels échus ou à traiter aujourd’hui. Ils vous montrent les dossiers à régler avant le reste.') }}
                            </p>
                        @else
                            <h2 class="display-6 fw-bold text-white mb-3">{{ __('Vos prochaines alertes sont sous contrôle') }}</h2>
                            <p class="text-white text-opacity-75 mb-0">
                                {{ __('Utilisez cette page pour vérifier les prochaines fenêtres de rappel et ouvrir rapidement le bon document ou le bon paiement.') }}
                            </p>
                        @endif

                        <div class="d-flex flex-wrap gap-2 mt-4">
                            <a href="{{ route('documents.index') }}" class="btn btn-light fw-bold">{{ __('Voir mes documents') }}</a>
                            <a href="{{ route('client.payments.index') }}" class="btn btn-outline-light fw-semibold">{{ __('Voir mes paiements') }}</a>
                        </div>
                    </div>

                    <div class="autosur-priority-rail flex-shrink-0">
                        <div class="autosur-priority-rail-item">
                            <span>{{ __('Total rappels') }}</span>
                            <strong>{{ $summary['total'] }}</strong>
                        </div>
                        <div class="autosur-priority-rail-item">
                            <span>{{ __('En attente') }}</span>
                            <strong>{{ $summary['pending'] }}</strong>
                        </div>
                        <div class="autosur-priority-rail-item">
                            <span>{{ __('Échus aujourd\'hui') }}</span>
                            <strong>{{ $summary['due_today'] }}</strong>
                        </div>
                        <div class="autosur-priority-rail-item">
                            <span>{{ __('En retard') }}</span>
                            <strong>{{ $summary['overdue'] }}</strong>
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
                            <dt>{{ __('Total rappels') }}</dt>
                            <dd>{{ $summary['total'] }}</dd>
                        </div>
                        <div>
                            <dt>{{ __('En attente') }}</dt>
                            <dd>{{ $summary['pending'] }}</dd>
                        </div>
                        <div>
                            <dt>{{ __('Échus aujourd\'hui') }}</dt>
                            <dd>{{ $summary['due_today'] }}</dd>
                        </div>
                        <div>
                            <dt>{{ __('En retard') }}</dt>
                            <dd>{{ $summary['overdue'] }}</dd>
                        </div>
                    </dl>
                </div>
            </div>
        </div>
    </div>

    @if($actionableReminders->isNotEmpty())
        <div class="card content-card table-card mb-4">
            <div class="card-header autosur-section-head d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2">
                <div>
                    <h5 class="card-title float-none fw-bold mb-0">{{ __('À traiter maintenant') }}</h5>
                    <p class="small text-muted mb-0">{{ __('Les rappels les plus utiles pour décider quoi faire tout de suite.') }}</p>
                </div>
                <a href="{{ route('client.payments.index') }}" class="btn btn-outline-secondary btn-sm fw-semibold">{{ __('Voir mes paiements') }}</a>
            </div>
            <div class="list-group list-group-flush autosur-action-list">
                @foreach($actionableReminders->take(4) as $reminder)
                    @php
                        $document = $reminder->document;
                        $status = $reminder->status ?? 'pending';
                    @endphp
                    <div class="list-group-item">
                        <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3">
                            <div class="min-w-0">
                                <div class="d-flex align-items-center flex-wrap gap-2 mb-1">
                                    <p class="fw-semibold mb-0">{{ $typeLabels[$reminder->type] ?? ($humanizeKey($reminder->type) ?? '—') }}</p>
                                    <x-ui.badge :status="$status" :label="$statusLabels[$status] ?? ($humanizeKey($status) ?? '—')" />
                                </div>
                                <p class="small text-muted mb-1">
                                    @if($reminder->vehicle?->immatriculation)
                                        <span class="font-monospace">{{ strtoupper($reminder->vehicle->immatriculation) }}</span> ·
                                    @endif
                                    {{ $document?->title ?? __('Document sans libellé') }}
                                </p>
                                <p class="small text-muted mb-0">
                                    {{ __('Échéance') }} :
                                    {{ $reminder->due_date?->timezone('Africa/Porto-Novo')->format('d/m/Y') ?? '—' }}
                                </p>
                            </div>
                            <div class="d-flex flex-wrap gap-2">
                                @if($document)
                                    <a href="{{ route('documents.show', $document) }}" class="btn btn-outline-secondary btn-sm fw-semibold">{{ __('Ouvrir la pièce') }}</a>
                                @endif
                                <a href="{{ route('client.payments.create', ['reminder_id' => $reminder->id]) }}" class="btn btn-primary btn-sm fw-bold">{{ __('Payer') }}</a>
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
                <h5 class="card-title float-none fw-bold mb-0">{{ __('Historique des rappels') }}</h5>
                <p class="small text-muted mb-0">{{ __('Gardez une lecture simple des alertes générées pour vos documents.') }}</p>
            </div>
            <span class="badge text-bg-light text-dark border">{{ __('Trié par échéance') }}</span>
        </div>
        @if($reminders->isEmpty())
            <div class="card-body py-5">
                <x-ui.empty-state
                    :title="__('No reminders available yet.')"
                    :description="__('Vos rappels apparaîtront ici dès qu\'un de vos documents atteint une fenêtre de rappel planifiée.')"
                    icon="bi-clock"
                />
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="small text-uppercase text-muted">{{ __('Type') }}</th>
                            <th class="small text-uppercase text-muted">{{ __('Véhicule') }}</th>
                            <th class="small text-uppercase text-muted">{{ __('Document') }}</th>
                            <th class="small text-uppercase text-muted">{{ __('Échéance') }}</th>
                            <th class="small text-uppercase text-muted">{{ __('Expire le') }}</th>
                            <th class="small text-uppercase text-muted">{{ __('Statut') }}</th>
                            <th class="small text-uppercase text-muted text-end">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($reminders as $reminder)
                            @php
                                $document = $reminder->document;
                                $status = $reminder->status ?? 'pending';
                            @endphp
                            <tr>
                                <td>
                                    <p class="small fw-semibold mb-0">
                                        {{ $typeLabels[$reminder->type] ?? ($humanizeKey($reminder->type) ?? '—') }}
                                    </p>
                                </td>
                                <td class="small text-muted">{{ $reminder->vehicle?->immatriculation ?? '—' }}</td>
                                <td>
                                    <p class="small fw-semibold mb-0">{{ $document?->title ?? '—' }}</p>
                                    @if($document?->type)
                                        <p class="small text-muted mb-0">{{ $humanizeKey($document->type) ?? '—' }}</p>
                                    @endif
                                </td>
                                <td class="small text-muted">{{ $reminder->due_date?->timezone('Africa/Porto-Novo')->format('d/m/Y') ?? '—' }}</td>
                                <td class="small text-muted">{{ $document?->expiry_date?->timezone('Africa/Porto-Novo')->format('d/m/Y') ?? '—' }}</td>
                                <td>
                                    <x-ui.badge :status="$status" :label="$statusLabels[$status] ?? ($humanizeKey($status) ?? '—')" />
                                </td>
                                <td class="text-end">
                                    <div class="d-flex justify-content-end flex-wrap gap-2">
                                        @if($document)
                                            <a href="{{ route('documents.show', $document) }}" class="btn btn-outline-secondary btn-sm">{{ __('Ouvrir la pièce') }}</a>
                                        @endif
                                        <a href="{{ route('client.payments.create', ['reminder_id' => $reminder->id]) }}" class="btn btn-primary btn-sm fw-bold">{{ __('Payer') }}</a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if($reminders->hasPages())
                <div class="p-3 border-top">{{ $reminders->links() }}</div>
            @endif
        @endif
    </div>
@endsection
