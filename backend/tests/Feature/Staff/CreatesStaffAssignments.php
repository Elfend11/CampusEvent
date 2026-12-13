<?php

namespace Tests\Feature\Staff;

use App\Models\Event;
use App\Models\Organization;
use App\Models\StaffInvitation;
use App\Models\User;
use App\Services\StaffInvitationService;

trait CreatesStaffAssignments
{
    protected function createAcceptedStaffAssignment(User $staff, Event $event): StaffInvitation
    {
        $organization = Organization::query()->findOrFail($event->organization_id);
        $cio = $organization->cio_user_id === null
            ? User::factory()->create()
            : User::query()->findOrFail($organization->cio_user_id);

        if ($organization->cio_user_id === null) {
            $organization->forceFill(['cio_user_id' => $cio->id])->save();
        }

        $service = app(StaffInvitationService::class);
        $invitation = $service->invite($cio, $event, $staff->email);

        return $service->respond($staff, $invitation, true);
    }
}
