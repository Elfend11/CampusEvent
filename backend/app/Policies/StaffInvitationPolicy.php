<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Event;
use App\Models\StaffInvitation;
use App\Models\User;

class StaffInvitationPolicy
{
    public function manage(User $user, Event $event): bool
    {
        return ! $user->hasRole(UserRole::SUPER_ADMIN)
            && $event->organization()->where('cio_user_id', $user->id)->exists();
    }

    public function view(User $user, StaffInvitation $invitation): bool
    {
        return $invitation->assignment()->where('user_id', $user->id)->exists()
            || $this->manage($user, $invitation->assignment->event);
    }

    public function respond(User $user, StaffInvitation $invitation): bool
    {
        return ! $user->hasRole(UserRole::SUPER_ADMIN)
            && $invitation->assignment()->where('user_id', $user->id)->exists();
    }
}
