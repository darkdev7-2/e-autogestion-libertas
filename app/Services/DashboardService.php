<?php

namespace App\Services;

use App\Models\Document;
use App\Models\Echeance;
use App\Models\Payment;
use App\Models\PublicServiceRequest;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Models\Vehicle;
use App\Support\AdminDashboardPeriod;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

class DashboardService
{
    public function __construct(private readonly SubscriptionService $subscriptionService) {}

    public function getAdminStats(?AdminDashboardPeriod $period = null): array
    {
        $period ??= AdminDashboardPeriod::fromFilters();
        $activity = $this->getAdminActivity($period);
        $today = now(config('libertas.timezone_display'))->startOfDay();
        $documentStatus = Document::query()->active()
            ->selectRaw("CASE
                WHEN expiry_date IS NULL OR expiry_date > ? THEN 'valid'
                WHEN expiry_date < ? THEN 'expired'
                ELSE 'expiring'
            END AS validity, COUNT(*) AS total", [
                $today->copy()->addDays(config('libertas.expiry_warning_days', 30))->toDateString(),
                $today->toDateString(),
            ])->groupBy('validity')->pluck('total', 'validity');
        $operations = $this->getBackofficeOperations($period->query());

        return $operations + [
            'activity_summary' => $activity['summary'],
            'document_status' => [
                'valid' => (int) $documentStatus->get('valid', 0),
                'expiring' => (int) $documentStatus->get('expiring', 0),
                'expired' => (int) $documentStatus->get('expired', 0),
            ],
            'latest_clients' => User::where('role', 'client')
                ->where('created_at', '>=', $period->start->utc())
                ->where('created_at', '<', $period->end->addDay()->utc())
                ->latest()->orderByDesc('id')->take(5)->get(),
            'charts' => $activity['charts'],
        ];
    }

    public function getBackofficeOperations(array $filters = []): array
    {
        $today = now(config('libertas.timezone_display'))->startOfDay();
        $activeDeadlines = Echeance::query()->active();
        $openRequestStatuses = [
            ServiceRequest::STATUS_PENDING,
            ServiceRequest::STATUS_IN_PROGRESS,
            ServiceRequest::STATUS_QUOTED,
        ];

        return [
            'count_j30' => (clone $activeDeadlines)
                ->whereBetween('date_echeance', [$today->toDateString(), $today->copy()->addDays(30)->toDateString()])
                ->count(),
            'count_j7'         => (clone $activeDeadlines)
                ->whereBetween('date_echeance', [$today->toDateString(), $today->copy()->addDays(7)->toDateString()])
                ->count(),
            'count_today'      => (clone $activeDeadlines)->where('date_echeance', $today->toDateString())->count(),
            'count_expired'    => Echeance::query()->expired()
                ->orWhere(fn ($query) => $query->active()->where('date_echeance', '<', $today->toDateString()))
                ->count(),
            'echeances_list'   => Echeance::with(['client', 'vehicle', 'document'])
                ->whereIn('statut', ['actif', 'expiré'])
                ->where('date_echeance', '<=', $today->copy()->addDays(30)->toDateString())
                ->orderByRaw("CASE WHEN statut = 'actif' AND date_echeance >= ? THEN 0 ELSE 1 END", [$today->toDateString()])
                ->orderBy('date_echeance')->orderBy('id')
                ->paginate(5)->appends($filters)->fragment('echeances-prioritaires'),
            'service_request_summary' => [
                'open' => ServiceRequest::query()
                    ->whereIn('status', $openRequestStatuses)
                    ->count(),
                'pending' => ServiceRequest::query()
                    ->where('status', ServiceRequest::STATUS_PENDING)
                    ->count(),
                'in_progress' => ServiceRequest::query()
                    ->where('status', ServiceRequest::STATUS_IN_PROGRESS)
                    ->count(),
            ],
            'latest_service_requests' => ServiceRequest::query()
                ->with(['client', 'partner', 'publicServiceRequest'])
                ->whereIn('status', $openRequestStatuses)
                ->orderByRaw('CASE status WHEN ? THEN 0 WHEN ? THEN 1 ELSE 2 END', [
                    ServiceRequest::STATUS_PENDING,
                    ServiceRequest::STATUS_IN_PROGRESS,
                ])
                ->oldest()->orderBy('id')
                ->take(5)
                ->get(),
        ];
    }

    public function getClientStats(User $user): array
    {
        $overallStartedAt = hrtime(true);
        $this->logDashboardStep('getClientStats:start', $user);

        $stepStartedAt = hrtime(true);
        $vehicles = $user->vehicles()
            ->with([
                'documents' => fn ($query) => $query->where('user_id', $user->id),
                'reminders' => fn ($query) => $query->orderBy('due_date', 'asc'),
            ])
            ->get();
        $approvedVehicleId = $user->approvedCommercialSubmission()->value('vehicle_id');
        $activeVehicles = $vehicles->where('statut', 'actif')
            ->sortByDesc(fn (Vehicle $vehicle) => $vehicle->id == $approvedVehicleId)->values();
        $vehicleForDocument = $activeVehicles->first(fn (Vehicle $vehicle) => $vehicle->documents->where('status', '!=', 'archived')->isEmpty());
        $this->logDashboardStep('vehicles:loaded', $user, [
            'duration_ms' => $this->elapsedMilliseconds($stepStartedAt),
            'count' => $vehicles->count(),
        ]);

        $stepStartedAt = hrtime(true);
        $documents = Document::query()
            ->where('user_id', $user->id)
            ->with('vehicle')
            ->get()
            ->sortBy(fn (Document $document) => $document->expiry_date?->timestamp ?? PHP_INT_MAX)
            ->values();
        $this->logDashboardStep('documents:loaded', $user, [
            'duration_ms' => $this->elapsedMilliseconds($stepStartedAt),
            'count' => $documents->count(),
        ]);

        $stepStartedAt = hrtime(true);
        $documentsNeedingAction = $activeVehicles->flatMap(fn (Vehicle $vehicle) => Document::currentByVehicleType($vehicle->documents)
            ->map(fn (Document $document) => $document->setRelation('vehicle', $vehicle))->values())
            ->filter(fn (Document $document) => in_array($document->computed_status, ['expired', 'expiring_soon'], true))
            ->sortBy(fn (Document $document) => $document->expiry_date?->timestamp ?? PHP_INT_MAX)
            ->values();
        $this->logDashboardStep('documents:needing-action', $user, [
            'duration_ms' => $this->elapsedMilliseconds($stepStartedAt),
            'count' => $documentsNeedingAction->count(),
        ]);

        $stepStartedAt = hrtime(true);
        $pendingPayments = Payment::query()
            ->where('user_id', $user->id)
            ->whereIn('status', ['pending', 'failed'])
            ->with(['reminder.document', 'reminder.vehicle'])
            ->latest()
            ->get();
        $readyQuote = $user->serviceRequests()->where('status', ServiceRequest::STATUS_QUOTED)
            ->where(fn (Builder $query) => $query->where('amount', '>', 0)->orWhere(fn (Builder $included) => $included
                ->where('amount', 0)->whereNotNull('quote_plan_label')->where('quote_service_fee', 0)))
            ->oldest()->orderBy('id')->first();
        $ongoingRequests = $user->serviceRequests()->whereIn('status', [
            ServiceRequest::STATUS_PENDING,
            ServiceRequest::STATUS_QUOTED,
            ServiceRequest::STATUS_IN_PROGRESS,
        ])->latest()->orderByDesc('id')->limit(3)->get();
        $this->logDashboardStep('payments:loaded', $user, [
            'duration_ms' => $this->elapsedMilliseconds($stepStartedAt),
            'count' => $pendingPayments->count(),
        ]);

        $stepStartedAt = hrtime(true);
        $upcomingEcheances = Echeance::query()
            ->where('client_id', $user->id)
            ->where('statut', 'actif')
            ->with(['vehicle', 'document'])
            ->orderBy('date_echeance', 'asc')
            ->limit(6)
            ->get();
        $this->logDashboardStep('echeances:loaded', $user, [
            'duration_ms' => $this->elapsedMilliseconds($stepStartedAt),
            'count' => $upcomingEcheances->count(),
        ]);

        $stepStartedAt = hrtime(true);
        $vehicles->each(function (Vehicle $vehicle): void {
            $expired = $vehicle->documents->filter(fn (Document $document) => $document->computed_status === 'expired')->count();
            $expiringSoon = $vehicle->documents->filter(fn (Document $document) => $document->computed_status === 'expiring_soon')->count();

            $vehicle->setAttribute('expired_documents_count', $expired);
            $vehicle->setAttribute('expiring_documents_count', $expiringSoon);
            $vehicle->setAttribute('urgent_documents_count', $expired + $expiringSoon);
        });
        $this->logDashboardStep('vehicles:annotated', $user, [
            'duration_ms' => $this->elapsedMilliseconds($stepStartedAt),
        ]);

        $stepStartedAt = hrtime(true);
        $vehiclesNeedingAttention = $vehicles
            ->filter(fn (Vehicle $vehicle) => ($vehicle->urgent_documents_count ?? 0) > 0)
            ->sortByDesc(
                fn (Vehicle $vehicle) => (($vehicle->expired_documents_count ?? 0) * 1000)
                    + ($vehicle->expiring_documents_count ?? 0)
            )
            ->values();
        $this->logDashboardStep('vehicles:needs-attention', $user, [
            'duration_ms' => $this->elapsedMilliseconds($stepStartedAt),
            'count' => $vehiclesNeedingAttention->count(),
        ]);

        $result = [
            'vehicles'                  => $vehicles,
            'vehicle_summaries'         => $activeVehicles
                ->map(fn (Vehicle $vehicle) => [
                    'vehicle' => $vehicle,
                    'deadline_documents' => Document::currentByVehicleType(
                        $vehicle->documents,
                    )->only(['assurance', 'tvm', 'visite_technique']),
                ]),
            'approved_vehicle_id'       => $approvedVehicleId,
            'vehicle_for_document'      => $vehicleForDocument,
            'ready_quote'               => $readyQuote,
            'ongoing_requests'          => $ongoingRequests,
            'vehicles_needing_attention' => $vehiclesNeedingAttention,
            'upcoming_echeances'        => $upcomingEcheances,
            'documents_needing_action'  => $documentsNeedingAction,
            'pending_payments'          => $pendingPayments,
            'subscription_card'         => $this->subscriptionService->buildVirtualCard($user),
            'primary_action_kind'       => $this->resolveClientPrimaryActionKind(
                $activeVehicles,
                $vehicleForDocument,
                $documentsNeedingAction,
                $readyQuote,
                $pendingPayments,
            ),
            'action_summary'            => [
                'vehicles' => $vehicles->count(),
                'documents' => $documents->count(),
                'expired_documents' => $documents->where('computed_status', 'expired')->count(),
                'expiring_documents' => $documents->where('computed_status', 'expiring_soon')->count(),
                'documents_needing_action' => $documentsNeedingAction->count(),
                'pending_payments' => $pendingPayments->count(),
                'vehicles_needing_attention' => $vehiclesNeedingAttention->count(),
            ],
            'total_documents'    => $documents->count(),
            'doc_valid'          => $documents->where('computed_status', 'valid')->count(),
            'doc_expiring'       => $documents->where('computed_status', 'expiring_soon')->count(),
            'doc_expired'        => $documents->where('computed_status', 'expired')->count(),
        ];

        $this->logDashboardStep('getClientStats:complete', $user, [
            'duration_ms' => $this->elapsedMilliseconds($overallStartedAt),
            'primary_action_kind' => $result['primary_action_kind'],
        ]);

        return $result;
    }

    private function resolveClientPrimaryActionKind(
        Collection $vehicles,
        ?Vehicle $vehicleForDocument,
        Collection $documentsNeedingAction,
        ?ServiceRequest $readyQuote,
        Collection $pendingPayments,
    ): string {
        if ($documentsNeedingAction->isNotEmpty()) {
            return 'renew_documents';
        }

        if ($readyQuote !== null) {
            return 'review_quote';
        }

        if ($pendingPayments->isNotEmpty()) {
            return 'review_payments';
        }

        if ($vehicles->isEmpty()) {
            return 'add_vehicle';
        }

        if ($vehicleForDocument !== null) {
            return 'add_document';
        }

        return 'follow_vehicles';
    }

    private function getAdminActivity(AdminDashboardPeriod $period): array
    {
        $buckets = $period->chartBuckets();
        $clients = $this->activityCounts(User::where('role', 'client'), $buckets);
        $vehicles = $this->activityCounts(Vehicle::query(), $buckets);
        $accountRequests = $this->activityCounts(ServiceRequest::whereNull('public_service_request_id'), $buckets);
        $publicRequests = $this->activityCounts(PublicServiceRequest::query(), $buckets);
        $requests = array_map(fn (int $account, int $public): int => $account + $public, $accountRequests, $publicRequests);
        $payments = $this->bucketedActivity($this->confirmedAdminPayments(), 'COALESCE(paid_at, created_at)', $buckets)
            ->selectRaw('COUNT(*) AS total, SUM(amount) AS gross')->get()->keyBy('bucket');
        $gross = array_map(fn (int $bucket): float => (float) ($payments->get($bucket)->gross ?? 0), array_keys($buckets));

        return [
            'summary' => [
                'clients' => array_sum($clients),
                'vehicles' => array_sum($vehicles),
                'requests' => array_sum($requests),
                'documents' => Document::query()->where('created_at', '>=', $period->start->utc())
                    ->where('created_at', '<', $period->end->addDay()->utc())->count(),
                'payments' => (int) $payments->sum('total'),
                'gross' => round(array_sum($gross), 2),
            ],
            'charts' => [
                'labels' => array_column($buckets, 'label'),
                'new_clients' => $clients,
                'new_vehicles' => $vehicles,
                'new_requests' => $requests,
                'gross_payments' => $gross,
            ],
        ];
    }

    private function activityCounts(Builder $query, array $buckets): array
    {
        $counts = $this->bucketedActivity($query, 'created_at', $buckets)
            ->selectRaw('COUNT(*) AS total')->pluck('total', 'bucket');

        return array_map(fn (int $bucket): int => (int) $counts->get($bucket, 0), array_keys($buckets));
    }

    private function bucketedActivity(Builder $query, string $dateColumn, array $buckets): Builder
    {
        $cases = $bindings = [];
        // The range in WHERE excludes later rows, so each CASE only needs its upper bound.
        foreach ($buckets as $index => $bucket) {
            $cases[] = "WHEN $dateColumn < ? THEN $index";
            $bindings[] = $bucket['end'];
        }

        return $query->whereRaw("$dateColumn >= ? AND $dateColumn < ?", [$buckets[0]['start'], end($bindings)])
            ->selectRaw('CASE '.implode(' ', $cases).' END AS bucket', $bindings)
            ->groupBy('bucket');
    }

    private function confirmedAdminPayments(): Builder
    {
        return Payment::query()->where('currency', 'XOF')
            ->where(fn ($query) => $query->whereNull('gateway_environment')->orWhere('gateway_environment', 'live'))
            ->where(fn ($query) => $query->where('status', 'completed')
                ->orWhere(fn ($query) => $query->whereIn('status', ['approved', 'refunded'])->whereNotNull('paid_at')));
    }

    /**
     * @param array<string, mixed> $context
     */
    private function logDashboardStep(string $step, User $user, array $context = []): void
    {
        Log::info('[DEBUG-dash500] Client dashboard step.', array_merge([
            'step' => $step,
            'user_id' => $user->id,
            'email' => $user->email,
        ], $context));
    }

    private function elapsedMilliseconds(int $startedAt): float
    {
        return round((hrtime(true) - $startedAt) / 1_000_000, 2);
    }
}
