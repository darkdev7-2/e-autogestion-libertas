<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\DashboardService;

class DashboardController extends Controller
{
    public function __construct(private readonly DashboardService $dashboardService) {}

    public function index(): \Illuminate\Contracts\View\View
    {
        $this->authorize('viewBackofficeDashboard', User::class);

        $stats = $this->dashboardService->getAdminStats();

        return view('admin.dashboard', [
            'totalVehicles'   => $stats['total_vehicles'],
            'totalClients'    => $stats['total_clients'],
            'totalDocuments'  => $stats['total_documents'],
            'totalPayments'   => $stats['total_payments'],
            'countJ30'        => $stats['count_j30'],
            'countJ7'         => $stats['count_j7'],
            'countToday'      => $stats['count_today'],
            'countExpired'    => $stats['count_expired'],
            'echeancesList'   => $stats['echeances_list'],
            'latestUsers'     => $stats['latest_clients'],
            'requestSummary'  => $stats['service_request_summary'],
            'latestServiceRequests' => $stats['latest_service_requests'],
            'charts'          => $stats['charts'],
        ]);
    }
}
