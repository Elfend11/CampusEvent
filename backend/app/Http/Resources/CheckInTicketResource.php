<?php

namespace App\Http\Resources;

use App\Models\Ticket;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Ticket
 */
class CheckInTicketResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'ticket_code' => $this->ticket_code,
            'status' => $this->status->value,
            'event' => [
                'id' => $this->registration->event->id,
                'title' => $this->registration->event->title,
            ],
            'owner' => [
                'id' => $this->registration->user->id,
                'name' => $this->registration->user->name,
            ],
            'attendance' => $this->whenLoaded('attendance', fn () => $this->attendance
                ? ['checked_in_at' => $this->attendance->checked_in_at?->toIso8601String()]
                : null),
        ];
    }
}
