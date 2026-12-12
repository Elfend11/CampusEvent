<?php

namespace App\Notifications;

use App\Models\StaffInvitation;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class StaffInvitationReceived extends Notification
{
    use Queueable;

    public function __construct(
        private readonly StaffInvitation $invitation,
        private readonly string $eventTitle,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toDatabase(object $notifiable): array
    {
        return [
            'type' => 'STAFF_INVITATION',
            'invitation_id' => $this->invitation->id,
            'event_id' => $this->invitation->assignment->event_id,
            'event_title' => $this->eventTitle,
            'invitation_number' => $this->invitation->invitation_number,
            'expires_at' => $this->invitation->expires_at->toIso8601String(),
        ];
    }
}
