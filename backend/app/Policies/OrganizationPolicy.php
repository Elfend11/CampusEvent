<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Organization;
use App\Models\User;

class OrganizationPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->isSuperAdmin($user) || $user->cioOrganizations()->exists();
    }

    public function view(User $user, Organization $organization): bool
    {
        return $this->isSuperAdmin($user) || $this->isCioOf($user, $organization);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Organization $organization): bool
    {
        return $this->isCioOf($user, $organization);
    }

    public function changeStatus(User $user, Organization $organization): bool
    {
        return $this->isSuperAdmin($user);
    }

    public function manageMembers(User $user, Organization $organization): bool
    {
        return $this->isCioOf($user, $organization);
    }

    private function isSuperAdmin(User $user): bool
    {
        return $user->hasRole(UserRole::SUPER_ADMIN);
    }

    private function isCioOf(User $user, Organization $organization): bool
    {
        if ($this->isSuperAdmin($user)) {
            return false;
        }

        return $organization->cio_user_id === $user->id;
    }
}
