<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\OrganizationApplication;
use App\Models\User;

class OrganizationApplicationPolicy
{
    public function create(User $user): bool
    {
        return $user->hasRole(UserRole::STUDENT)
            && ! $user->hasRole(UserRole::SUPER_ADMIN);
    }

    public function viewAnyMine(User $user): bool
    {
        return $user->hasRole(UserRole::STUDENT);
    }

    public function viewAny(User $user): bool
    {
        return $user->hasRole(UserRole::SUPER_ADMIN);
    }

    public function view(User $user, OrganizationApplication $application): bool
    {
        return $user->hasRole(UserRole::SUPER_ADMIN)
            || $application->applicant_user_id === $user->id;
    }

    public function review(User $user, OrganizationApplication $application): bool
    {
        return $user->hasRole(UserRole::SUPER_ADMIN);
    }
}
