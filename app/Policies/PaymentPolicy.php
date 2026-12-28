<?php

namespace App\Policies;

use App\Models\Payment;
use App\Models\ServiceRequest;
use App\Models\User;

class PaymentPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->isBackofficeViewer($user) || $this->isClient($user);
    }

    public function view(User $user, Payment $payment): bool
    {
        return $this->isBackofficeViewer($user)
            || ($user->isPartnerUser() ? $this->canPartnerView($user, $payment) : $user->id === $payment->user_id);
    }

    public function create(User $user): bool
    {
        return $this->canInitiate($user) || $this->isClient($user);
    }

    public function viewClientPortal(User $user): bool
    {
        return $this->isClient($user);
    }

    public function viewPartnerPortal(User $user): bool
    {
        return $user->hasAppRole('partner');
    }

    public function update(User $user, Payment $payment): bool
    {
        return $this->isAdmin($user);
    }

    public function reconcileRefund(User $user, Payment $payment): bool
    {
        return $user->isActive() && $this->isAdmin($user);
    }

    public function delete(User $user, Payment $payment): bool
    {
        return $this->isAdmin($user);
    }

    private function isAdmin(User $user): bool
    {
        return $user->hasAppRole('admin');
    }

    private function isBackofficeViewer(User $user): bool
    {
        return $user->isBackofficeUser();
    }

    private function canInitiate(User $user): bool
    {
        return $user->hasAnyAppRole(['admin', 'prestataire']);
    }

    private function isClient(User $user): bool
    {
        return $user->hasAppRole('client');
    }

    private function canPartnerView(User $user, Payment $payment): bool
    {
        if (! $user->isActive()) {
            return false;
        }

        if ($payment->payable_type === ServiceRequest::class) {
            $serviceRequest = $payment->payable;

            return $serviceRequest instanceof ServiceRequest && $serviceRequest->partner_id === $user->id;
        }

        $vehicleId = $payment->reminder?->vehicle_id;

        return $user->id === $payment->user_id
            || ($vehicleId !== null && $user->assignedVehicles->contains($vehicleId));
    }
}
