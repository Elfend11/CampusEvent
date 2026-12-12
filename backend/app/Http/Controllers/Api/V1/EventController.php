<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\EventStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Event\StoreEventRequest;
use App\Http\Requests\Event\UpdateEventRequest;
use App\Http\Requests\Event\UpdateEventStatusRequest;
use App\Http\Resources\EventResource;
use App\Models\Event;
use App\Models\Organization;
use App\Services\EventService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class EventController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $user = $request->user();
        $query = Event::query()->with('organization');

        if ($request->boolean('mine')) {
            abort_if($user === null, 401);
            abort_if($user->hasRole(UserRole::SUPER_ADMIN), 403);

            $query->whereHas(
                'organization',
                fn ($query) => $query->where('cio_user_id', $user->id),
            );

            if ($request->filled('status')) {
                $query->where('status', $request->string('status'));
            }
        } else {
            $query
                ->where('status', EventStatus::PUBLISHED->value)
                ->whereHas(
                    'organization',
                    fn ($query) => $query->where('status', Organization::STATUS_ACTIVE),
                );
        }

        $query
            ->when($request->string('search')->trim()->value(), function ($query, $search) {
                $query->where(function ($query) use ($search) {
                    $query->where('title', 'like', "%{$search}%")
                        ->orWhere('location', 'like', "%{$search}%");
                });
            })
            ->when($request->string('category')->trim()->value(), function ($query, $category) {
                $query->where('category', $category);
            })
            ->when($request->filled('organization_id'), function ($query) use ($request) {
                $query->where('organization_id', $request->integer('organization_id'));
            });

        return EventResource::collection(
            $query->orderBy('event_start')->paginate(20),
        );
    }

    public function store(StoreEventRequest $request, EventService $events): JsonResponse
    {
        /** @var Organization $organization */
        $organization = Organization::findOrFail($request->validated('organization_id'));

        Gate::authorize('create', [Event::class, $organization]);

        $event = $events->create($organization, [
            ...$request->safe()->except('status'),
            'reserved_count' => 0,
            'sold_count' => 0,
            'status' => $request->validated('status', EventStatus::DRAFT->value),
        ]);

        return response()->json([
            'data' => new EventResource($event->load('organization')),
        ], 201);
    }

    public function show(Event $event): JsonResponse
    {
        $this->authorize('view', $event);

        $event->load('organization');

        return response()->json([
            'data' => new EventResource($event),
        ]);
    }

    public function update(
        UpdateEventRequest $request,
        Event $event,
        EventService $events,
    ): JsonResponse {
        $this->authorize('update', $event);

        $updated = $events->update($event, $request->validated());

        return response()->json([
            'data' => new EventResource($updated->load('organization')),
        ]);
    }

    public function updateStatus(
        UpdateEventStatusRequest $request,
        Event $event,
        EventService $events,
    ): JsonResponse {
        $this->authorize('update', $event);

        $updated = $events->updateStatus(
            $event,
            EventStatus::from($request->validated('status')),
            $request->user(),
        );

        return response()->json([
            'data' => new EventResource($updated->load('organization')),
        ]);
    }

    public function destroy(Event $event): Response
    {
        $this->authorize('delete', $event);

        if ($event->registrations()->exists()) {
            abort(422, 'Event yang sudah memiliki pendaftaran tidak dapat dihapus.');
        }

        $event->delete();

        return response()->noContent();
    }
}
