<?php

namespace App\Policies;

use App\Models\NotificationLog;
use App\Models\User;

class NotificationLogPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAppRole('admin');
    }

    public function view(User $user, NotificationLog $notificationLog): bool
    {
        return $user->hasAppRole('admin');
    }
}
