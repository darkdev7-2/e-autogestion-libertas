<?php

namespace App\Policies;

use App\Models\PublicServiceRequest;
use App\Models\User;

class PublicServiceRequestPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isBackofficeUser();
    }

    public function view(User $user, PublicServiceRequest $publicServiceRequest): bool
    {
        return $user->isBackofficeUser();
    }

    public function update(User $user, PublicServiceRequest $publicServiceRequest): bool
    {
        return $user->isElevatedBackofficeUser();
    }

    public function convert(User $user, PublicServiceRequest $publicServiceRequest): bool
    {
        return $user->isElevatedBackofficeUser()
            && $publicServiceRequest->status !== PublicServiceRequest::STATUS_CONVERTED;
    }

    public function delete(User $user, PublicServiceRequest $publicServiceRequest): bool
    {
        return $user->isElevatedBackofficeUser()
            && $publicServiceRequest->status !== PublicServiceRequest::STATUS_CONVERTED
            && $publicServiceRequest->converted_service_request_id === null;
    }
}
