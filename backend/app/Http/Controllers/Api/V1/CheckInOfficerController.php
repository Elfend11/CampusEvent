<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\CheckInOfficerApplicationStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\CheckIn\ApplyCheckInOfficerRequest;
use App\Http\Resources\CheckInOfficerApplicationResource;
use App\Models\Attendance;
use App\Models\CheckInOfficerApplication;
use App\Models\Event;
use App\Models\EventOfficer;
use App\Models\Organization;
use App\Models\OrganizationCheckInOfficer;
use App\Models\User;
use App\Models\UserRoleAssignment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CheckInOfficerController extends Controller
{
    public function publicOrganizations(): JsonResponse
    {
        $assignedOrganizationIds = OrganizationCheckInOfficer::query()
            ->pluck('organization_id')
            ->all();

        $organizations = Organization::query()
            ->where('status', Organization::STATUS_ACTIVE)
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (Organization $organization) => [
                'id' => $organization->id,
                'name' => $organization->name,
                'has_active_officer' => in_array($organization->id, $assignedOrganizationIds, true),
            ]);

        return response()->json(['data' => $organizations]);
    }

    public function dashboard(Request $request): JsonResponse
    {
        $user = $request->user();

        $activeAssignments = $user->checkInOfficerOrganizations()
            ->whereHas('application', fn ($query) => $query->where(
                'status',
                CheckInOfficerApplicationStatus::APPROVED->value,
            ))
            ->with('organization:id,name')
            ->orderBy('approved_at')
            ->get();

        $organizations = $activeAssignments
            ->map(fn (OrganizationCheckInOfficer $assignment) => [
                'id' => $assignment->organization->id,
                'name' => $assignment->organization->name,
                'approved_at' => $assignment->approved_at?->toIso8601String(),
            ])
            ->values();

        $assignedEvents = $user->officerEvents()
            ->whereIn('events.organization_id', $activeAssignments->pluck('organization_id'))
            ->with('organization:id,name')
            ->orderBy('event_start')
            ->get();

        $latestApplication = $user->checkInOfficerApplications()
            ->latest('id')
            ->first();

        $recentCheckIns = Attendance::query()
            ->with([
                'ticket.registration.event:id,title',
                'ticket.registration.user:id,name',
            ])
            ->where('officer_id', $user->id)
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
                'status' => $latestApplication?->status?->value,
                'active' => $activeAssignments->isNotEmpty(),
                'organizations' => $organizations,
                'assigned_events_count' => $assignedEvents->count(),
                'check_ins_count' => Attendance::where('officer_id', $user->id)->count(),
                'assigned_events' => $assignedEvents
                    ->map(fn (Event $event) => [
                        'id' => $event->id,
                        'title' => $event->title,
                        'organization_name' => $event->organization?->name,
                        'location' => $event->location,
                        'event_start' => $event->event_start?->toIso8601String(),
                        'event_end' => $event->event_end?->toIso8601String(),
                    ])
                    ->values(),
                'recent_check_ins' => $recentCheckIns,
            ],
        ]);
    }

    public function eligibleOrganizations(Request $request): JsonResponse
    {
        $organizations = Organization::query()
            ->where('status', Organization::STATUS_ACTIVE)
            ->whereHas('members', fn ($query) => $query->where('user_id', $request->user()->id))
            ->orderBy('name')
            ->get(['id', 'name']);

        return response()->json(['data' => $organizations]);
    }

    public function myApplications(Request $request): JsonResponse
    {
        $applications = CheckInOfficerApplication::query()
            ->with(['organization:id,name', 'reviewer:id,name'])
            ->where('user_id', $request->user()->id)
            ->latest()
            ->get();

        return response()->json([
            'data' => CheckInOfficerApplicationResource::collection($applications)->resolve(),
        ]);
    }

    public function apply(ApplyCheckInOfficerRequest $request): JsonResponse
    {
        $application = DB::transaction(function () use ($request) {
            $organization = Organization::query()
                ->whereKey($request->validated('organization_id'))
                ->lockForUpdate()
                ->firstOrFail();
            User::query()->whereKey($request->user()->id)->lockForUpdate()->firstOrFail();

            abort_if(
                $organization->status !== Organization::STATUS_ACTIVE,
                409,
                'Organisasi tidak aktif.',
            );

            abort_unless(
                $organization->members()->where('user_id', $request->user()->id)->exists(),
                403,
                'Hanya anggota organisasi yang dapat mengajukan diri.',
            );

            $hasPendingApplication = CheckInOfficerApplication::query()
                ->where('organization_id', $organization->id)
                ->where('user_id', $request->user()->id)
                ->where('status', CheckInOfficerApplicationStatus::PENDING->value)
                ->exists();

            abort_if($hasPendingApplication, 409, 'Pengajuan untuk organisasi ini masih menunggu verifikasi.');

            $isAlreadyOfficer = OrganizationCheckInOfficer::query()
                ->where('organization_id', $organization->id)
                ->where('user_id', $request->user()->id)
                ->exists();

            abort_if($isAlreadyOfficer, 409, 'Anda sudah menjadi petugas aktif organisasi ini.');

            return CheckInOfficerApplication::create([
                'organization_id' => $organization->id,
                'user_id' => $request->user()->id,
                'status' => CheckInOfficerApplicationStatus::PENDING,
            ]);
        });

        return response()->json([
            'data' => new CheckInOfficerApplicationResource(
                $application->load(['organization:id,name', 'user:id,name,email']),
            ),
        ], 201);
    }

    public function index(): JsonResponse
    {
        $applications = CheckInOfficerApplication::query()
            ->with(['organization:id,name', 'user:id,name,email', 'reviewer:id,name', 'approver:id,name'])
            ->latest()
            ->paginate(25);

        $response = CheckInOfficerApplicationResource::collection($applications)
            ->response()
            ->getData(true);

        $response['active_officers'] = OrganizationCheckInOfficer::query()
            ->with(['organization:id,name', 'user:id,name,email'])
            ->orderBy('organization_id')
            ->get()
            ->map(fn (OrganizationCheckInOfficer $assignment) => [
                'organization_id' => $assignment->organization_id,
                'organization_name' => $assignment->organization->name,
                'user_id' => $assignment->user_id,
                'name' => $assignment->user->name,
                'email' => $assignment->user->email,
                'approved_at' => $assignment->approved_at?->toIso8601String(),
            ])
            ->values();

        return response()->json($response);
    }

    public function approve(Request $request, CheckInOfficerApplication $application): JsonResponse
    {
        $approved = DB::transaction(function () use ($request, $application) {
            $organization = Organization::query()
                ->whereKey($application->organization_id)
                ->lockForUpdate()
                ->firstOrFail();
            User::query()->whereKey($application->user_id)->lockForUpdate()->firstOrFail();
            $application = CheckInOfficerApplication::query()
                ->whereKey($application->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_if(
                $application->status !== CheckInOfficerApplicationStatus::PENDING,
                409,
                'Hanya pengajuan pending yang dapat disetujui.',
            );
            abort_if(
                $organization->status !== Organization::STATUS_ACTIVE,
                409,
                'Organisasi tidak aktif.',
            );
            abort_if(
                OrganizationCheckInOfficer::query()
                    ->where('organization_id', $organization->id)
                    ->exists(),
                409,
                'Organisasi sudah memiliki petugas aktif.',
            );

            $application->update([
                'status' => CheckInOfficerApplicationStatus::APPROVED,
                'approved_by' => $request->user()->id,
                'approved_at' => now(),
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
                'review_note' => null,
            ]);

            OrganizationCheckInOfficer::create([
                'organization_id' => $organization->id,
                'user_id' => $application->user_id,
                'application_id' => $application->id,
                'approved_by' => $request->user()->id,
                'approved_at' => now(),
            ]);

            UserRoleAssignment::firstOrCreate([
                'user_id' => $application->user_id,
                'role' => UserRole::CHECK_IN_OFFICER->value,
            ]);

            return $application;
        });

        return response()->json([
            'data' => new CheckInOfficerApplicationResource(
                $approved->load([
                    'organization:id,name',
                    'user:id,name,email',
                    'reviewer:id,name',
                    'approver:id,name',
                ]),
            ),
        ]);
    }

    public function reject(Request $request, CheckInOfficerApplication $application): JsonResponse
    {
        $validated = $request->validate([
            'review_note' => ['nullable', 'string', 'max:1000'],
        ]);

        $rejected = DB::transaction(function () use ($request, $application, $validated) {
            $organization = Organization::query()
                ->whereKey($application->organization_id)
                ->lockForUpdate()
                ->firstOrFail();
            User::query()->whereKey($application->user_id)->lockForUpdate()->firstOrFail();
            $application = CheckInOfficerApplication::query()
                ->whereKey($application->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_if(
                $application->status !== CheckInOfficerApplicationStatus::PENDING,
                409,
                'Hanya pengajuan pending yang dapat ditolak.',
            );

            $application->update([
                'status' => CheckInOfficerApplicationStatus::REJECTED,
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
                'review_note' => $validated['review_note'] ?? null,
            ]);

            return $application;
        });

        return response()->json([
            'data' => new CheckInOfficerApplicationResource(
                $rejected->load(['organization:id,name', 'user:id,name,email', 'reviewer:id,name']),
            ),
        ]);
    }

    public function disable(Request $request, Organization $organization): JsonResponse
    {
        $validated = $request->validate([
            'review_note' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($request, $organization, $validated) {
            Organization::query()->whereKey($organization->id)->lockForUpdate()->firstOrFail();
            $assignment = OrganizationCheckInOfficer::query()
                ->where('organization_id', $organization->id)
                ->lockForUpdate()
                ->firstOrFail();
            $officerId = $assignment->user_id;
            User::query()->whereKey($officerId)->lockForUpdate()->firstOrFail();
            $assignments = OrganizationCheckInOfficer::query()
                ->where('user_id', $officerId)
                ->lockForUpdate()
                ->get();

            CheckInOfficerApplication::query()
                ->where('user_id', $officerId)
                ->whereIn('status', [
                    CheckInOfficerApplicationStatus::PENDING->value,
                    CheckInOfficerApplicationStatus::APPROVED->value,
                ])
                ->update([
                    'status' => CheckInOfficerApplicationStatus::DISABLED->value,
                    'reviewed_by' => $request->user()->id,
                    'reviewed_at' => now(),
                    'review_note' => $validated['review_note'] ?? null,
                    'updated_at' => now(),
                ]);

            EventOfficer::query()->where('user_id', $officerId)->delete();
            $assignments->each->delete();
        });

        return response()->json([
            'message' => 'Petugas dinonaktifkan. Seluruh hak scan dan penugasan event-nya telah dicabut.',
        ]);
    }
}
