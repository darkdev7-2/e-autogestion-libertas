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
            return $user->isActive() && $serviceRequest->partner_id === $user->id;
        }

        return $user->id === $serviceRequest->user_id;
    }

    public function create(User $user): bool
    {
        return $user->hasAppRole('client');
    }

    public function quote(User $user, ServiceRequest $serviceRequest): bool
    {
        return $user->isActive()
            && $user->isElevatedBackofficeUser()
            && $serviceRequest->status === ServiceRequest::STATUS_PENDING;
    }

    public function complete(User $user, ServiceRequest $serviceRequest): bool
    {
        if (! $user->isActive() || $serviceRequest->status !== ServiceRequest::STATUS_IN_PROGRESS) {
            return false;
        }

        if ($user->isElevatedBackofficeUser()) {
            return true;
        }

        return $user->hasAppRole('partner') && $serviceRequest->partner_id === $user->id;
    }

    public function startPartnerWork(User $user, ServiceRequest $serviceRequest): bool
    {
        return $user->isActive() && $user->hasVerifiedEmail() && $user->hasAppRole('partner')
            && $serviceRequest->partner_id === $user->id
            && $serviceRequest->status === ServiceRequest::STATUS_IN_PROGRESS;
    }

    public function pay(User $user, ServiceRequest $serviceRequest): bool
    {
        return $user->hasAppRole('client')
            && $user->id === $serviceRequest->user_id
            && $serviceRequest->hasPayableQuote();
    }

    public function acceptIncluded(User $user, ServiceRequest $serviceRequest): bool
    {
        return $user->isActive() && $user->hasAppRole('client')
            && $user->id === $serviceRequest->user_id
            && $serviceRequest->status === ServiceRequest::STATUS_QUOTED
            && $serviceRequest->hasNoChargeQuote();
    }

    public function assign(User $user, ServiceRequest $serviceRequest): bool
    {
        return $user->isActive() && $user->hasAppRole('admin')
            && ! in_array($serviceRequest->status, [
                ServiceRequest::STATUS_COMPLETED,
                ServiceRequest::STATUS_CANCELLED,
            ], true);
    }

    public function remindPayment(User $user, ServiceRequest $serviceRequest): bool
    {
        return $user->isElevatedBackofficeUser()
            && $serviceRequest->hasPayableQuote();
    }

    public function delete(User $user, ServiceRequest $serviceRequest): bool
    {
        return $user->isElevatedBackofficeUser()
            && in_array($serviceRequest->status, [
                ServiceRequest::STATUS_PENDING,
                ServiceRequest::STATUS_QUOTED,
            ], true)
            && ! ($serviceRequest->payments_exists ?? $serviceRequest->payments()->exists());
    }
}
