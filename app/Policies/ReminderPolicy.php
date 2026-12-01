<?php

namespace App\Policies;

use App\Models\Reminder;
use App\Models\User;

class ReminderPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isBackofficeUser()
            || $user->hasAnyAppRole(['partner', 'client']);
    }

    public function viewClientPortal(User $user): bool
    {
        return $user->hasAppRole('client');
    }

    public function view(User $user, Reminder $reminder): bool
    {
        if ($user->isBackofficeUser()) {
            return true;
        }

        if ($user->hasAppRole('partner')) {
            return $user->assignedVehicles->contains('id', $reminder->vehicle_id);
        }

        // Le client ne voit que les rappels de ses propres véhicules
        return $reminder->vehicle?->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        // Les rappels sont créés automatiquement par le système (ReminderService)
        return $user->isElevatedBackofficeUser();
    }

    public function update(User $user, Reminder $reminder): bool
    {
        return $user->isElevatedBackofficeUser();
    }

    public function delete(User $user, Reminder $reminder): bool
    {
        return $user->hasAppRole('admin');
    }
}
