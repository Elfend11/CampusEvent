<?php

namespace App\Policies;

use App\Enums\EventStatus;
use App\Enums\UserRole;
use App\Models\Event;
use App\Models\Organization;
use App\Models\User;

class EventPolicy
{
    public function viewAny(?User $user): bool
    {
        return true;
    }

    public function view(?User $user, Event $event): bool
    {
        if (
            $event->status === EventStatus::PUBLISHED
            && $event->organization()->where('status', Organization::STATUS_ACTIVE)->exists()
        ) {
            return true;
        }

        if ($user === null) {
            return false;
        }

        if ($user->hasRole(UserRole::SUPER_ADMIN)) {
            return false;
        }

        return $this->isCioOf($user, $event)
            || $this->isAssignedOfficer($user, $event);
    }

    public function create(User $user, Organization $organization): bool
    {
        return $this->isCioOfOrganization($user, $organization);
    }

    public function update(User $user, Event $event): bool
    {
        return $this->isCioOf($user, $event);
    }

    public function manageOfficers(User $user, Event $event): bool
    {
        return $this->update($user, $event);
    }

    public function manageStaff(User $user, Event $event): bool
    {
        return $this->isCioOf($user, $event);
    }

    public function delete(User $user, Event $event): bool
    {
        return $this->isCioOf($user, $event);
    }

    public function viewReport(User $user, Event $event): bool
    {
        if ($user->hasRole(UserRole::SUPER_ADMIN)) {
            return false;
        }

        return $this->viewParticipantEmails($user, $event)
            || $this->isActiveAssignedOfficer($user, $event);
    }

    public function viewParticipantEmails(User $user, Event $event): bool
    {
        return $this->isCioOf($user, $event);
    }

    private function isCioOf(User $user, Event $event): bool
    {
        if ($user->hasRole(UserRole::SUPER_ADMIN)) {
            return false;
        }

        return $event->organization()
            ->where('cio_user_id', $user->id)
            ->exists();
    }

    private function isCioOfOrganization(User $user, Organization $organization): bool
    {
        if ($user->hasRole(UserRole::SUPER_ADMIN)) {
            return false;
        }

        return $organization->cio_user_id === $user->id;
    }

    private function isAssignedOfficer(User $user, Event $event): bool
    {
        return $this->isAcceptedStaffFor($user, $event);
    }

    private function isActiveAssignedOfficer(User $user, Event $event): bool
    {
        return $this->isAcceptedStaffFor($user, $event);
    }

    private function isAcceptedStaffFor(User $user, Event $event): bool
    {
        if ($user->hasRole(UserRole::SUPER_ADMIN)) {
            return false;
        }

        return $event->eventOfficers()
            ->where('user_id', $user->id)
            ->acceptedAndCurrent()
            ->exists();
    }
}
