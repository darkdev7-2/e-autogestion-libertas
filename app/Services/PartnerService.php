<?php

namespace App\Services;

use App\Models\User;
use App\Models\Vehicle;

class PartnerService
{
    /**
     * Retourne les véhicules assignés à un partenaire avec leurs documents.
     *
     * @return \Illuminate\Database\Eloquent\Collection<int, Vehicle>
     */
    public function getAssignedVehicles(User $partner): \Illuminate\Database\Eloquent\Collection
    {
        return $partner->assignedVehicles()->with(['user', 'documents'])->get();
    }

    /**
     * Assigne un partenaire à un véhicule.
     */
    public function assignToVehicle(Vehicle $vehicle, int $partnerId): void
    {
        $vehicle->partners()->syncWithoutDetaching([$partnerId]);
    }

    /**
     * Retire un partenaire d'un véhicule.
     */
    public function removeFromVehicle(Vehicle $vehicle, int $partnerId): void
    {
        $vehicle->partners()->detach($partnerId);
    }
}
