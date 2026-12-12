<?php

namespace App\Http\Resources;

use App\Models\StaffInvitation;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin StaffInvitation
 */
class StaffInvitationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $assignment = $this->assignment;

        return [
            'id' => $this->id,
            'event_officer_id' => $assignment->id,
            'event' => [
                'id' => $assignment->event->id,
                'title' => $assignment->event->title,
                'organization_name' => $assignment->event->organization->name,
                'event_start' => $assignment->event->event_start?->toIso8601String(),
                'event_end' => $assignment->event->event_end?->toIso8601String(),
            ],
            'invitation_number' => $this->invitation_number,
            'status' => $this->status,
            'expires_at' => $this->expires_at?->toIso8601String(),
            'responded_at' => $this->responded_at?->toIso8601String(),
            'response_reason' => $this->response_reason,
            'invited_by' => $this->inviter ? [
                'id' => $this->inviter->id,
                'name' => $this->inviter->name,
            ] : null,
        ];
    }
}
