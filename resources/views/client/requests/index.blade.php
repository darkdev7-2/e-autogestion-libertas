@extends('layouts.client')

@section('header', __('Mes prestations'))

@section('breadcrumb')
    <x-breadcrumb :items="[
        ['label' => __('Tableau de bord'), 'url' => route('client.dashboard')],
        ['label' => __('Prestations')],
    ]" />
@endsection

@section('content')
    @php
        $totalRequests = $requests->count();
        $quotedRequests = $requests->where('status', \App\Models\ServiceRequest::STATUS_QUOTED)->count();
        $activeRequests = $requests->where('status', \App\Models\ServiceRequest::STATUS_IN_PROGRESS)->count();
        $openRequests = $requests->whereIn('status', [
            \App\Models\ServiceRequest::STATUS_PENDING,
            \App\Models\ServiceRequest::STATUS_QUOTED,
            \App\Models\ServiceRequest::STATUS_IN_PROGRESS,
        ])->count();
    @endphp

    <div class="card autosur-toolbar-card autosur-request-toolbar autosur-client-path-toolbar border-0 shadow-sm mb-4">
        <div class="card-body d-flex flex-column flex-xl-row gap-3 align-items-xl-center justify-content-between">
            <div class="flex-grow-1">
                <p class="text-uppercase small fw-bold text-primary mb-1">{{ __('Prestations') }}</p>
                <h2 class="h4 fw-bold text-dark mb-2">{{ __('Retrouvez vos demandes, voyez ce qui attend un devis et payez dès que le dossier est prêt') }}</h2>
                <p class="text-muted mb-0">{{ __('Chaque demande suit un fil simple : envoi, chiffrage, paiement, traitement. Vous revenez ici pour savoir exactement où agir.') }}</p>
            </div>

            <div class="autosur-request-toolbar__meta">
                <span class="badge text-bg-light border text-dark">{{ trans_choice(':count dossier ouvert|:count dossiers ouverts', $openRequests, ['count' => $openRequests]) }}</span>
                @if($quotedRequests > 0)
                    <span class="badge text-bg-warning">{{ __('Devis transmis') }} · {{ $quotedRequests }}</span>
                @endif
                <a href="{{ route('client.requests.create') }}" class="btn btn-primary shadow-sm rounded-pill px-4">
                    <i class="bi bi-plus-lg me-2"></i>{{ __('Nouvelle demande') }}
                </a>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card content-card autosur-request-stat h-100">
                <div class="card-body">
                    <span class="autosur-request-stat__label">{{ __('Demandes ouvertes') }}</span>
                    <strong class="autosur-request-stat__value">{{ $openRequests }}</strong>
                    <span class="autosur-request-stat__copy">{{ __('Celles qui demandent encore une action ou un suivi de votre part.') }}</span>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card content-card autosur-request-stat h-100">
                <div class="card-body">
                    <span class="autosur-request-stat__label">{{ __('Devis prêts') }}</span>
                    <strong class="autosur-request-stat__value">{{ $quotedRequests }}</strong>
                    <span class="autosur-request-stat__copy">{{ __('Payez le devis ou confirmez la prestation si elle est incluse.') }}</span>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card content-card autosur-request-stat h-100">
                <div class="card-body">
                    <span class="autosur-request-stat__label">{{ __('Traitements en cours') }}</span>
                    <strong class="autosur-request-stat__value">{{ $activeRequests }}</strong>
                    <span class="autosur-request-stat__copy">{{ __('Les prestations en exécution par l’équipe.') }}</span>
                </div>
            </div>
        </div>
    </div>

    <div class="card content-card table-card border-0 shadow-sm overflow-hidden">
        <div class="card-header autosur-section-head bg-white border-bottom-0 pt-4 px-4">
            <div>
                <h5 class="card-title mb-1 fw-bold">{{ __('Historique et suivi') }}</h5>
                <p class="text-muted mb-0 small">{{ __('Chaque ligne vous indique l’étape actuelle du dossier et la prochaine action attendue.') }}</p>
            </div>
            <span class="badge text-bg-light border text-dark autosur-client-path-count">
                {{ trans_choice(':count demande|:count demandes', $totalRequests, ['count' => $totalRequests]) }}
            </span>
        </div>

        @if($requests->isEmpty())
            <div class="autosur-client-path-empty">
                <div class="autosur-client-path-empty__icon">
                    <i class="bi bi-tools"></i>
                </div>
                <h3 class="h5 fw-bold text-dark mb-2">{{ __('Aucune prestation pour le moment') }}</h3>
                <p class="autosur-client-path-empty__copy mb-3">{{ __('Lancez une demande dès qu’un dossier demande un accompagnement précis. Le devis apparaîtra ensuite ici.') }}</p>
                <a href="{{ route('client.requests.create') }}" class="btn btn-primary shadow-sm rounded-pill px-4">
                    <i class="bi bi-plus-lg me-2"></i>{{ __('Créer une demande') }}
                </a>
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle autosur-request-table mb-0">
                    <thead class="bg-light">
                    <tr>
                        <th class="text-secondary fw-semibold ps-4">{{ __('Demande') }}</th>
                        <th class="text-secondary fw-semibold">{{ __('Étape') }}</th>
                        <th class="text-secondary fw-semibold">{{ __('Montant') }}</th>
                        <th class="text-secondary fw-semibold">{{ __('Ouverte le') }}</th>
                        <th class="text-secondary fw-semibold pe-4 text-end">{{ __('Action') }}</th>
                    </tr>
                    </thead>
                    <tbody class="border-top-0">
                    @foreach($requests as $req)
                        @php
                            $nextStep = match ($req->status) {
                                \App\Models\ServiceRequest::STATUS_PENDING => __('Nous préparons le chiffrage de ce dossier.'),
                                \App\Models\ServiceRequest::STATUS_QUOTED => $req->hasNoChargeQuote() ? __('Confirmez cette prestation incluse pour lancer le traitement.') : __('Votre paiement ouvre le traitement de la prestation.'),
                                \App\Models\ServiceRequest::STATUS_IN_PROGRESS => __('Le dossier est en cours d’exécution, aucun paiement complémentaire n’est attendu.'),
                                \App\Models\ServiceRequest::STATUS_COMPLETED => __('Le dossier est terminé, vous pouvez simplement conserver sa trace ici.'),
                                default => __('Le dossier est fermé pour le moment.'),
                            };
                        @endphp
                        <tr>
                            <td class="ps-4">
                                <div class="autosur-request-table__title">{{ $req->referenceNumber() }} · <x-request.type-label :type="$req->type_prestation" /></div>
                                @php($vehicleLabel = implode(' · ', array_filter([$req->vehicleTypeLabel(), $req->vehicle?->immatriculation ?? $req->publicServiceRequest?->immatriculation])))
                                @if ($vehicleLabel !== '')
                                    <span class="autosur-request-table__meta">{{ $vehicleLabel }}</span>
                                @endif
                            </td>
                            <td>
                                <x-request.status-badge :status="$req->status" :no-charge="$req->hasNoChargeQuote()" />
                                <span class="autosur-request-next">{{ $nextStep }}</span>
                            </td>
                            <td>
                                @if($req->amount !== null)
                                    <span class="fw-bold text-dark">{{ number_format($req->amount, 0, ',', ' ') }} FCFA</span>
                                @else
                                    <span class="text-muted small">{{ __('Montant à venir avec le devis') }}</span>
                                @endif
                            </td>
                            <td>
                                <div class="fw-semibold text-dark">{{ $req->created_at?->format('d/m/Y') ?? __('Date indisponible') }}</div>
                                <div class="small text-muted">{{ $req->created_at?->format('H:i') ?? '—' }}</div>
                            </td>
                            <td class="pe-4 text-end">
                                <div class="d-flex justify-content-end gap-2 flex-wrap">
                                    <a href="{{ route('client.requests.show', $req) }}" class="btn btn-sm btn-light border text-primary fw-semibold rounded-pill px-3">
                                        {{ __('Ouvrir') }}
                                    </a>
                                    @can('pay', $req)
                                        <a href="{{ route('client.requests.pay', $req) }}" class="btn btn-sm btn-primary shadow-sm rounded-pill px-3">
                                            {{ __('Payer') }}
                                        </a>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection
