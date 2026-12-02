<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Ticket\ValidateTicketRequest;
use App\Http\Resources\CheckInTicketResource;
use App\Http\Resources\TicketResource;
use App\Models\Ticket;
use App\Services\CheckInService;
use App\Services\TicketService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class TicketController extends Controller
{
    private const RELATIONS = [
        'registration.event.organization',
        'registration.user',
        'attendance.officer',
    ];

    public function index(Request $request): AnonymousResourceCollection
    {
        $tickets = Ticket::query()
            ->with(['registration.event.organization', 'attendance'])
            ->whereHas(
                'registration',
                fn ($query) => $query->where('user_id', $request->user()->id),
            )
            ->latest()
            ->paginate(20);

        return TicketResource::collection($tickets);
    }

    public function show(Ticket $ticket, TicketService $service): JsonResponse
    {
        $this->authorize('view', $ticket);

        $ticket->load(self::RELATIONS);

        $payload = (new TicketResource($ticket))->resolve();
        $payload['token'] = $service->tokenFor($ticket);

        return response()->json(['data' => $payload]);
    }

    public function validateToken(
        ValidateTicketRequest $request,
        CheckInService $service,
    ): JsonResponse {
        $result = $service->validateToken(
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

        return response()->json(['valid' => true, ...$payload]);
    }
}
