<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Vehicle;

class VehiclePolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Vehicle $vehicle): bool
    {
        if ($user->isBackofficeUser()) {
            return true;
        }

        if ($user->hasAppRole('partner')) {
            return $user->assignedVehicles->contains($vehicle);
        }

        return $user->id === $vehicle->user_id;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return !$user->hasAppRole('partner'); // Partners cannot create vehicles
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Vehicle $vehicle): bool
    {
        return $user->isBackofficeUser() || $user->id === $vehicle->user_id;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Vehicle $vehicle): bool
    {
        return $user->hasAppRole('admin') || $user->id === $vehicle->user_id;
    }

    public function deleteOrphan(User $user, Vehicle $vehicle): bool
    {
        return $user->isActive() && $user->hasAppRole('admin') && $vehicle->user === null;
    }

    public function export(User $user): bool
    {
        return $user->hasAppRole('admin');
    }

    public function managePartners(User $user, Vehicle $vehicle): bool
    {
        return $user->hasAppRole('admin');
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Vehicle $vehicle): bool
    {
        return $user->hasAppRole('admin');
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Vehicle $vehicle): bool
    {
        return $user->hasAppRole('admin');
    }
}
