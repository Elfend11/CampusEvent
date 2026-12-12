<?php

namespace App\Http\Resources;

use App\Models\EventOfficer;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin EventOfficer
 */
class StaffAssignmentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user' => [
                'id' => $this->user->id,
                'name' => $this->user->name,
                'email' => $this->user->email,
            ],
            'status' => $this->status,
            'expires_at' => $this->expires_at?->toIso8601String(),
            'latest_invitation' => $this->latestInvitation
                ? (new StaffInvitationResource($this->latestInvitation))->resolve($request)
                : null,
            'invitations' => $this->invitations->map(fn ($invitation) => [
                'id' => $invitation->id,
                'invitation_number' => $invitation->invitation_number,
                'status' => $invitation->status,
                'expires_at' => $invitation->expires_at?->toIso8601String(),
                'responded_at' => $invitation->responded_at?->toIso8601String(),
                'invited_by' => $invitation->inviter ? [
                    'id' => $invitation->inviter->id,
                    'name' => $invitation->inviter->name,
                ] : null,
            ])->values(),
            'history' => $this->history->map(fn ($entry) => [
                'id' => $entry->id,
                'action' => $entry->action,
                'from_status' => $entry->from_status,
                'to_status' => $entry->to_status,
                'reason' => $entry->reason,
                'occurred_at' => $entry->occurred_at?->toIso8601String(),
                'actor' => $entry->actor ? [
                    'id' => $entry->actor->id,
                    'name' => $entry->actor->name,
                ] : null,
            ])->values(),
        ];
    }
}
