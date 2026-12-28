<?php

namespace App\Policies;

use App\Models\User;

class ServiceLocationPolicy
{
    public function manage(User $user): bool
    {
        return $user->isActive() && $user->hasAppRole('admin');
    }
}
