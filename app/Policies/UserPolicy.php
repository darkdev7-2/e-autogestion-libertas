<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->isAdmin($user);
    }

    public function view(User $user, User $managedUser): bool
    {
        return $this->isAdmin($user);
    }

    public function create(User $user): bool
    {
        return $user->isActive() && $this->isAdmin($user);
    }

    public function update(User $user, User $managedUser): bool
    {
        return $user->isActive() && $this->isAdmin($user);
    }

    public function delete(User $user, User $managedUser): bool
    {
        return $user->isActive() && $this->isAdmin($user) && $user->isNot($managedUser);
    }

    public function toggleStatus(User $user, User $managedUser): bool
    {
        return $user->isActive() && $this->isAdmin($user) && $user->isNot($managedUser);
    }

    public function viewAnyClient(User $user): bool
    {
        return $user->isBackofficeUser();
    }

    public function viewClient(User $user, User $client): bool
    {
        return $user->isBackofficeUser() && $this->isClient($client);
    }

    public function createClient(User $user): bool
    {
        return $user->isElevatedBackofficeUser();
    }

    public function registerReferredClient(User $user): bool
    {
        return $user->isActive() && $user->isCommercialUser() && filled($user->commercial_code);
    }

    public function updateClient(User $user, User $client): bool
    {
        return $user->isElevatedBackofficeUser() && $this->isClient($client);
    }

    public function deleteClient(User $user, User $client): bool
    {
        return $this->isAdmin($user) && $this->isClient($client);
    }

    public function updateProfile(User $user, User $profileUser): bool
    {
        return $user->is($profileUser);
    }

    public function deleteProfile(User $user, User $profileUser): bool
    {
        return $user->is($profileUser);
    }

    public function viewReports(User $user): bool
    {
        return $user->isBackofficeUser();
    }

    public function viewBackofficeDashboard(User $user): bool
    {
        return $user->isBackofficeUser();
    }

    public function viewClientDashboard(User $user): bool
    {
        return $user->hasAppRole('client');
    }

    public function viewSearch(User $user): bool
    {
        return $user->isActive();
    }

    public function viewPartnerDashboard(User $user): bool
    {
        return $user->isActive() && $user->isPartnerUser();
    }

    public function viewSettings(User $user): bool
    {
        return $this->isAdmin($user);
    }

    public function manageIntegrations(User $user): bool
    {
        return $user->isActive() && $this->isAdmin($user);
    }

    public function manageCommercials(User $user): bool
    {
        return $user->isActive() && $this->isAdmin($user);
    }

    private function isAdmin(User $user): bool
    {
        return $user->hasAppRole('admin');
    }

    private function isClient(User $user): bool
    {
        return $user->hasAppRole('client');
    }
}
