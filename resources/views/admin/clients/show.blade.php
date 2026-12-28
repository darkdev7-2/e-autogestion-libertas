@extends('layouts.admin')

@section('header', __('Dossier client'))

@section('breadcrumb')
    <x-breadcrumb :items="[
        ['label' => __('Clients'), 'url' => route('admin.clients.index')],
        ['label' => $client->name],
    ]" />
@endsection

@can('updateClient', $client)
    @section('uses-edit-dialog', 'yes')
@endcan

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/admin-client-record.css') }}?v={{ filemtime(public_path('assets/css/admin-client-record.css')) }}">
@endpush

@section('content')
    @php
        $activity = [
            'vehicles' => [__('Véhicules'), 'car-front', $client->vehicles->count()],
            'documents' => [__('Documents'), 'file-earmark-text', $client->documents->count()],
            'requests' => [__('Prestations'), 'tools', $client->serviceRequests->count()],
            'payments' => [__('Paiements'), 'credit-card', $client->payments->count()],
            'tickets' => [__('Tickets'), 'life-preserver', $client->tickets->count()],
        ];
    @endphp

    @include('admin.clients.partials.profile')

    <section class="admin-card admin-record-activity client-activity mt-3" aria-labelledby="client-activity-title">
        <h2 id="client-activity-title">{{ __('Activité du client') }}</h2>
        <x-admin.record-tabs id="clientTabs" :items="$activity" labelled-by="client-activity-title" />

        <div class="tab-content" id="clientTabsContent">
            <div class="tab-pane fade show active" id="vehicles" role="tabpanel" aria-labelledby="vehicles-tab" tabindex="0">
                @if($client->vehicles->isEmpty())
                    <x-ui.empty-state class="admin-record-empty"
                        :title="__('Aucun véhicule enregistré')"
                        :description="__('Les véhicules du client apparaîtront ici.')"
                        icon="bi-truck"
                    />
                @else
                    <div class="admin-table-region">
                        <table class="table admin-table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th scope="col">{{ __('Véhicule') }}</th>
                                    <th scope="col">{{ __('Immatriculation') }}</th>
                                    <th scope="col">{{ __('Statut') }}</th>
                                    <th scope="col" class="text-end">{{ __('Actions') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($client->vehicles as $vehicle)
                                    <tr>
                                        <td>
                                            <div class="fw-semibold text-dark">{{ $vehicle->make }} {{ $vehicle->model }}</div>
                                            <div class="text-muted small">{{ $vehicle->year }}</div>
                                        </td>
                                        <td><span class="client-activity-plate">{{ $vehicle->immatriculation }}</span></td>
                                        <td>
                                            <x-ui.badge :status="$vehicle->statut" />
                                        </td>
                                        <td class="text-end">
                                            <a href="{{ route('admin.vehicles.show', $vehicle) }}" class="btn btn-sm btn-outline-secondary">
                                                {{ __('Ouvrir') }} <i class="bi bi-chevron-right" aria-hidden="true"></i>
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            <div class="tab-pane fade" id="documents" role="tabpanel" aria-labelledby="documents-tab" tabindex="0">
                @if($client->documents->isEmpty())
                    <x-ui.empty-state class="admin-record-empty"
                        :title="__('Aucun document enregistré.')"
                        :description="__('Les documents liés au client apparaîtront ici.')"
                        icon="bi-file-earmark"
                    />
                @else
                    <div class="admin-table-region">
                        <table class="table admin-table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th scope="col">{{ __('Document') }}</th>
                                    <th scope="col">{{ __('Véhicule') }}</th>
                                    <th scope="col">{{ __('Expiration') }}</th>
                                    <th scope="col">{{ __('Statut') }}</th>
                                    <th scope="col" class="text-end">{{ __('Actions') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($client->documents as $document)
                                    @php
                                        [$statusTone, $statusLabel] = match ($document->computed_status) {
                                            'expired' => ['danger', __('Expiré')],
                                            'expiring_soon' => ['warning', __('Bientôt')],
                                            'archived' => ['secondary', __('Archivé')],
                                            default => ['success', __('Valide')],
                                        };
                                    @endphp
                                    <tr>
                                        <td>
                                            <div class="fw-semibold text-dark">
                                                {{ $document->title ?? __(\Illuminate\Support\Str::of($document->type)->replace('_', ' ')->title()->toString()) }}
                                            </div>
                                            <div class="text-muted small text-capitalize">{{ $document->type }}</div>
                                        </td>
                                        <td>{{ $document->vehicle?->immatriculation ?? '—' }}</td>
                                        <td>
                                            <div class="fw-medium">{{ $document->expiry_date?->timezone('Africa/Porto-Novo')->format('d/m/Y') ?? 'N/A' }}</div>
                                        </td>
                                        <td><x-ui.badge :status="$statusTone" :label="$statusLabel" /></td>
                                        <td class="text-end">
                                            <a href="{{ route('admin.documents.show', $document) }}" class="btn btn-sm btn-outline-secondary">
                                                {{ __('Ouvrir') }} <i class="bi bi-chevron-right" aria-hidden="true"></i>
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            <div class="tab-pane fade" id="requests" role="tabpanel" aria-labelledby="requests-tab" tabindex="0">
                @if($client->serviceRequests->isEmpty())
                    <x-ui.empty-state class="admin-record-empty"
                        :title="__('Aucune prestation')"
                        :description="__('Le client n\'a pas encore de prestation enregistrée.')"
                        icon="bi-tools"
                    />
                @else
                    <div class="admin-table-region">
                        <table class="table admin-table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th scope="col">{{ __('Type') }}</th>
                                    <th scope="col">{{ __('Véhicule') }}</th>
                                    <th scope="col">{{ __('Montant') }}</th>
                                    <th scope="col">{{ __('Statut') }}</th>
                                    <th scope="col" class="text-end">{{ __('Actions') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($client->serviceRequests as $req)
                                    <tr>
                                        <td class="fw-semibold"><x-request.type-label :type="$req->type_prestation" /></td>
                                        <td>{{ $req->vehicle?->immatriculation ?? '—' }}</td>
                                        <td class="fw-semibold">{{ $req->amount !== null ? __(':amount FCFA', ['amount' => number_format($req->amount, 0, ',', ' ')]) : '—' }}</td>
                                        <td><x-request.status-badge :status="$req->status" :no-charge="$req->hasNoChargeQuote()" /></td>
                                        <td class="text-end">
                                            <a href="{{ route('admin.requests.show', $req) }}" class="btn btn-sm btn-outline-secondary">
                                                {{ __('Ouvrir') }} <i class="bi bi-chevron-right" aria-hidden="true"></i>
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            <div class="tab-pane fade" id="payments" role="tabpanel" aria-labelledby="payments-tab" tabindex="0">
                @if($client->payments->isEmpty())
                    <x-ui.empty-state class="admin-record-empty"
                        :title="__('Aucun paiement enregistré.')"
                        :description="__('Les paiements du client apparaîtront ici.')"
                        icon="bi-cash-coin"
                    />
                @else
                    <div class="admin-table-region">
                        <table class="table admin-table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th scope="col">{{ __('Réf / Date') }}</th>
                                    <th scope="col">{{ __('Montant') }}</th>
                                    <th scope="col">{{ __('Statut') }}</th>
                                    <th scope="col" class="text-end">{{ __('Actions') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($client->payments as $payment)
                                    @php
                                        [$paymentTone, $paymentLabel] = match ($payment->status) {
                                            'approved', 'completed' => ['success', __('Approuvé')],
                                            'failed' => ['danger', __('Échoué')],
                                            'refunded' => ['warning', __('Remboursé')],
                                            default => ['info', __('En attente')],
                                        };
                                    @endphp
                                    <tr>
                                        <td>
                                            <div class="font-monospace fw-semibold" title="{{ $payment->transaction_ref ?? 'PAY-' . $payment->id }}">{{ $payment->transaction_ref ?? 'PAY-' . $payment->id }}</div>
                                            <div class="small text-muted">{{ $payment->created_at->timezone('Africa/Porto-Novo')->format('d/m/Y') }}</div>
                                        </td>
                                        <td class="fw-semibold">{{ number_format((float) $payment->amount, 0, ',', ' ') }} <small>{{ $payment->currency }}</small></td>
                                        <td><x-ui.badge :status="$paymentTone" :label="$paymentLabel" /></td>
                                        <td class="text-end">
                                            <a href="{{ route('admin.payments.show', $payment) }}" class="btn btn-sm btn-outline-secondary">
                                                {{ __('Ouvrir') }} <i class="bi bi-chevron-right" aria-hidden="true"></i>
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            <div class="tab-pane fade" id="tickets" role="tabpanel" aria-labelledby="tickets-tab" tabindex="0">
                @if($client->tickets->isEmpty())
                    <x-ui.empty-state class="admin-record-empty"
                        :title="__('Aucun ticket.')"
                        :description="__('Les échanges support apparaîtront ici.')"
                        icon="bi-headset"
                    />
                @else
                    <div class="admin-table-region">
                        <table class="table admin-table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th scope="col">{{ __('Sujet') }}</th>
                                    <th scope="col">{{ __('Statut') }}</th>
                                    <th scope="col" class="text-end">{{ __('Actions') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($client->tickets as $ticket)
                                    <tr>
                                        <td>
                                            <div class="fw-semibold text-dark" title="{{ $ticket->subject }}">{{ $ticket->subject }}</div>
                                            <div class="small text-muted">{{ $ticket->messages_count }} {{ __('msg(s)') }}</div>
                                        </td>
                                        <td><x-ui.badge :status="$ticket->status" /></td>
                                        <td class="text-end">
                                            <a href="{{ route('admin.tickets.show', $ticket) }}" class="btn btn-sm btn-outline-secondary">
                                                {{ __('Ouvrir') }} <i class="bi bi-chevron-right" aria-hidden="true"></i>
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
    </section>
@endsection
