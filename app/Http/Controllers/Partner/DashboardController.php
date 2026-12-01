<?php

namespace App\Http\Controllers\Partner;

use App\Http\Controllers\Controller;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewPartnerDashboard', User::class);

        $user = Auth::user();
        $vehicles = $user->assignedVehicles()->with(['user', 'documents'])->get();
        $assignedVehicleIds = $vehicles->modelKeys();
        $openStatuses = [
            ServiceRequest::STATUS_PENDING,
            ServiceRequest::STATUS_QUOTED,
            ServiceRequest::STATUS_IN_PROGRESS,
        ];

        $requestQuery = ServiceRequest::query()
            ->where(function ($query) use ($user, $assignedVehicleIds): void {
                $query->where('partner_id', $user->id);

                if ($assignedVehicleIds !== []) {
                    $query->orWhereIn('vehicle_id', $assignedVehicleIds);
                }
            });

        $requestSummary = [
            'open' => (clone $requestQuery)
                ->whereIn('status', $openStatuses)
                ->count(),
            'pending' => (clone $requestQuery)
                ->where('status', ServiceRequest::STATUS_PENDING)
                ->count(),
            'quoted' => (clone $requestQuery)
                ->where('status', ServiceRequest::STATUS_QUOTED)
                ->count(),
            'in_progress' => (clone $requestQuery)
                ->where('status', ServiceRequest::STATUS_IN_PROGRESS)
                ->count(),
        ];

        $requests = (clone $requestQuery)
            ->with(['client', 'vehicle'])
            ->whereIn('status', $openStatuses)
            ->latest()
            ->take(6)
            ->get();

        return view('partner.dashboard', compact('vehicles', 'requests', 'requestSummary'));
    }
}
