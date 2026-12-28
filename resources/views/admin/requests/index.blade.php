@extends('layouts.admin')

@section('title', 'Gestion des prestations')
@section('header', __('Prestations'))
@section('page-summary', trans_choice(':count dossier|:count dossiers', $requests->total(), ['count' => $requests->total()]))

@section('page-actions')
    @can('manage', \App\Models\ServiceFee::class)
        <a id="couts-des-prestations" href="{{ route('admin.service-fees.index') }}" class="btn btn-outline-secondary">
            <i class="bi bi-receipt" aria-hidden="true"></i> {{ __('Coûts des prestations') }}
        </a>
    @endcan
@endsection

@section('content')
@if(session('success'))
    <x-ui.flash class="mb-4" type="success" :message="session('success')" />
@endif

@if(session('error'))
    <x-ui.flash class="mb-4" type="error" :message="session('error')" />
@endif

<x-admin.metric-grid class="mb-4" :items="[
    [__('À chiffrer'), $requestSummary['pending'], 'clipboard-check'],
    [__('Devis transmis'), $requestSummary['quoted'], 'send'],
    [__('En traitement'), $requestSummary['in_progress'], 'layers'],
    [__('Sans partenaire'), $requestSummary['unassigned'], 'person-dash'],
]" />

<x-admin.table-panel :label="__('Prestations')" :paginator="$requests">
    <x-slot:filters>
        <form class="d-flex flex-wrap align-items-end gap-2 p-3 border-bottom" method="GET" action="{{ route('admin.requests.index') }}">
            <div>
                <label for="admin-request-vehicle-type" class="form-label fw-semibold">{{ __('Type de véhicule') }}</label>
                <x-vehicle.type-select id="admin-request-vehicle-type" :selected="$vehicleType" />
            </div>
            <button type="submit" class="btn btn-primary">{{ __('Appliquer') }}</button>
            @if ($vehicleType)
                <a class="btn btn-outline-secondary" href="{{ route('admin.requests.index') }}">{{ __('Réinitialiser') }}</a>
            @endif
        </form>
    </x-slot:filters>
    @if ($requests->isNotEmpty())
        <table class="table admin-table table-hover align-middle autosur-request-table mb-0">
            <thead class="bg-light">
                <tr>
                    <th scope="col" class="ps-4 text-secondary fw-semibold">{{ __('Demande') }}</th>
                    <th scope="col" class="text-secondary fw-semibold">{{ __('Partenaire') }}</th>
                    <th scope="col" class="text-secondary fw-semibold">{{ __('Étape') }}</th>
                    <th scope="col" class="text-secondary fw-semibold">{{ __('Montant') }}</th>
                    <th scope="col" class="text-secondary fw-semibold">{{ __('Ouverte le') }}</th>
                    <th scope="col" class="text-secondary fw-semibold pe-4 text-end">{{ __('Action') }}</th>
                </tr>
            </thead>
            <tbody class="border-top-0">
                @foreach($requests as $req)
                    @php
                        $nextStep = match ($req->status) {
                            \App\Models\ServiceRequest::STATUS_PENDING => __('Un devis et une affectation partenaire peuvent encore être posés.'),
                            \App\Models\ServiceRequest::STATUS_QUOTED => $req->hasNoChargeQuote() ? __('En attente de confirmation de la prestation par le client.') : __('Le dossier reste bloqué jusqu’à validation du paiement côté client.'),
                            \App\Models\ServiceRequest::STATUS_IN_PROGRESS => __('Le traitement peut être clôturé dès confirmation de l’exécution.'),
                            \App\Models\ServiceRequest::STATUS_COMPLETED => __('Le dossier est terminé et ne demande plus d’action.'),
                            default => __('Le dossier reste fermé tant qu’aucune réouverture n’est décidée.'),
                        };
                    @endphp
                    <tr>
                        <td class="ps-4">
                            <div class="autosur-request-table__title">{{ $req->referenceNumber() }} · <x-request.type-label :type="$req->type_prestation" /></div>
                            <span class="autosur-request-table__meta">
                                {{ $req->publicContactName() ?? __('Visiteur public') }}
                                @if ($type = $req->vehicleTypeLabel()) · {{ $type }} @endif
                                @if ($plate = $req->vehicle?->immatriculation ?? $req->publicServiceRequest?->immatriculation) · {{ $plate }} @endif
                            </span>
                        </td>
                        <td>
                            @if($req->partner)
                                <div class="fw-semibold text-dark">{{ $req->partner->name }}</div>
                                <div class="small text-muted">{{ $req->partner->email }}</div>
                            @else
                                <x-ui.badge status="secondary" :label="__('Non assigné')" />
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
                                <span class="text-muted small">{{ __('Montant à définir') }}</span>
                            @endif
                        </td>
                        <td>
                            <div class="fw-semibold text-dark">{{ $req->created_at?->format('d/m/Y') ?? __('Date indisponible') }}</div>
                            <div class="small text-muted">{{ $req->created_at?->format('H:i') ?? '—' }}</div>
                        </td>
                        <td class="pe-4 text-end">
                            <div class="admin-cell-actions">
                                <a href="{{ route('admin.requests.show', $req) }}" class="btn btn-sm btn-light border text-primary fw-semibold rounded-pill px-3">
                                    {{ __('Piloter') }}
                                </a>
                                @can('delete', $req)
                                    <x-admin.list-action :action="route('admin.requests.destroy', ['serviceRequest' => $req, 'from_list' => 1] + request()->only(['type_vehicule', 'page']))"
                                        :label="__('Supprimer')"
                                        :confirmation="__('Supprimer la prestation :reference ?', ['reference' => $req->referenceNumber()])" />
                                @endcan
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @else
        <x-ui.empty-state :title="__('Aucune prestation pour le moment')" icon="bi-kanban" />
    @endif
</x-admin.table-panel>
@endsection
