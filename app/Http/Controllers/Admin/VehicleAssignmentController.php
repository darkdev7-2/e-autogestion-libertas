<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\AssignVehiclePartnerRequest;
use App\Models\Vehicle;
use App\Models\User;
use App\Services\VehicleService;
use Illuminate\Http\RedirectResponse;

class VehicleAssignmentController extends Controller
{
    public function __construct(private readonly VehicleService $vehicleService) {}

    /**
     * Assign a partner to a vehicle.
     */
    public function store(AssignVehiclePartnerRequest $request, Vehicle $vehicle): RedirectResponse
    {
        $this->authorize('managePartners', $vehicle);

        $partner = User::query()->findOrFail((int) $request->validated('partner_id'));

        if ($this->vehicleService->assignPartner($vehicle, $partner->id)) {
            return back()->with('success', __('Partenaire assigné avec succès.'));
        }

        return back()->with('warning', __('Ce partenaire est déjà assigné à ce véhicule.'));
    }

    /**
     * Remove a partner from a vehicle.
     */
    public function destroy(Vehicle $vehicle, User $partner): RedirectResponse
    {
        $this->authorize('managePartners', $vehicle);

        abort_unless($partner->isPartnerUser(), 404);

        $this->vehicleService->revokePartner($vehicle, $partner->id);

        return back()->with('success', __('Accès du partenaire révoqué.'));
    }
}
