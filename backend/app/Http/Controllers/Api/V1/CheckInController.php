<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\CheckInOfficerApplicationStatus;
use App\Enums\EventStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\CheckIn\CheckInRequest;
use App\Http\Resources\CheckInTicketResource;
use App\Models\Attendance;
use App\Models\Event;
use App\Models\Organization;
use App\Services\CheckInService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CheckInController extends Controller
{
    public function validateToken(CheckInRequest $request, CheckInService $service): JsonResponse
    {
        $result = $service->checkIn(
            $request->user(),
            $request->validated('token'),
            $request->validated('event_id'),
        );

        $payload = [
            'data' => $result['ticket'] !== null
                ? (new CheckInTicketResource($result['ticket']))->resolve()
                : null,
        ];

        if ($result['error'] !== null) {
            return response()->json(['message' => $result['error'], ...$payload], $result['status']);
        }

        return response()->json([
            'valid' => true,
            'message' => 'Check-in berhasil.',
            ...$payload,
        ]);
    }

    public function events(Request $request): JsonResponse
    {
        $user = $request->user();
        $now = now('Asia/Makassar');
        $query = Event::query()
            ->with('organization:id,name')
            ->whereIn('status', [EventStatus::PUBLISHED->value, EventStatus::CLOSED->value])
            ->where('event_start', '<=', $now)
            ->where('event_end', '>=', $now)
            ->whereHas('organization', fn ($organizations) => $organizations
                ->where('status', Organization::STATUS_ACTIVE));

        if (! $user->hasRole(UserRole::SUPER_ADMIN)) {
            $query
                ->whereHas('eventOfficers', fn ($officers) => $officers->where('user_id', $user->id))
                ->whereHas('organization.checkInOfficer', fn ($officers) => $officers
                    ->where('user_id', $user->id)
                    ->whereHas('application', fn ($applications) => $applications->where(
                        'status',
                        CheckInOfficerApplicationStatus::APPROVED->value,
                    )));
        }

        return response()->json([
            'data' => $query->orderBy('event_start')->get()->map(fn (Event $event) => [
                'id' => $event->id,
                'title' => $event->title,
                'organization_name' => $event->organization->name,
                'event_start' => $event->event_start?->toIso8601String(),
                'event_end' => $event->event_end?->toIso8601String(),
            ]),
        ]);
    }

    public function history(Request $request): JsonResponse
    {
        $records = Attendance::query()
            ->with([
                'ticket.registration.event.organization',
                'ticket.registration.user:id,name',
            ])
            ->where('officer_id', $request->user()->id)
            ->latest('checked_in_at')
            ->paginate(25);

        $records->getCollection()->transform(fn (Attendance $attendance) => [
            'id' => $attendance->id,
            'event' => [
                'id' => $attendance->ticket->registration->event->id,
                'title' => $attendance->ticket->registration->event->title,
            ],
            'organization_name' => $attendance->ticket->registration->event->organization->name,
            'participant_name' => $attendance->ticket->registration->user->name,
            'ticket_code' => $attendance->ticket->ticket_code,
            'checked_in_at' => $attendance->checked_in_at?->toIso8601String(),
        ]);

        return response()->json($records);
    }
}
