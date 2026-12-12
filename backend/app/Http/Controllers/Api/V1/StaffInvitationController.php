<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Staff\RespondStaffInvitationRequest;
use App\Http\Requests\Staff\StoreStaffInvitationRequest;
use App\Http\Resources\StaffAssignmentResource;
use App\Http\Resources\StaffInvitationResource;
use App\Models\Attendance;
use App\Models\Event;
use App\Models\EventOfficer;
use App\Models\StaffInvitation;
use App\Services\StaffInvitationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class StaffInvitationController extends Controller
{
    public function index(Event $event, StaffInvitationService $staff): JsonResponse
    {
        Gate::authorize('manageStaff', $event);

        return response()->json([
            'data' => StaffAssignmentResource::collection($staff->forEvent($event))->resolve(),
        ]);
    }

    public function store(
        StoreStaffInvitationRequest $request,
        Event $event,
        StaffInvitationService $staff,
    ): JsonResponse {
        Gate::authorize('manageStaff', $event);
        $invitation = $staff->invite(
            $request->user(),
            $event,
            $request->validated('candidate_email'),
        );

        return response()->json([
            'data' => new StaffInvitationResource($invitation),
        ], 201);
    }

    public function resend(
        Request $request,
        Event $event,
        EventOfficer $assignment,
        StaffInvitationService $staff,
    ): JsonResponse {
        abort_unless($assignment->event_id === $event->id, 404);
        Gate::authorize('manageStaff', $event);
        abort_unless($assignment->user !== null, 404);

        $invitation = $staff->invite($request->user(), $event, $assignment->user->email);

        return response()->json([
            'data' => new StaffInvitationResource($invitation),
        ], 201);
    }

    public function mine(Request $request, StaffInvitationService $staff): JsonResponse
    {
        $assignments = $staff->mine($request->user());

        return response()->json([
            'data' => $assignments
                ->map(fn (EventOfficer $assignment) => new StaffInvitationResource(
                    $assignment->latestInvitation,
                ))
                ->values()
                ->map(fn (StaffInvitationResource $resource) => $resource->resolve($request))
                ->all(),
        ]);
    }

    public function accept(
        StaffInvitation $invitation,
        StaffInvitationService $staff,
        Request $request,
    ): JsonResponse {
        Gate::authorize('respond', $invitation);
        $result = $staff->respond($request->user(), $invitation, true);

        if ($result->status === StaffInvitation::STATUS_EXPIRED) {
            return response()->json(['message' => 'Undangan telah kedaluwarsa.'], 409);
        }

        return response()->json([
            'data' => new StaffInvitationResource($result),
        ]);
    }

    public function reject(
        RespondStaffInvitationRequest $request,
        StaffInvitation $invitation,
        StaffInvitationService $staff,
    ): JsonResponse {
        Gate::authorize('respond', $invitation);
        $result = $staff->respond(
            $request->user(),
            $invitation,
            false,
            $request->validated('reason'),
        );

        if ($result->status === StaffInvitation::STATUS_EXPIRED) {
            return response()->json(['message' => 'Undangan telah kedaluwarsa.'], 409);
        }

        return response()->json([
            'data' => new StaffInvitationResource($result),
        ]);
    }

    public function revoke(
        Event $event,
        EventOfficer $assignment,
        StaffInvitationService $staff,
        Request $request,
    ): Response|JsonResponse {
        abort_unless($assignment->event_id === $event->id, 404);
        Gate::authorize('manageStaff', $event);
        $result = $staff->revoke($request->user(), $event, $assignment);

        if ($result->status === EventOfficer::STATUS_EXPIRED) {
            return response()->json(['message' => 'Undangan telah kedaluwarsa.'], 409);
        }

        return response()->noContent();
    }

    public function events(Request $request, StaffInvitationService $staff): JsonResponse
    {
        return response()->json([
            'data' => $staff->eventsForStaff($request->user())
                ->map(fn (Event $event) => [
                    'id' => $event->id,
                    'title' => $event->title,
                    'organization_name' => $event->organization->name,
                    'location' => $event->location,
                    'event_start' => $event->event_start?->toIso8601String(),
                    'event_end' => $event->event_end?->toIso8601String(),
                    'status' => $event->status->value,
                ])
                ->values(),
        ]);
    }

    public function dashboard(Request $request, StaffInvitationService $staff): JsonResponse
    {
        $events = $staff->eventsForStaff($request->user());
        $eventIds = $events->modelKeys();
        $recentCheckIns = Attendance::query()
            ->with([
                'ticket.registration.event:id,title',
                'ticket.registration.user:id,name',
            ])
            ->where('officer_id', $request->user()->id)
            ->whereHas(
                'ticket.registration',
                fn ($query) => $query->whereIn('event_id', $eventIds),
            )
            ->latest('checked_in_at')
            ->limit(10)
            ->get()
            ->map(fn (Attendance $attendance) => [
                'id' => $attendance->id,
                'participant_name' => $attendance->ticket->registration->user->name,
                'event_title' => $attendance->ticket->registration->event->title,
                'checked_in_at' => $attendance->checked_in_at?->toIso8601String(),
            ])
            ->values();

        return response()->json([
            'data' => [
                'assigned_events_count' => $events->count(),
                'check_ins_count' => Attendance::query()
                    ->where('officer_id', $request->user()->id)
                    ->whereHas(
                        'ticket.registration',
                        fn ($query) => $query->whereIn('event_id', $eventIds),
                    )
                    ->count(),
                'assigned_events' => $events->take(10)->map(fn (Event $event) => [
                    'id' => $event->id,
                    'title' => $event->title,
                    'organization_name' => $event->organization->name,
                    'location' => $event->location,
                    'event_start' => $event->event_start?->toIso8601String(),
                    'event_end' => $event->event_end?->toIso8601String(),
                ])->values(),
                'recent_check_ins' => $recentCheckIns,
            ],
        ]);
    }
}
