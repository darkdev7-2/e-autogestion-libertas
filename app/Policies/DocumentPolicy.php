<?php

namespace App\Policies;

use App\Models\Document;
use App\Models\User;
use App\Models\Vehicle;

class DocumentPolicy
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
    public function view(User $user, Document $document): bool
    {
        if ($user->isBackofficeUser()) {
            return true;
        }

        if ($user->hasAppRole('partner') && $document->vehicle) {
            return $user->assignedVehicles->contains($document->vehicle);
        }

        return $user->id === $document->user_id;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return ! $user->hasAppRole('partner')
            && (! $user->hasAppRole('client') || $user->hasVerifiedContact());
    }

    public function createForVehicle(User $user, Vehicle $vehicle): bool
    {
        if ($user->isBackofficeUser()) {
            return true;
        }

        if ($user->hasAppRole('partner')) {
            return false;
        }

        return $user->id === $vehicle->user_id;
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Document $document): bool
    {
        return ($user->isElevatedBackofficeUser() || $user->id === $document->user_id)
            && $document->vehicle !== null;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Document $document): bool
    {
        return $this->deleteAny($user);
    }

    public function deleteAny(User $user): bool
    {
        return $user->hasAppRole('admin');
    }

    public function archive(User $user, Document $document): bool
    {
        return $user->isElevatedBackofficeUser();
    }

    public function print(User $user): bool
    {
        return $user->hasAppRole('admin');
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Document $document): bool
    {
        return $user->hasAppRole('admin');
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Document $document): bool
    {
        return $user->hasAppRole('admin');
    }
}
