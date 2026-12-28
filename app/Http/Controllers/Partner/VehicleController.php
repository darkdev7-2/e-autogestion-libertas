<?php

namespace App\Http\Controllers\Partner;

use App\Http\Controllers\Controller;
use App\Http\Requests\VehicleIndexRequest;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\VehicleService;
use Illuminate\Contracts\View\View;

class VehicleController extends Controller
{
    public function __construct(private readonly VehicleService $vehicleService) {}

    public function index(VehicleIndexRequest $request): View
    {
        $this->authorize('viewPartnerDashboard', User::class);
        $this->authorize('viewAny', Vehicle::class);

        return view('partner.vehicles.index', [
            'vehicles' => $this->vehicleService->paginateAssignedForPartner($request->user(), $request->validated()),
        ]);
    }

    public function show(Vehicle $vehicle): View
    {
        $this->authorize('viewPartnerDashboard', User::class);
        $this->authorize('view', $vehicle);

        return view('partner.vehicles.show', [
            'vehicle' => $this->vehicleService->loadForShow($vehicle, auth()->user()),
        ]);
    }
}
