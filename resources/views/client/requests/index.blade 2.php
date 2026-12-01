<x-layouts.app>
    <x-slot name="header">
        <h2 class="h4 font-weight-bold">
            {{ __('Mes Prestations') }}
        </h2>
    </x-slot>

    <div class="card autosur-toolbar-card border-0 shadow-sm mb-4">
        <div class="card-body d-flex flex-wrap align-items-center gap-3">
            <div class="flex-grow-1">
                <h5 class="fw-bold text-dark mb-1">{{ __('Vos demandes de prestations') }}</h5>
                <p class="text-muted mb-0">{{ __('Suivez l\'avancement de vos demandes (immatriculation, visite technique...) et payez en ligne.') }}</p>
            </div>
            <div class="ms-auto d-flex gap-2 flex-shrink-0">
                <a href="{{ route('client.requests.create') }}" class="btn btn-primary shadow-sm rounded-pill px-4">
                    <i class="bi bi-plus-lg me-2"></i>{{ __('Nouvelle Demande') }}
                </a>
            </div>
        </div>
    </div>

    @if($requests->isEmpty())
        <x-ui.empty-state
            :title="__('Aucune prestation')"
            :description="__('Vous n\'avez encore demandé aucune prestation. Vous pouvez en lancer une pour gérer un véhicule.')"
            icon="bi-tools"
        >
            <a href="{{ route('client.requests.create') }}" class="btn btn-primary shadow-sm rounded-pill px-4 mt-3">
                <i class="bi bi-plus-lg me-2"></i>{{ __('Faire une demande') }}
            </a>
        </x-ui.empty-state>
    @else
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-light">
                    <tr>
                        <th class="text-secondary fw-semibold ps-4">{{ __('ID') }}</th>
                        <th class="text-secondary fw-semibold">{{ __('Type') }}</th>
                        <th class="text-secondary fw-semibold">{{ __('Statut') }}</th>
                        <th class="text-secondary fw-semibold">{{ __('Montant') }}</th>
                        <th class="text-secondary fw-semibold">{{ __('Date') }}</th>
                        <th class="text-secondary fw-semibold pe-4 text-end">{{ __('Actions') }}</th>
                    </tr>
                    </thead>
                    <tbody class="border-top-0">
                    @foreach($requests as $req)
                        <tr>
                            <td class="ps-4 fw-medium text-dark">#{{ $req->id }}</td>
                            <td>
                                <span class="fw-semibold">{{ ucfirst($req->type_prestation) }}</span>
                                @if($req->vehicle)
                                    <div class="text-muted small">{{ $req->vehicle->plate_number }}</div>
                                @endif
                            </td>
                            <td>
                                @if($req->status === 'pending')
                                    <span class="badge bg-secondary rounded-pill px-3 py-2">{{ __('En attente') }}</span>
                                @elseif($req->status === 'quoted')
                                    <span class="badge bg-warning text-dark rounded-pill px-3 py-2">{{ __('Devis prêt') }}</span>
                                @elseif($req->status === 'in_progress')
                                    <span class="badge bg-primary rounded-pill px-3 py-2">{{ __('En cours') }}</span>
                                @elseif($req->status === 'completed')
                                    <span class="badge bg-success rounded-pill px-3 py-2">{{ __('Terminée') }}</span>
                                @else
                                    <span class="badge bg-danger rounded-pill px-3 py-2">{{ __('Annulée') }}</span>
                                @endif
                            </td>
                            <td>
                                @if($req->amount)
                                    <span class="fw-bold">{{ number_format($req->amount, 0, ',', ' ') }} CFA</span>
                                @else
                                    <span class="text-muted small">{{ __('En attente') }}</span>
                                @endif
                            </td>
                            <td class="text-muted">{{ $req->created_at->format('d/m/Y') }}</td>
                            <td class="pe-4 text-end">
                                <div class="d-flex justify-content-end gap-2">
                                    <a href="{{ route('client.requests.show', $req) }}" class="btn btn-sm btn-light shadow-sm text-primary rounded-circle" style="width: 36px; height: 36px; display: inline-flex; align-items: center; justify-content: center;" title="{{ __('Voir') }}">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    @if($req->status === 'quoted')
                                        <a href="{{ route('client.requests.pay', $req) }}" class="btn btn-sm btn-primary shadow-sm rounded-pill px-3">
                                            {{ __('Payer') }}
                                        </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</x-layouts.app>
