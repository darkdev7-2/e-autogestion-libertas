<?php

namespace App\Policies;

use App\Models\Ticket;
use App\Models\User;

class TicketPolicy
{
    public function viewAny(User $user): bool
    {
        return true; // Filtrage par user_id dans le controller
    }

    public function view(User $user, Ticket $ticket): bool
    {
        return $user->isBackofficeUser()
            || $user->id === $ticket->user_id;
    }

    public function create(User $user): bool
    {
        // Les partenaires ne créent pas de tickets de support
        return $user->isBackofficeUser() || $user->hasAppRole('client');
    }

    public function update(User $user, Ticket $ticket): bool
    {
        // Modification du statut : admin et prestataire uniquement
        return $user->isElevatedBackofficeUser();
    }

    public function reply(User $user, Ticket $ticket): bool
    {
        return $user->isBackofficeUser()
            || $user->id === $ticket->user_id;
    }

    public function delete(User $user, Ticket $ticket): bool
    {
        return $user->hasAppRole('admin');
    }
}
