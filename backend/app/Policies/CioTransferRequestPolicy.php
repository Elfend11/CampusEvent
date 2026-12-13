<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\CioTransferRequest;
use App\Models\Organization;
use App\Models\User;

class CioTransferRequestPolicy
{
    public function viewAnyMine(User $user): bool
    {
        return true;
    }

    public function create(User $user, Organization $organization): bool
    {
        return ! $user->hasRole(UserRole::SUPER_ADMIN)
            && $organization->cio_user_id === $user->id;
    }

    public function view(User $user, CioTransferRequest $transfer): bool
    {
        return $transfer->old_cio_user_id === $user->id
            || $transfer->candidate_user_id === $user->id;
    }

    public function respond(User $user, CioTransferRequest $transfer): bool
    {
        return $transfer->candidate_user_id === $user->id
            && ! $user->hasRole(UserRole::SUPER_ADMIN);
    }

    public function review(User $user): bool
    {
        return $user->hasRole(UserRole::SUPER_ADMIN);
    }

    public function recover(User $user): bool
    {
        return $user->hasRole(UserRole::SUPER_ADMIN);
    }
}
