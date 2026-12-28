<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\AdminDashboardRequest;
use App\Models\Ticket;
use App\Services\DashboardService;
use App\Support\AdminDashboardPeriod;
use App\Support\ProviderDashboardQueue;
use Illuminate\Contracts\View\View;

class DashboardController extends Controller
{
    public function __construct(private readonly DashboardService $dashboardService) {}

    public function index(AdminDashboardRequest $request, ProviderDashboardQueue $providerQueue): View
    {
        $role = $request->user()->primaryRole();

        if ($role === 'prestataire') {
            return view('admin.provider-dashboard', $providerQueue->data($request->query('queue')));
        }

        if ($role === 'collaborateur') {
            $operations = $this->dashboardService->getBackofficeOperations();
            $tickets = Ticket::query()->where('status', 'open');

            return view('admin.collaborator-dashboard', [
                'requestSummary' => $operations['service_request_summary'],
                'latestServiceRequests' => $operations['latest_service_requests'],
                'echeancesList' => $operations['echeances_list'],
                'countJ7' => $operations['count_j7'],
                'countExpired' => $operations['count_expired'],
                'openTicketsCount' => $tickets->count(),
                'latestOpenTickets' => $tickets->latest()->orderByDesc('id')->limit(5)->get(),
            ]);
        }

        $period = AdminDashboardPeriod::fromFilters($request->validated());
        $stats = $this->dashboardService->getAdminStats($period);

        return view('admin.dashboard', [
            'period'          => $period,
            'activitySummary' => $stats['activity_summary'],
            'documentStatus'  => $stats['document_status'],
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
