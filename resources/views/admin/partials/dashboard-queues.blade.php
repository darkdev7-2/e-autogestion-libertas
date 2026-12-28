<div class="dashboard-columns">
    <section class="dashboard-card" aria-labelledby="dashboard-requests-title">
        <header class="dashboard-card-header">
            <div>
                <h2 id="dashboard-requests-title">{{ __('admin_dashboard.requests') }}</h2>
                <p>{{ trans_choice('admin_dashboard.open_requests', $requestSummary['open']) }}</p>
            </div>
            <a class="dashboard-button" href="{{ route('admin.requests.index') }}">
                {{ __('admin_dashboard.all_requests') }} <i class="bi bi-arrow-right" aria-hidden="true"></i>
            </a>
        </header>
        @if ($latestServiceRequests->isNotEmpty())
            <ul class="dashboard-list" aria-label="{{ __('admin_dashboard.requests') }}">
                @foreach ($latestServiceRequests as $serviceRequest)
                    <li class="dashboard-request-row">
                        <div class="dashboard-list-main">
                            <span class="dashboard-list-title"><x-request.type-label :type="$serviceRequest->type_prestation" /></span>
                            <span class="dashboard-meta">{{ $serviceRequest->referenceNumber() }} · {{ $serviceRequest->publicContactName() ?? __('Client inconnu') }}</span>
                        </div>
                        <div class="dashboard-request-status">
                            <x-request.status-badge :status="$serviceRequest->status" :no-charge="$serviceRequest->hasNoChargeQuote()" />
                            <span class="dashboard-meta">{{ $serviceRequest->partner?->name ?? __('admin_dashboard.unassigned') }}</span>
                        </div>
                        @can('view', $serviceRequest)
                            <a class="dashboard-row-link" href="{{ route('admin.requests.show', $serviceRequest) }}"
                               aria-label="{{ __('admin_dashboard.open_request', ['reference' => $serviceRequest->referenceNumber()]) }}">
                                <i class="bi bi-chevron-right" aria-hidden="true"></i>
                            </a>
                        @endcan
                    </li>
                @endforeach
            </ul>
        @else
            <div class="dashboard-empty">
                <i class="bi bi-inbox" aria-hidden="true"></i>
                <p>{{ __('admin_dashboard.no_requests') }}</p>
            </div>
        @endif
    </section>

    <section class="dashboard-card" id="echeances-prioritaires" aria-labelledby="dashboard-deadlines-title">
        <header class="dashboard-card-header">
            <div>
                <h2 id="dashboard-deadlines-title">{{ __('admin_dashboard.deadlines') }}</h2>
                <p>{{ __('admin_dashboard.deadline_period') }}</p>
            </div>
            <a class="dashboard-button" href="{{ route('admin.documents.index') }}">{{ __('admin_dashboard.all_documents') }}</a>
        </header>
        @if ($echeancesList->isNotEmpty())
            <ul class="dashboard-list">
                @foreach ($echeancesList as $echeance)
                    @php
                        $date = $echeance->date_echeance;
                        $isOverdue = $date->toDateString() < $today->toDateString() || $echeance->statut === 'expiré';
                        $tone = $isOverdue ? 'danger' : ($date->toDateString() <= $weekEnd->toDateString() ? 'warning' : 'neutral');
                    @endphp
                    <li class="dashboard-deadline-row">
                        <div class="dashboard-list-main">
                            @if ($echeance->document)
                                <a class="dashboard-list-title dashboard-document-link" href="{{ route('admin.documents.show', $echeance->document) }}">
                                    {{ $echeance->document->title ?: __('Document') }}
                                </a>
                            @else
                                <span class="dashboard-list-title">{{ __('Document') }}</span>
                            @endif
                            <span class="dashboard-meta">
                                {{ $echeance->client?->name ?? __('Client inconnu') }}
                                @if ($echeance->vehicle?->immatriculation) · {{ $echeance->vehicle->immatriculation }} @endif
                            </span>
                        </div>
                        <time class="dashboard-deadline-date dashboard-tone-{{ $tone }}" datetime="{{ $date->toDateString() }}">
                            @if ($isOverdue)<i class="bi bi-exclamation-circle" aria-hidden="true"></i><span class="visually-hidden">{{ __('admin_dashboard.overdue') }}</span>@endif
                            {{ $date->locale(app()->getLocale())->isoFormat('D MMM YYYY') }}
                        </time>
                        @if ($echeance->document)
                            @can('update', $echeance->document)
                                <form method="POST" action="{{ route('admin.documents.regenerate-echeances', $echeance->document) }}"
                                      data-confirm="{{ __('Recalculer les échéances pour ce document ?') }}" onsubmit="return confirm(this.dataset.confirm)">
                                    @csrf
                                    <button type="submit" class="dashboard-row-link" title="{{ __('Recalculer') }}" aria-label="{{ __('Recalculer') }}">
                                        <i class="bi bi-arrow-clockwise" aria-hidden="true"></i>
                                    </button>
                                </form>
                            @endcan
                        @endif
                    </li>
                @endforeach
            </ul>
            @if ($echeancesList->hasPages())
                <div class="dashboard-card-footer">{{ $echeancesList->links('pagination::simple-bootstrap-5') }}</div>
            @endif
        @else
            <div class="dashboard-empty">
                <i class="bi bi-calendar-check" aria-hidden="true"></i>
                <p>{{ __('admin_dashboard.no_deadlines') }}</p>
            </div>
        @endif
    </section>
</div>
