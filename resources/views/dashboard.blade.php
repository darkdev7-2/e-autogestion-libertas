@extends('layouts.client')

@section('header', __('Tableau de Bord'))

@section('breadcrumb')
    <x-breadcrumb :items="[['label' => __('Tableau de Bord')]]" />
@endsection

@section('content')

    {{-- Bannière onboarding --}}
    @if(session('welcome_plan'))
        @php $plan = session('welcome_plan'); @endphp
        @if($plan === 'pro')
            <div class="alert border-0 mb-4 p-0 overflow-hidden" style="background:linear-gradient(135deg,#0f1623 0%,#1e3a5f 100%);">
                <div class="d-flex flex-column flex-sm-row align-items-sm-center gap-3 px-4 py-4">
                    <div class="d-flex align-items-center gap-3 flex-grow-1">
                        <div class="d-flex align-items-center justify-content-center rounded-3 bg-primary bg-opacity-25 flex-shrink-0" style="width:3rem;height:3rem;">
                            <i class="bi bi-stars fs-5 text-warning"></i>
                        </div>
                        <div>
                            <div class="d-flex align-items-center gap-2 mb-1">
                                <span class="fw-bold text-white">{{ __('Bienvenue sur Autosûr — Formule Professionnel') }}</span>
                                <span class="badge text-bg-primary">{{ __('30 jours offerts') }}</span>
                            </div>
                            <p class="small text-white text-opacity-75 mb-0">{{ __('Votre essai gratuit de 30 jours est actif. Ajoutez vos véhicules et profitez de toutes les fonctionnalités Pro.') }}</p>
                        </div>
                    </div>
                    <div class="d-flex gap-2 flex-shrink-0">
                        <a href="{{ route('vehicles.create') }}" class="btn btn-primary btn-sm fw-bold">
                            <i class="bi bi-plus-lg me-1"></i>{{ __('Ajouter un véhicule') }}
                        </a>
                        <a href="{{ route('public.contact') }}" class="btn btn-outline-light btn-sm fw-bold">{{ __("Activer l'abonnement") }}</a>
                    </div>
                </div>
            </div>
        @else
            <div class="alert alert-success d-flex align-items-start gap-3 mb-4">
                <i class="bi bi-check-circle-fill fs-5 flex-shrink-0 mt-1"></i>
                <div class="flex-grow-1">
                    <strong>{{ __('Bienvenue sur Autosûr !') }}</strong>
                    <p class="mb-2 small">{{ __('Votre compte Starter est prêt. Commencez par ajouter votre véhicule pour activer la surveillance automatique de vos documents.') }}</p>
                    <div class="d-flex gap-2 flex-wrap">
                        <a href="{{ route('vehicles.create') }}" class="btn btn-success btn-sm fw-bold">
                            <i class="bi bi-plus-lg me-1"></i>{{ __('Ajouter mon véhicule') }}
                        </a>
                        <a href="{{ route('public.tarifs') }}" class="btn btn-outline-secondary btn-sm fw-bold">{{ __('Passer au Pro') }}</a>
                    </div>
                </div>
            </div>
        @endif
    @endif

    @if(isset($subscriptionCard))
        <div class="card content-card border-0 shadow-sm mb-4 autosur-membership-summary-card">
            <div class="card-body p-4">
                <div class="d-flex flex-column flex-xl-row justify-content-between gap-4 align-items-xl-center">
                    <div class="flex-grow-1">
                        <p class="text-uppercase small fw-bold text-primary mb-2">{{ __('Mon abonnement') }}</p>
                        <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                            <h2 class="h5 fw-bold text-dark mb-0">{{ $subscriptionCard['plan_label'] }}</h2>
                            <span class="badge {{ $subscriptionCard['status_tone'] }}">{{ $subscriptionCard['status_label'] }}</span>
                        </div>
                        <p class="text-muted mb-2">{{ $subscriptionCard['summary'] }}</p>
                        <p class="small text-muted mb-0">
                            {{ __('N° abonné') }}
                            <span class="fw-semibold text-dark">{{ $subscriptionCard['member_code'] }}</span>
                        </p>
                    </div>
                    <div class="d-flex flex-wrap gap-2 flex-shrink-0">
                        <a href="{{ $subscriptionCard['details_route'] }}" class="btn btn-primary fw-bold">
                            {{ $subscriptionCard['details_label'] }}
                        </a>
                        <a href="{{ $subscriptionCard['secondary_route'] }}" class="btn btn-outline-secondary fw-semibold">
                            {{ $subscriptionCard['secondary_label'] }}
                        </a>
                    </div>
                </div>
            </div>
        </div>
    @endif

    @php
        $primaryAction = match ($primaryActionKind) {
            'add_vehicle' => [
                'title' => __('Commencez par ajouter votre premier véhicule'),
                'description' => __('Votre espace est prêt. Ajoutez un véhicule pour activer le suivi des documents, des échéances et des rappels.'),
                'route' => route('vehicles.create'),
                'label' => __('Ajouter un véhicule'),
                'secondary_route' => route('documents.index'),
                'secondary_label' => __('Voir mes documents'),
            ],
            'add_document' => [
                'title' => __('Ajoutez vos premiers documents à suivre'),
                'description' => __('Vos véhicules sont enregistrés. Il manque maintenant les pièces à surveiller pour faire apparaître les échéances utiles.'),
                'route' => route('documents.create'),
                'label' => __('Ajouter un document'),
                'secondary_route' => route('vehicles.index'),
                'secondary_label' => __('Voir mes véhicules'),
            ],
            'renew_documents' => [
                'title' => trans_choice('{1} 1 document demande une action|[2,*] :count documents demandent une action', $actionSummary['documents_needing_action'] ?? 0, ['count' => $actionSummary['documents_needing_action'] ?? 0]),
                'description' => __('Traitez d’abord les pièces expirées ou proches de l’expiration. Le reste du suivi vient ensuite.'),
                'route' => route('documents.index'),
                'label' => __('Voir les documents à renouveler'),
                'secondary_route' => route('client.reminders.index'),
                'secondary_label' => __('Voir les urgences'),
            ],
            'review_payments' => [
                'title' => trans_choice('{1} 1 paiement attend votre validation|[2,*] :count paiements attendent votre validation', $actionSummary['pending_payments'] ?? 0, ['count' => $actionSummary['pending_payments'] ?? 0]),
                'description' => __('Vos documents sont sous contrôle. Finalisez maintenant les règlements en attente pour débloquer les prochaines étapes.'),
                'route' => route('client.payments.index'),
                'label' => __('Voir les paiements'),
                'secondary_route' => route('documents.index'),
                'secondary_label' => __('Voir mes documents'),
            ],
            default => [
                'title' => __('Votre conformité est sous contrôle'),
                'description' => __('Aucune action urgente n’est détectée pour le moment. Utilisez cet espace pour surveiller vos véhicules et garder une vue claire de vos dossiers.'),
                'route' => route('vehicles.index'),
                'label' => __('Suivre mes véhicules'),
                'secondary_route' => route('documents.index'),
                'secondary_label' => __('Voir mes documents'),
            ],
        };
    @endphp

    <div class="row g-4 mb-4">
        <div class="col-xl-8">
            <div class="card content-card border-0 shadow-sm h-100">
                <div class="card-body p-4">
                    <div class="d-flex flex-column flex-lg-row justify-content-between gap-4">
                        <div class="flex-grow-1">
                            <p class="text-uppercase small fw-bold text-primary mb-2">{{ __('À faire maintenant') }}</p>
                            <h2 class="h3 fw-bold text-dark mb-2">{{ $primaryAction['title'] }}</h2>
                            <p class="text-muted mb-0">{{ $primaryAction['description'] }}</p>
                        </div>
                        <div class="d-flex flex-column gap-2 flex-shrink-0">
                            <a href="{{ $primaryAction['route'] }}" class="btn btn-primary fw-bold">
                                {{ $primaryAction['label'] }}
                            </a>
                            <a href="{{ $primaryAction['secondary_route'] }}" class="btn btn-outline-secondary fw-semibold">
                                {{ $primaryAction['secondary_label'] }}
                            </a>
                        </div>
                    </div>

                    <div class="row g-3 mt-1">
                        <div class="col-md-4">
                            <div class="border rounded-3 bg-light px-3 py-3 h-100">
                                <p class="small text-muted text-uppercase fw-semibold mb-1">{{ __('À renouveler') }}</p>
                                <p class="h4 fw-bold text-dark mb-1">{{ $actionSummary['documents_needing_action'] ?? 0 }}</p>
                                <p class="small text-muted mb-0">{{ __('Documents à traiter') }}</p>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="border rounded-3 bg-light px-3 py-3 h-100">
                                <p class="small text-muted text-uppercase fw-semibold mb-1">{{ __('À payer') }}</p>
                                <p class="h4 fw-bold text-dark mb-1">{{ $actionSummary['pending_payments'] ?? 0 }}</p>
                                <p class="small text-muted mb-0">{{ __('Paiements à traiter') }}</p>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="border rounded-3 bg-light px-3 py-3 h-100">
                                <p class="small text-muted text-uppercase fw-semibold mb-1">{{ __('Urgences') }}</p>
                                <p class="h4 fw-bold text-dark mb-1">{{ $actionSummary['vehicles_needing_attention'] ?? 0 }}</p>
                                <p class="small text-muted mb-0">{{ __('Véhicules avec alerte') }}</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-4">
            <div class="card content-card border-0 shadow-sm h-100">
                <div class="card-body p-4">
                    <p class="text-uppercase small fw-bold text-primary mb-3">{{ __('Vue rapide') }}</p>
                    <dl class="autosur-overview-list mb-0">
                        <div>
                            <dt>{{ __('Pièces suivies') }}</dt>
                            <dd>{{ $totalDocuments }}</dd>
                        </div>
                        <div>
                            <dt>{{ __('Documents en règle') }}</dt>
                            <dd>{{ $docValid }}</dd>
                        </div>
                        <div>
                            <dt>{{ __('Bientôt expirés') }}</dt>
                            <dd>{{ $docExpiring }}</dd>
                        </div>
                        <div>
                            <dt>{{ __('Expirés') }}</dt>
                            <dd>{{ $docExpired }}</dd>
                        </div>
                    </dl>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">

        <div class="col-lg-8">
            <div class="row g-4">
                <div class="col-12">
                    <div class="card content-card table-card">
                        <div class="card-header autosur-section-head d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2">
                            <div>
                                <h5 class="card-title float-none mb-0 fw-bold">{{ __('Documents à traiter') }}</h5>
                                <p class="small text-muted mb-0">{{ __('Les pièces qui demandent votre prochaine action.') }}</p>
                            </div>
                            <a href="{{ route('documents.index') }}" class="btn btn-outline-secondary btn-sm fw-semibold">{{ __('Tout voir') }}</a>
                        </div>
                        @if($documentsNeedingAction->isEmpty())
                            <div class="card-body py-5">
                                <x-ui.empty-state
                                    :title="__('Aucun document urgent pour le moment.')"
                                    :description="__('Vos documents critiques ou proches de l’expiration apparaîtront ici en priorité.')"
                                    icon="bi-check2-circle"
                                >
                                    <a href="{{ route('documents.create') }}" class="btn btn-primary btn-sm fw-bold">
                                        <i class="bi bi-plus-lg me-1"></i>{{ __('Ajouter un document') }}
                                    </a>
                                </x-ui.empty-state>
                            </div>
                        @else
                            <div class="list-group list-group-flush autosur-action-list">
                                @foreach($documentsNeedingAction->take(5) as $document)
                                    @php
                                        $status = $document->computed_status;
                                        $expiryDate = $document->expiry_date?->timezone('Africa/Porto-Novo');
                                    @endphp
                                    <div class="list-group-item">
                                        <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
                                            <div class="min-w-0">
                                                <div class="d-flex align-items-center flex-wrap gap-2 mb-1">
                                                    <p class="fw-semibold mb-0 text-capitalize">{{ __($document->type) }}</p>
                                                    <x-ui.badge :status="$status" />
                                                </div>
                                                <p class="small text-muted mb-1">
                                                    {{ $document->vehicle?->immatriculation ? strtoupper($document->vehicle->immatriculation) . ' · ' : '' }}
                                                    {{ $document->title ?: __('Document sans libellé') }}
                                                </p>
                                                <p class="small mb-0 {{ $status === 'expired' ? 'text-danger' : 'text-muted' }}">
                                                    @if($expiryDate)
                                                        {{ $status === 'expired'
                                                            ? __('Expiré depuis le :date', ['date' => $expiryDate->format('d/m/Y')])
                                                            : __('Expire le :date', ['date' => $expiryDate->format('d/m/Y')]) }}
                                                    @else
                                                        {{ __('Date d’expiration non renseignée') }}
                                                    @endif
                                                </p>
                                            </div>
                                            <div class="d-flex flex-wrap gap-2 flex-shrink-0">
                                                <a href="{{ route('documents.renew', $document) }}" class="btn btn-primary btn-sm fw-bold">{{ __('Renouveler') }}</a>
                                                <a href="{{ route('documents.show', $document) }}" class="btn btn-outline-secondary btn-sm fw-semibold">{{ __('Voir le détail') }}</a>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                            <div class="card-footer bg-white">
                                <a href="{{ route('documents.create') }}" class="small fw-semibold text-primary">{{ __('Ajouter une nouvelle pièce') }} →</a>
                            </div>
                        @endif
                    </div>
                </div>

                <div class="col-12">
                    <div class="card content-card table-card">
                        <div class="card-header autosur-section-head d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2">
                            <div>
                                <h5 class="card-title float-none mb-0 fw-bold">{{ __('Prochaines échéances') }}</h5>
                                <p class="small text-muted mb-0">{{ __('Les prochaines dates à surveiller sur vos dossiers actifs.') }}</p>
                            </div>
                            <a href="{{ route('client.reminders.index') }}" class="btn btn-link btn-sm text-decoration-none">{{ __('Voir tout') }}</a>
                        </div>
                        @if($upcomingEcheances->isEmpty())
                            <div class="card-body d-flex align-items-center gap-3">
                                <div class="d-flex align-items-center justify-content-center rounded-3 bg-success bg-opacity-10 flex-shrink-0" style="width:2.5rem;height:2.5rem;">
                                    <i class="bi bi-check-circle-fill text-success"></i>
                                </div>
                                <div>
                                    <p class="fw-semibold mb-0">{{ __('Tout est à jour !') }}</p>
                                    <p class="small text-muted mb-0">{{ __("Aucune alerte d'échéance à venir.") }}</p>
                                </div>
                            </div>
                        @else
                            <div class="table-responsive">
                                <table class="table align-middle mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th class="small text-uppercase text-muted">{{ __('Document') }}</th>
                                            <th class="small text-uppercase text-muted">{{ __('Véhicule') }}</th>
                                            <th class="small text-uppercase text-muted">{{ __('Échéance') }}</th>
                                            <th class="small text-uppercase text-muted text-end">{{ __('Statut') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($upcomingEcheances as $echeance)
                                            @php
                                                $date      = \Carbon\Carbon::parse($echeance->date_echeance);
                                                $diff      = $date->diffInDays(now());
                                                $isExpired = $date->isPast();
                                                $isUrgent  = !$isExpired && $diff <= 7;
                                            @endphp
                                            <tr>
                                                <td>
                                                    <p class="fw-semibold mb-0 text-capitalize small">
                                                        {{ __($echeance->document->type) }}
                                                    </p>
                                                    @if($echeance->document->title)
                                                        <p class="text-muted mb-0 small">{{ $echeance->document->title }}</p>
                                                    @endif
                                                </td>
                                                <td><code class="small">{{ strtoupper($echeance->vehicle->immatriculation ?? '—') }}</code></td>
                                                <td class="small text-muted">{{ $date->timezone('Africa/Porto-Novo')->format('d/m/Y') }}</td>
                                                <td class="text-end">
                                                    @if($isExpired)
                                                        <x-ui.badge status="expired" :label="__('Expiré')" />
                                                    @elseif($isUrgent)
                                                        <x-ui.badge status="danger" :label="'J-' . $diff" />
                                                    @else
                                                        <x-ui.badge status="warning" :label="'J-' . $diff" />
                                                    @endif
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

        <div class="col-lg-4">
            <div class="card content-card mb-4">
                <div class="card-header">
                    <h5 class="fw-bold mb-1">{{ __('Paiements à traiter') }}</h5>
                    <p class="small text-muted mb-0">{{ __('Les règlements qui demandent encore votre attention.') }}</p>
                </div>
                <div class="card-body">
                    @if($pendingPayments->isEmpty())
                        <x-ui.empty-state
                            :title="__('Aucun paiement en attente.')"
                            :description="__('Les paiements qui demandent une action apparaîtront ici.')"
                            icon="bi-credit-card"
                        />
                    @else
                        <div class="d-flex flex-column gap-3">
                            @foreach($pendingPayments->take(3) as $payment)
                                <div class="autosur-side-item">
                                    <div class="d-flex justify-content-between align-items-start gap-3">
                                        <div class="min-w-0">
                                            <p class="fw-semibold mb-1 text-dark">{{ $payment->description }}</p>
                                            <p class="small text-muted mb-0">
                                                {{ number_format((float) $payment->amount, 0, ',', ' ') }} {{ $payment->currency }}
                                                @if($payment->reminder?->vehicle?->immatriculation)
                                                    · {{ strtoupper($payment->reminder->vehicle->immatriculation) }}
                                                @endif
                                            </p>
                                        </div>
                                        <x-ui.badge :status="$payment->status" />
                                    </div>
                                    <div class="mt-2">
                                        <a href="{{ route('client.payments.show', $payment) }}" class="small fw-semibold text-primary">{{ __('Voir le détail') }} →</a>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
                <div class="card-footer bg-white">
                    <a href="{{ route('client.payments.index') }}" class="small fw-semibold text-primary">{{ __('Voir tous les paiements') }} →</a>
                </div>
            </div>

            <div class="card content-card mb-4">
                <div class="card-header">
                    <h5 class="fw-bold mb-1">{{ __('Véhicules sous surveillance') }}</h5>
                    <p class="small text-muted mb-0">{{ __('Un accès rapide aux dossiers qui demandent une attention particulière.') }}</p>
                </div>
                <div class="card-body">
                    @if($vehiclesNeedingAttention->isEmpty())
                        <x-ui.empty-state
                            :title="__('Aucun véhicule à risque actuellement.')"
                            :description="__('Vos véhicules avec documents critiques ou bientôt expirés apparaîtront ici.')"
                            icon="bi-car-front"
                        />
                    @else
                        <div class="d-flex flex-column gap-3">
                            @foreach($vehiclesNeedingAttention->take(4) as $vehicle)
                                <div class="autosur-side-item">
                                    <div class="d-flex justify-content-between align-items-start gap-3">
                                        <div class="min-w-0">
                                            <p class="fw-semibold mb-1 text-dark">{{ $vehicle->make }} {{ $vehicle->model }}</p>
                                            <p class="small text-muted mb-0">{{ strtoupper($vehicle->immatriculation) }}</p>
                                        </div>
                                        @if(($vehicle->expired_documents_count ?? 0) > 0)
                                            <x-ui.badge status="expired" :label="__(':count expiré(s)', ['count' => $vehicle->expired_documents_count])" />
                                        @else
                                            <x-ui.badge status="warning" :label="__(':count bientôt', ['count' => $vehicle->expiring_documents_count])" />
                                        @endif
                                    </div>
                                    <div class="mt-2">
                                        <a href="{{ route('vehicles.show', $vehicle) }}" class="small fw-semibold text-primary">{{ __('Ouvrir le dossier') }} →</a>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
                <div class="card-footer bg-white">
                    <a href="{{ route('vehicles.index') }}" class="small fw-semibold text-primary">{{ __('Voir tous les véhicules') }} →</a>
                </div>
            </div>

        </div>

    </div>
@endsection
