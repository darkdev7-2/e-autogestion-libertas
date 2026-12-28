<?php

namespace App\Http\Controllers\Partner;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\PartnerRequestQueue;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request, PartnerRequestQueue $queue): View
    {
        $this->authorize('viewPartnerDashboard', User::class);

        $partner = $request->user();

        return view('partner.dashboard', [
            'counts' => $queue->counts($partner),
            'requests' => $queue->requests($partner, 'open')->limit(6)->get(),
            'assignedVehicleCount' => $partner->assignedVehicles()->count(),
        ]);
    }
}
