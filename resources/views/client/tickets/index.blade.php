@extends('layouts.client')

@section('header', __('Mes demandes de support'))

@section('content')
    <div class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-sm-between gap-3 mb-4">
        <p class="text-muted small mb-0">{{ __('Suivez et gérez vos conversations avec l\'équipe.') }}</p>
        <a href="{{ route('tickets.create') }}" class="btn btn-primary fw-bold">
            <i class="bi bi-plus-lg me-1"></i>{{ __('Nouvelle demande') }}
        </a>
    </div>

    <div class="card content-card table-card">
        @if($tickets->isEmpty())
            <div class="card-body py-5">
                <x-ui.empty-state
                    :title="__('Aucune demande pour l\'instant.')"
                    :description="__('Créez votre premier ticket pour commencer à discuter avec le support.')"
                    icon="bi-chat-dots"
                    tone="info"
                >
                    <a href="{{ route('tickets.create') }}" class="btn btn-primary fw-bold">{{ __('Créer une demande') }}</a>
                </x-ui.empty-state>
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="small text-uppercase text-muted">{{ __('Sujet') }}</th>
                            <th class="small text-uppercase text-muted">{{ __('Statut') }}</th>
                            <th class="small text-uppercase text-muted">{{ __('Priorité') }}</th>
                            <th class="small text-uppercase text-muted">{{ __('Mis à jour') }}</th>
                            <th class="small text-uppercase text-muted text-end">{{ __('Action') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($tickets as $ticket)
                            @php
                                $statusLabel = ['open' => __('Ouvert'), 'closed' => __('Fermé')];
                                $prioLabel = ['high' => __('Haute'), 'medium' => __('Moyenne'), 'low' => __('Basse')];
                                $status = $ticket->status ?? 'open';
                                $prio = $ticket->priority ?? 'low';
                            @endphp
                            <tr>
                                <td>
                                    <p class="fw-semibold mb-0">{{ $ticket->subject }}</p>
                                    <p class="small text-muted mb-0">{{ $ticket->messages->count() }} {{ __('message(s)') }}</p>
                                </td>
                                <td>
                                    <x-ui.badge :status="$status" :label="$statusLabel[$status] ?? ucfirst($status)" />
                                </td>
                                <td>
                                    <x-ui.badge :status="$prio" :label="$prioLabel[$prio] ?? ucfirst($prio)" />
                                </td>
                                <td class="small text-muted">{{ $ticket->updated_at->diffForHumans() }}</td>
                                <td class="text-end">
                                    <a href="{{ route('tickets.show', $ticket) }}" class="btn btn-link btn-sm fw-bold text-primary p-0">{{ __('Voir') }} →</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if($tickets->hasPages())
                <div class="p-3 border-top">{{ $tickets->links() }}</div>
            @endif
        @endif
    </div>
@endsection
