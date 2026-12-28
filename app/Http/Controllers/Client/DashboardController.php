<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\DashboardService;
use Illuminate\Support\Facades\Log;
use Throwable;

class DashboardController extends Controller
{
    public function __construct(private readonly DashboardService $dashboardService) {}

    public function index(): \Illuminate\Contracts\View\View
    {
        $this->authorize('viewClientDashboard', User::class);

        /** @var User $user */
        $user = auth()->user();
        $startedAt = hrtime(true);

        Log::info('[DEBUG-dash500] Client dashboard request started.', [
            'user_id' => $user->id,
            'email' => $user->email,
            'route' => request()->path(),
        ]);

        try {
            $stats = $this->dashboardService->getClientStats($user);
        } catch (Throwable $exception) {
            Log::error('[DEBUG-dash500] Client dashboard request failed.', [
                'user_id' => $user->id,
                'email' => $user->email,
                'duration_ms' => round((hrtime(true) - $startedAt) / 1_000_000, 2),
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
            ]);

            throw $exception;
        }

        Log::info('[DEBUG-dash500] Client dashboard request completed.', [
            'user_id' => $user->id,
            'email' => $user->email,
            'duration_ms' => round((hrtime(true) - $startedAt) / 1_000_000, 2),
        ]);

        return view('dashboard', [
            'vehicleSummaries'         => $stats['vehicle_summaries'],
            'approvedVehicleId'        => $stats['approved_vehicle_id'],
            'vehicleForDocument'       => $stats['vehicle_for_document'],
            'readyQuote'               => $stats['ready_quote'],
            'ongoingRequests'         => $stats['ongoing_requests'],
            'vehiclesNeedingAttention' => $stats['vehicles_needing_attention'],
            'upcomingEcheances'        => $stats['upcoming_echeances'],
            'documentsNeedingAction'   => $stats['documents_needing_action'],
            'pendingPayments'          => $stats['pending_payments'],
            'subscriptionCard'         => $stats['subscription_card'],
            'primaryActionKind'        => $stats['primary_action_kind'],
            'actionSummary'            => $stats['action_summary'],
        ]);
    }
}
