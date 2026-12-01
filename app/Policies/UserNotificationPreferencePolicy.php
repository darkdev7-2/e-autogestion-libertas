<?php

namespace App\Policies;

use App\Models\User;

class UserNotificationPreferencePolicy
{
    public function manage(User $user): bool
    {
        return $user->isActive();
    }
}
