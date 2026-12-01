<?php

namespace App\Policies;

use App\Models\ServiceRequest;
use App\Models\User;

class ServiceRequestPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyAppRole(['client', 'partner', 'admin', 'prestataire', 'collaborateur']);
    }

    public function view(User $user, ServiceRequest $serviceRequest): bool
    {
        if ($user->isBackofficeUser()) {
            return true;
        }

        if ($user->hasAppRole('partner')) {
            if ($serviceRequest->partner_id === $user->id) {
                return true;
            }

            return $serviceRequest->partner_id === null
                && $serviceRequest->vehicle !== null
                && $user->assignedVehicles->contains($serviceRequest->vehicle);
        }

        return $user->id === $serviceRequest->user_id;
    }

    public function create(User $user): bool
    {
        return $user->hasAppRole('client');
    }

    public function quote(User $user, ServiceRequest $serviceRequest): bool
    {
        if ($serviceRequest->status !== ServiceRequest::STATUS_PENDING) {
            return false;
        }

        if ($user->isElevatedBackofficeUser()) {
            return true;
        }

        if (!$user->hasAppRole('partner')) {
            return false;
        }

        if ($serviceRequest->partner_id !== null && $serviceRequest->partner_id !== $user->id) {
            return false;
        }

        return $serviceRequest->vehicle !== null
            && $user->assignedVehicles->contains($serviceRequest->vehicle);
    }

    public function complete(User $user, ServiceRequest $serviceRequest): bool
    {
        if ($serviceRequest->status !== ServiceRequest::STATUS_IN_PROGRESS) {
            return false;
        }

        if ($user->isElevatedBackofficeUser()) {
            return true;
        }

        return $user->hasAppRole('partner') && $serviceRequest->partner_id === $user->id;
    }

    public function pay(User $user, ServiceRequest $serviceRequest): bool
    {
        return $user->hasAppRole('client')
            && $user->id === $serviceRequest->user_id
            && $serviceRequest->status === ServiceRequest::STATUS_QUOTED;
    }

    public function assign(User $user, ServiceRequest $serviceRequest): bool
    {
        return $user->isElevatedBackofficeUser()
            && ! in_array($serviceRequest->status, [
                ServiceRequest::STATUS_COMPLETED,
                ServiceRequest::STATUS_CANCELLED,
            ], true);
    }

    public function remindPayment(User $user, ServiceRequest $serviceRequest): bool
    {
        return $user->isElevatedBackofficeUser()
            && $serviceRequest->status === ServiceRequest::STATUS_QUOTED;
    }

    public function delete(User $user, ServiceRequest $serviceRequest): bool
    {
        return $user->isElevatedBackofficeUser()
            && in_array($serviceRequest->status, [
                ServiceRequest::STATUS_PENDING,
                ServiceRequest::STATUS_QUOTED,
            ], true)
            && ! $serviceRequest->payments()->exists();
    }
}
