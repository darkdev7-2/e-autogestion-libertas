@extends('layouts.admin')

@section('header', __('Dossier client'))

@section('breadcrumb')
    <x-breadcrumb :items="[
        ['label' => __('Clients'), 'url' => route('admin.clients.index')],
        ['label' => $client->name],
    ]" />
@endsection

@section('content')
    @php
        $preference = $client->notificationPreference;
        $isActive = $client->status === 'active';
        $isVerified = $client->hasVerifiedEmail();
        $preferredChannel = $preference?->preferred_channel ? strtoupper($preference->preferred_channel) : __('Aucun');
    @endphp

    {{-- HEADER CARD : Profile + KPIs --}}
    <div class="card border-0 shadow-sm rounded-4 mb-4 overflow-hidden">
        <div class="card-body p-0">
            <div class="row g-0">
                {{-- Profile Section --}}
                <div class="col-lg-5 col-xl-4 bg-light p-4 border-end">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <span class="admin-avatar avatar-client shadow-sm" style="height: 4.5rem; width: 4.5rem; font-size: 1.5rem;">
                            {{ strtoupper(substr($client->name, 0, 2)) }}
                        </span>
                        <div>
                            <h4 class="fw-bold mb-1">{{ $client->name }}</h4>
                            <div class="d-flex flex-wrap align-items-center gap-2">
                                <span class="badge {{ $isActive ? 'bg-success' : 'bg-secondary' }} rounded-pill px-3">{{ $isActive ? __('Actif') : __('Inactif') }}</span>
                                <span class="badge {{ $isVerified ? 'text-bg-primary' : 'text-bg-warning text-dark' }} rounded-pill px-3">
                                    {{ $isVerified ? __('Compte validé') : __('Validation en attente') }}
                                </span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <div class="d-flex align-items-center mb-2">
                            <i class="bi bi-envelope text-muted me-2 w-20px text-center"></i>
                            <span class="text-dark">{{ $client->email }}</span>
                        </div>
                        <div class="d-flex align-items-center mb-2">
                            <i class="bi bi-telephone text-muted me-2 w-20px text-center"></i>
                            <span class="text-dark">{{ $client->phone ?? __('Non renseigné') }}</span>
                        </div>
                        <div class="d-flex align-items-center">
                            <i class="bi bi-geo-alt text-muted me-2 w-20px text-center"></i>
                            <span class="text-dark">{{ $client->client?->ville ?? __('Ville non renseignée') }}</span>
                        </div>
                        @if($client->client?->adresse)
                            <div class="d-flex align-items-center mt-2">
                                <i class="bi bi-signpost text-muted me-2 w-20px text-center"></i>
                                <span class="text-dark">{{ $client->client->adresse }}</span>
                            </div>
                        @endif
                    </div>

                    <div class="rounded-4 bg-white border p-3 mb-3">
                        <div class="small text-muted text-uppercase fw-bold mb-1">{{ __('Statut du compte') }}</div>
                        <div class="fw-semibold text-dark">
                            {{ $isActive ? __('Actif') : __('Inactif') }} · {{ $isVerified ? __('Compte validé') : __('Validation en attente') }}
                        </div>
                    </div>

                    @if(! $isVerified)
                        <div class="rounded-4 border border-warning-subtle bg-warning-subtle bg-opacity-25 p-3 mb-3">
                            <div class="d-flex align-items-start gap-3">
                                <div class="rounded-3 bg-white p-2 text-warning-emphasis">
                                    <i class="bi bi-envelope-exclamation"></i>
                                </div>
                                <div>
                                    <div class="fw-semibold text-dark mb-1">{{ __('Activation en attente') }}</div>
                                    <p class="text-muted small mb-0">
                                        {{ __('Le client doit encore confirmer son email pour ajouter des véhicules, des documents et payer un abonnement.') }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    @endif

                    <div class="d-flex gap-2">
                        @can('updateClient', $client)
                            @if(! $isVerified)
                                <form action="{{ route('admin.clients.lifecycle.update', $client) }}" method="POST">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="action" value="verify">
                                    <button type="submit" class="btn btn-sm btn-primary rounded-pill px-4">
                                        <i class="bi bi-check2-circle me-1"></i>{{ __('Valider le compte') }}
                                    </button>
                                </form>
                                <form action="{{ route('admin.clients.lifecycle.update', $client) }}" method="POST">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="action" value="resend_verification">
                                    <button type="submit" class="btn btn-sm btn-outline-primary rounded-pill px-4">
                                        <i class="bi bi-envelope-arrow-up me-1"></i>{{ __('Renvoyer le lien') }}
                                    </button>
                                </form>
                                <form action="{{ route('admin.clients.lifecycle.update', $client) }}" method="POST">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="action" value="resend_invitation">
                                    <button type="submit" class="btn btn-sm btn-outline-secondary rounded-pill px-4">
                                        <i class="bi bi-key me-1"></i>{{ __('Renvoyer l’invitation') }}
                                    </button>
                                </form>
                            @endif
                            <form action="{{ route('admin.clients.lifecycle.update', $client) }}" method="POST" onsubmit="return confirm('{{ $isActive ? __('Suspendre ce compte client ?') : __('Réactiver ce compte client ?') }}');">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="action" value="{{ $isActive ? 'suspend' : 'reactivate' }}">
                                <button class="btn btn-sm {{ $isActive ? 'btn-outline-danger' : 'btn-outline-success' }} rounded-pill px-4" type="submit">
                                    <i class="bi {{ $isActive ? 'bi-pause-circle' : 'bi-arrow-clockwise' }} me-1"></i>
                                    {{ $isActive ? __('Suspendre') : __('Réactiver') }}
                                </button>
                            </form>
                        @endcan
                        @can('updateClient', $client)
                            <a href="{{ route('admin.clients.edit', $client) }}" class="btn btn-sm btn-outline-primary rounded-pill px-4">
                                <i class="bi bi-pencil me-1"></i>{{ __('Modifier') }}
                            </a>
                        @endcan
                    </div>
                </div>

                {{-- KPIs Section --}}
                <div class="col-lg-7 col-xl-8 p-4 bg-white d-flex flex-column justify-content-center">
                    <div class="row g-4 text-center">
                        <div class="col-6 col-md-3">
                            <div class="p-3 bg-light rounded-4 h-100">
                                <i class="bi bi-car-front text-primary fs-3 mb-2"></i>
                                <h3 class="fw-bold mb-1">{{ $client->vehicles_count ?? $client->vehicles->count() }}</h3>
                                <div class="text-muted small text-uppercase fw-semibold">{{ __('Véhicules') }}</div>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="p-3 bg-light rounded-4 h-100">
                                <i class="bi bi-file-earmark-text text-success fs-3 mb-2"></i>
                                <h3 class="fw-bold mb-1">{{ $client->documents_count ?? $client->documents->count() }}</h3>
                                <div class="text-muted small text-uppercase fw-semibold">{{ __('Documents') }}</div>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="p-3 bg-light rounded-4 h-100">
                                <i class="bi bi-cash-coin text-warning fs-3 mb-2"></i>
                                <h3 class="fw-bold mb-1">{{ $client->payments_count ?? $client->payments->count() }}</h3>
                                <div class="text-muted small text-uppercase fw-semibold">{{ __('Paiements') }}</div>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="p-3 bg-light rounded-4 h-100">
                                <i class="bi bi-tools text-info fs-3 mb-2"></i>
                                <h3 class="fw-bold mb-1">{{ $client->serviceRequests ? $client->serviceRequests->count() : 0 }}</h3>
                                <div class="text-muted small text-uppercase fw-semibold">{{ __('Prestations') }}</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- TABBED CONTENT --}}
    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-header bg-white border-bottom pt-3 pb-0 px-4">
            <ul class="nav nav-tabs nav-tabs-custom border-0" id="clientTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active fw-semibold pb-3" id="vehicles-tab" data-bs-toggle="tab" data-bs-target="#vehicles" type="button" role="tab" aria-controls="vehicles" aria-selected="true">
                        <i class="bi bi-car-front me-2"></i>{{ __('Véhicules') }}
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link fw-semibold pb-3" id="documents-tab" data-bs-toggle="tab" data-bs-target="#documents" type="button" role="tab" aria-controls="documents" aria-selected="false">
                        <i class="bi bi-file-earmark-text me-2"></i>{{ __('Documents') }}
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link fw-semibold pb-3" id="requests-tab" data-bs-toggle="tab" data-bs-target="#requests" type="button" role="tab" aria-controls="requests" aria-selected="false">
                        <i class="bi bi-tools me-2"></i>{{ __('Prestations') }}
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link fw-semibold pb-3" id="payments-tab" data-bs-toggle="tab" data-bs-target="#payments" type="button" role="tab" aria-controls="payments" aria-selected="false">
                        <i class="bi bi-cash-stack me-2"></i>{{ __('Paiements') }}
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link fw-semibold pb-3" id="tickets-tab" data-bs-toggle="tab" data-bs-target="#tickets" type="button" role="tab" aria-controls="tickets" aria-selected="false">
                        <i class="bi bi-life-preserver me-2"></i>{{ __('Tickets') }}
                    </button>
                </li>
            </ul>
        </div>
        
        <div class="card-body p-0">
            <div class="tab-content" id="clientTabsContent">
                
                {{-- TAB: Véhicules --}}
                <div class="tab-pane fade show active" id="vehicles" role="tabpanel" aria-labelledby="vehicles-tab">
                    @if($client->vehicles->isEmpty())
                        <div class="p-5 text-center">
                            <x-ui.empty-state
                                :title="__('Aucun véhicule enregistré')"
                                :description="__('Les véhicules du client apparaîtront ici.')"
                                icon="bi-truck"
                            />
                        </div>
                    @else
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th class="ps-4 text-uppercase small text-muted">{{ __('Véhicule') }}</th>
                                        <th class="text-uppercase small text-muted">{{ __('Immatriculation') }}</th>
                                        <th class="text-uppercase small text-muted">{{ __('Statut') }}</th>
                                        <th class="pe-4 text-uppercase small text-muted text-end">{{ __('Actions') }}</th>
                                    </tr>
                                </thead>
                                <tbody class="border-top-0">
                                    @foreach($client->vehicles as $vehicle)
                                        <tr>
                                            <td class="ps-4">
                                                <div class="fw-semibold text-dark">{{ $vehicle->make }} {{ $vehicle->model }}</div>
                                                <div class="text-muted small">{{ $vehicle->year }}</div>
                                            </td>
                                            <td><span class="font-monospace fw-bold px-2 py-1 bg-light border rounded">{{ $vehicle->immatriculation }}</span></td>
                                            <td>
                                                <span class="badge {{ $vehicle->statut === 'actif' ? 'bg-success' : 'bg-secondary' }} rounded-pill px-3 py-2">
                                                    {{ $vehicle->statut === 'actif' ? __('Actif') : __(\Illuminate\Support\Str::of($vehicle->statut ?? '—')->title()->toString()) }}
                                                </span>
                                            </td>
                                            <td class="pe-4 text-end">
                                                <a href="{{ route('admin.vehicles.show', $vehicle) }}" class="btn btn-sm btn-light text-primary rounded-circle shadow-sm">
                                                    <i class="bi bi-eye"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>

                {{-- TAB: Documents --}}
                <div class="tab-pane fade" id="documents" role="tabpanel" aria-labelledby="documents-tab">
                    @if($client->documents->isEmpty())
                        <div class="p-5 text-center">
                            <x-ui.empty-state
                                :title="__('Aucun document enregistré.')"
                                :description="__('Les documents liés au client apparaîtront ici.')"
                                icon="bi-file-earmark"
                            />
                        </div>
                    @else
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th class="ps-4 text-uppercase small text-muted">{{ __('Document') }}</th>
                                        <th class="text-uppercase small text-muted">{{ __('Véhicule') }}</th>
                                        <th class="text-uppercase small text-muted">{{ __('Expiration') }}</th>
                                        <th class="text-uppercase small text-muted">{{ __('Statut') }}</th>
                                        <th class="pe-4 text-uppercase small text-muted text-end">{{ __('Actions') }}</th>
                                    </tr>
                                </thead>
                                <tbody class="border-top-0">
                                    @foreach($client->documents as $document)
                                        @php
                                            [$statusClass, $statusLabel] = match ($document->computed_status) {
                                                'expired' => ['bg-danger', __('Expiré')],
                                                'expiring_soon' => ['bg-warning text-dark', __('Bientôt')],
                                                'archived' => ['bg-secondary', __('Archivé')],
                                                default => ['bg-success', __('Valide')],
                                            };
                                        @endphp
                                        <tr>
                                            <td class="ps-4">
                                                <div class="fw-semibold text-dark">
                                                    {{ $document->title ?? __(\Illuminate\Support\Str::of($document->type)->replace('_', ' ')->title()->toString()) }}
                                                </div>
                                                <div class="text-muted small text-capitalize">{{ $document->type }}</div>
                                            </td>
                                            <td>{{ $document->vehicle?->immatriculation ?? '—' }}</td>
                                            <td>
                                                <div class="fw-medium">{{ $document->expiry_date?->timezone('Africa/Porto-Novo')->format('d/m/Y') ?? 'N/A' }}</div>
                                            </td>
                                            <td><span class="badge {{ $statusClass }} rounded-pill px-3 py-2">{{ $statusLabel }}</span></td>
                                            <td class="pe-4 text-end">
                                                <a href="{{ route('admin.documents.show', $document) }}" class="btn btn-sm btn-light text-primary rounded-circle shadow-sm">
                                                    <i class="bi bi-eye"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>

                {{-- TAB: Prestations --}}
                <div class="tab-pane fade" id="requests" role="tabpanel" aria-labelledby="requests-tab">
                    @if(!$client->serviceRequests || $client->serviceRequests->isEmpty())
                        <div class="p-5 text-center">
                            <x-ui.empty-state
                                :title="__('Aucune prestation')"
                                :description="__('Le client n\'a pas encore de prestation enregistrée.')"
                                icon="bi-tools"
                            />
                        </div>
                    @else
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th class="ps-4 text-uppercase small text-muted">{{ __('Type') }}</th>
                                        <th class="text-uppercase small text-muted">{{ __('Véhicule') }}</th>
                                        <th class="text-uppercase small text-muted">{{ __('Montant') }}</th>
                                        <th class="text-uppercase small text-muted">{{ __('Statut') }}</th>
                                        <th class="pe-4 text-uppercase small text-muted text-end">{{ __('Actions') }}</th>
                                    </tr>
                                </thead>
                                <tbody class="border-top-0">
                                    @foreach($client->serviceRequests as $req)
                                        <tr>
                                            <td class="ps-4 fw-semibold text-dark">{{ ucfirst($req->type_prestation) }}</td>
                                            <td>{{ $req->vehicle?->immatriculation ?? '—' }}</td>
                                            <td class="fw-bold">{{ $req->amount ? number_format($req->amount, 0, ',', ' ') . ' CFA' : '-' }}</td>
                                            <td>
                                                @if($req->status === 'pending')
                                                    <span class="badge bg-secondary rounded-pill px-3 py-2">Nouveau</span>
                                                @elseif($req->status === 'quoted')
                                                    <span class="badge bg-warning text-dark rounded-pill px-3 py-2">Devisé</span>
                                                @elseif($req->status === 'in_progress')
                                                    <span class="badge bg-primary rounded-pill px-3 py-2">En cours</span>
                                                @elseif($req->status === 'completed')
                                                    <span class="badge bg-success rounded-pill px-3 py-2">Terminée</span>
                                                @else
                                                    <span class="badge bg-danger rounded-pill px-3 py-2">Annulée</span>
                                                @endif
                                            </td>
                                            <td class="pe-4 text-end">
                                                <a href="{{ route('admin.requests.show', $req) }}" class="btn btn-sm btn-light text-primary rounded-circle shadow-sm">
                                                    <i class="bi bi-eye"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>

                {{-- TAB: Paiements --}}
                <div class="tab-pane fade" id="payments" role="tabpanel" aria-labelledby="payments-tab">
                    @if($client->payments->isEmpty())
                        <div class="p-5 text-center">
                            <x-ui.empty-state
                                :title="__('Aucun paiement enregistré.')"
                                :description="__('Les paiements du client apparaîtront ici.')"
                                icon="bi-cash-coin"
                            />
                        </div>
                    @else
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th class="ps-4 text-uppercase small text-muted">{{ __('Réf / Date') }}</th>
                                        <th class="text-uppercase small text-muted">{{ __('Montant') }}</th>
                                        <th class="text-uppercase small text-muted">{{ __('Statut') }}</th>
                                        <th class="pe-4 text-uppercase small text-muted text-end">{{ __('Actions') }}</th>
                                    </tr>
                                </thead>
                                <tbody class="border-top-0">
                                    @foreach($client->payments as $payment)
                                        @php
                                            [$paymentClass, $paymentLabel] = match ($payment->status) {
                                                'approved', 'completed' => ['bg-success', __('Approuvé')],
                                                'failed' => ['bg-danger', __('Échoué')],
                                                'refunded' => ['bg-warning text-dark', __('Remboursé')],
                                                default => ['bg-primary', __('En attente')],
                                            };
                                        @endphp
                                        <tr>
                                            <td class="ps-4">
                                                <div class="font-monospace fw-bold text-truncate" style="max-width: 150px;" title="{{ $payment->transaction_ref ?? 'PAY-' . $payment->id }}">{{ $payment->transaction_ref ?? 'PAY-' . $payment->id }}</div>
                                                <div class="small text-muted">{{ $payment->created_at->timezone('Africa/Porto-Novo')->format('d/m/Y') }}</div>
                                            </td>
                                            <td class="fw-semibold">{{ number_format((float) $payment->amount, 0, ',', ' ') }} <small>{{ $payment->currency }}</small></td>
                                            <td><span class="badge {{ $paymentClass }} rounded-pill px-3 py-2">{{ $paymentLabel }}</span></td>
                                            <td class="pe-4 text-end">
                                                <a href="{{ route('admin.payments.show', $payment) }}" class="btn btn-sm btn-light text-primary rounded-circle shadow-sm">
                                                    <i class="bi bi-eye"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>

                {{-- TAB: Tickets --}}
                <div class="tab-pane fade" id="tickets" role="tabpanel" aria-labelledby="tickets-tab">
                    @if($client->tickets->isEmpty())
                        <div class="p-5 text-center">
                            <x-ui.empty-state
                                :title="__('Aucun ticket.')"
                                :description="__('Les échanges support apparaîtront ici.')"
                                icon="bi-headset"
                            />
                        </div>
                    @else
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th class="ps-4 text-uppercase small text-muted">{{ __('Sujet') }}</th>
                                        <th class="text-uppercase small text-muted">{{ __('Statut') }}</th>
                                        <th class="pe-4 text-uppercase small text-muted text-end">{{ __('Actions') }}</th>
                                    </tr>
                                </thead>
                                <tbody class="border-top-0">
                                    @foreach($client->tickets as $ticket)
                                        @php
                                            $statusClass = $ticket->status === 'open' ? 'bg-success' : ($ticket->status === 'closed' ? 'bg-secondary' : 'bg-primary');
                                        @endphp
                                        <tr>
                                            <td class="ps-4">
                                                <div class="fw-semibold text-dark text-truncate" style="max-width: 300px;" title="{{ $ticket->subject }}">{{ $ticket->subject }}</div>
                                                <div class="small text-muted">{{ $ticket->messages_count }} {{ __('msg(s)') }}</div>
                                            </td>
                                            <td><span class="badge {{ $statusClass }} rounded-pill px-3 py-2">{{ __(\Illuminate\Support\Str::of($ticket->status)->replace('_', ' ')->title()->toString()) }}</span></td>
                                            <td class="pe-4 text-end">
                                                <a href="{{ route('admin.tickets.show', $ticket) }}" class="btn btn-sm btn-light text-primary rounded-circle shadow-sm">
                                                    <i class="bi bi-eye"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>

            </div>
        </div>
    </div>
@endsection

@push('styles')
<style>
    .nav-tabs-custom .nav-link {
        color: #6c757d;
        border: none;
        border-bottom: 2px solid transparent;
        margin-bottom: -1px;
    }
    .nav-tabs-custom .nav-link:hover {
        border-color: transparent;
        color: var(--bs-primary);
    }
    .nav-tabs-custom .nav-link.active {
        color: var(--bs-primary);
        background: transparent;
        border-bottom: 2px solid var(--bs-primary);
    }
</style>
@endpush
