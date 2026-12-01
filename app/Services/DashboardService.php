<?php

namespace App\Services;

use App\Models\Document;
use App\Models\Echeance;
use App\Models\Payment;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

class DashboardService
{
    public function __construct(private readonly SubscriptionService $subscriptionService) {}

    public function getAdminStats(): array
    {
        $openRequestStatuses = [
            ServiceRequest::STATUS_PENDING,
            ServiceRequest::STATUS_QUOTED,
            ServiceRequest::STATUS_IN_PROGRESS,
        ];

        return [
            'total_vehicles'   => Vehicle::count(),
            'total_clients'    => User::where('role', 'client')->count(),
            'total_documents'  => Document::count(),
            'total_payments'   => Payment::where('status', 'completed')->count(),
            'count_j30'        => Echeance::where('statut', 'actif')
                ->whereBetween('date_echeance', [now(), now()->addDays(30)])
                ->count(),
            'count_j7'         => Echeance::where('statut', 'actif')
                ->whereBetween('date_echeance', [now(), now()->addDays(7)])
                ->count(),
            'count_today'      => Echeance::where('statut', 'actif')
                ->whereDate('date_echeance', now())
                ->count(),
            'count_expired'    => Echeance::where('statut', 'expiré')->count(),
            'echeances_list'   => Echeance::with(['client', 'vehicle', 'document'])
                ->orderBy('date_echeance', 'asc')
                ->paginate(10),
            'latest_clients'   => User::where('role', 'client')
                ->latest()
                ->take(5)
                ->get(),
            'service_request_summary' => [
                'open' => ServiceRequest::query()
                    ->whereIn('status', $openRequestStatuses)
                    ->count(),
                'pending' => ServiceRequest::query()
                    ->where('status', ServiceRequest::STATUS_PENDING)
                    ->count(),
                'quoted' => ServiceRequest::query()
                    ->where('status', ServiceRequest::STATUS_QUOTED)
                    ->count(),
                'in_progress' => ServiceRequest::query()
                    ->where('status', ServiceRequest::STATUS_IN_PROGRESS)
                    ->count(),
                'unassigned' => ServiceRequest::query()
                    ->whereIn('status', $openRequestStatuses)
                    ->whereNull('partner_id')
                    ->count(),
            ],
            'latest_service_requests' => ServiceRequest::query()
                ->with(['client', 'vehicle', 'partner'])
                ->whereIn('status', $openRequestStatuses)
                ->latest()
                ->take(4)
                ->get(),
            'charts'           => $this->getAdminChartData(),
        ];
    }

    public function getClientStats(User $user): array
    {
        $overallStartedAt = hrtime(true);
        $this->logDashboardStep('getClientStats:start', $user);

        $stepStartedAt = hrtime(true);
        $vehicles = $user->vehicles()
            ->with([
                'documents',
                'reminders' => fn ($query) => $query->orderBy('due_date', 'asc'),
            ])
            ->get();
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
        $documentsNeedingAction = $documents
            ->filter(fn (Document $document) => in_array($document->computed_status, ['expired', 'expiring_soon'], true))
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
            'vehicles_needing_attention' => $vehiclesNeedingAttention,
            'upcoming_echeances'        => $upcomingEcheances,
            'documents_needing_action'  => $documentsNeedingAction,
            'pending_payments'          => $pendingPayments,
            'subscription_card'         => $this->subscriptionService->buildVirtualCard($user),
            'primary_action_kind'       => $this->resolveClientPrimaryActionKind(
                $vehicles,
                $documents,
                $documentsNeedingAction,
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
        Collection $documents,
        Collection $documentsNeedingAction,
        Collection $pendingPayments,
    ): string {
        if ($vehicles->isEmpty()) {
            return 'add_vehicle';
        }

        if ($documents->isEmpty()) {
            return 'add_document';
        }

        if ($documentsNeedingAction->isNotEmpty()) {
            return 'renew_documents';
        }

        if ($pendingPayments->isNotEmpty()) {
            return 'review_payments';
        }

        return 'follow_vehicles';
    }

    private function getAdminChartData(): array
    {
        $months = collect(range(5, 0))->map(fn (int $i) => now()->subMonths($i));

        $monthlyVehicles = $months->map(
            fn ($m) => Vehicle::whereYear('created_at', $m->year)
                ->whereMonth('created_at', $m->month)
                ->count()
        );

        $monthlyClients = $months->map(
            fn ($m) => User::where('role', 'client')
                ->whereYear('created_at', $m->year)
                ->whereMonth('created_at', $m->month)
                ->count()
        );

        $monthlyPayments = $months->map(
            fn ($m) => (int) Payment::where('status', 'completed')
                ->whereYear('created_at', $m->year)
                ->whereMonth('created_at', $m->month)
                ->sum('amount')
        );

        $docValid = Document::query()->validComputed()->count();
        $docExpiring = Document::query()->expiringSoon()->count();
        $docExpired = Document::query()->expired()->count();

        return [
            'labels'           => $months->map(fn ($m) => $m->locale('fr')->isoFormat('MMM YY'))->values()->toArray(),
            'monthly_vehicles' => $monthlyVehicles->values()->toArray(),
            'monthly_clients'  => $monthlyClients->values()->toArray(),
            'monthly_payments' => $monthlyPayments->values()->toArray(),
            'doc_valid'        => $docValid,
            'doc_expiring'     => $docExpiring,
            'doc_expired'      => $docExpired,
        ];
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
