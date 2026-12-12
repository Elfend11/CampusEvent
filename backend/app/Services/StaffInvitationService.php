<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\Event;
use App\Models\EventOfficer;
use App\Models\StaffAssignmentHistory;
use App\Models\StaffInvitation;
use App\Models\User;
use App\Notifications\StaffInvitationReceived;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class StaffInvitationService
{
    public function invite(User $cio, Event $event, string $candidateEmail): StaffInvitation
    {
        return DB::transaction(function () use ($cio, $event, $candidateEmail) {
            $lockedEvent = Event::query()
                ->whereKey($event->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless($this->isCioOf($cio, $lockedEvent), 403, 'Event ini bukan milik organisasi CIO.');

            $candidate = User::query()
                ->whereRaw('LOWER(email) = ?', [mb_strtolower(trim($candidateEmail))])
                ->lockForUpdate()
                ->firstOrFail();

            abort_if(
                $candidate->hasRole(UserRole::SUPER_ADMIN),
                403,
                'Akun Admin platform tidak dapat diberi konteks Staff.',
            );

            $assignment = EventOfficer::query()
                ->where('event_id', $lockedEvent->id)
                ->where('user_id', $candidate->id)
                ->lockForUpdate()
                ->first();

            if ($assignment === null) {
                $assignment = EventOfficer::query()->create([
                    'event_id' => $lockedEvent->id,
                    'user_id' => $candidate->id,
                    'invited_by' => $cio->id,
                    'status' => EventOfficer::STATUS_REVOKED,
                ]);
            }

            $current = $assignment->latestInvitation()->lockForUpdate()->first();

            if ($current !== null && $assignment->status !== $current->status) {
                abort(409, 'Status assignment dan undangan terkini tidak sinkron.');
            }

            if ($current === null && $assignment->status !== EventOfficer::STATUS_REVOKED) {
                abort(409, 'Assignment legacy tidak dapat dipakai sebelum undangan Staff baru.');
            }

            if (
                $current?->status === StaffInvitation::STATUS_PENDING
                && $current->expires_at->lessThanOrEqualTo(now())
            ) {
                $this->transition(
                    $assignment,
                    $current,
                    StaffInvitation::STATUS_EXPIRED,
                    null,
                    'EXPIRED',
                    'Undangan berakhir setelah masa berlaku tujuh hari.',
                );
            } elseif ($current?->status === StaffInvitation::STATUS_PENDING) {
                abort(409, 'Undangan masih menunggu respons dan belum kedaluwarsa.');
            } elseif ($current?->status === StaffInvitation::STATUS_ACCEPTED) {
                abort(409, 'Pengguna sudah menjadi Staff aktif pada event ini.');
            }

            $fromStatus = $current?->status;
            $invitation = StaffInvitation::query()->create([
                'event_officer_id' => $assignment->id,
                'invited_by' => $cio->id,
                'invitation_number' => (int) $assignment->invitations()->max('invitation_number') + 1,
                'status' => StaffInvitation::STATUS_PENDING,
                'expires_at' => now()->addDays(7),
            ]);

            $assignment->update([
                'invited_by' => $cio->id,
                'status' => EventOfficer::STATUS_PENDING,
                'expires_at' => $invitation->expires_at,
            ]);

            $this->recordHistory(
                $assignment,
                $invitation,
                $cio,
                $fromStatus === null ? 'INVITED' : 'REINVITED',
                $fromStatus,
                StaffInvitation::STATUS_PENDING,
                null,
            );

            $candidate->notify(new StaffInvitationReceived($invitation, $lockedEvent->title));

            return $invitation->load(['assignment.event.organization', 'inviter']);
        }, 3);
    }

    public function respond(
        User $candidate,
        StaffInvitation $invitation,
        bool $accept,
        ?string $reason = null,
    ): StaffInvitation {
        return DB::transaction(function () use ($candidate, $invitation, $accept, $reason) {
            $assignment = EventOfficer::query()
                ->whereKey($invitation->event_officer_id)
                ->lockForUpdate()
                ->firstOrFail();
            $current = $assignment->latestInvitation()->lockForUpdate()->first();

            abort_unless($assignment->user_id === $candidate->id, 403, 'Undangan ini bukan milik akun Anda.');
            abort_if(
                $candidate->hasRole(UserRole::SUPER_ADMIN),
                403,
                'Admin platform tidak dapat menerima konteks Staff.',
            );
            abort_unless(
                $current !== null && $current->id === $invitation->id,
                409,
                'Undangan ini bukan siklus terbaru.',
            );
            abort_unless(
                $assignment->status === $current->status,
                409,
                'Status assignment dan undangan terkini tidak sinkron.',
            );
            abort_unless(
                $current->status === StaffInvitation::STATUS_PENDING,
                409,
                'Undangan ini sudah diputuskan.',
            );

            if ($current->expires_at->lessThanOrEqualTo(now())) {
                $this->transition(
                    $assignment,
                    $current,
                    StaffInvitation::STATUS_EXPIRED,
                    null,
                    'EXPIRED',
                    'Undangan berakhir setelah masa berlaku tujuh hari.',
                );

                return $current->fresh(['assignment.event.organization', 'inviter']);
            }

            $status = $accept
                ? StaffInvitation::STATUS_ACCEPTED
                : StaffInvitation::STATUS_REJECTED;

            $this->transition(
                $assignment,
                $current,
                $status,
                $candidate,
                $accept ? 'ACCEPTED' : 'REJECTED',
                $reason,
            );

            return $current->fresh(['assignment.event.organization', 'inviter']);
        }, 3);
    }

    public function revoke(User $cio, Event $event, EventOfficer $assignment): EventOfficer
    {
        return DB::transaction(function () use ($cio, $event, $assignment) {
            $lockedEvent = Event::query()
                ->whereKey($event->id)
                ->lockForUpdate()
                ->firstOrFail();
            $lockedAssignment = EventOfficer::query()
                ->whereKey($assignment->id)
                ->where('event_id', $lockedEvent->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless($this->isCioOf($cio, $lockedEvent), 403, 'Hanya CIO organisasi pemilik yang dapat mencabut Staff.');

            $current = $lockedAssignment->latestInvitation()->lockForUpdate()->first();
            abort_if($current === null, 409, 'Assignment tidak memiliki siklus undangan yang dapat dicabut.');
            abort_unless(
                $current->status === $lockedAssignment->status,
                409,
                'Status assignment dan undangan terkini tidak sinkron.',
            );

            if (
                $current->status === StaffInvitation::STATUS_PENDING
                && $current->expires_at->lessThanOrEqualTo(now())
            ) {
                $this->transition(
                    $lockedAssignment,
                    $current,
                    StaffInvitation::STATUS_EXPIRED,
                    null,
                    'EXPIRED',
                    'Undangan berakhir setelah masa berlaku tujuh hari.',
                );

                return $lockedAssignment->fresh(['user', 'latestInvitation']);
            }

            abort_unless(
                in_array($current->status, [
                    StaffInvitation::STATUS_PENDING,
                    StaffInvitation::STATUS_ACCEPTED,
                ], true),
                409,
                'Assignment ini sudah terminal.',
            );

            $this->transition(
                $lockedAssignment,
                $current,
                StaffInvitation::STATUS_REVOKED,
                $cio,
                'REVOKED',
                'Dicabut oleh CIO organisasi pemilik event.',
            );

            return $lockedAssignment->fresh(['user', 'latestInvitation']);
        }, 3);
    }

    /**
     * @return Collection<int, EventOfficer>
     */
    public function forEvent(Event $event): Collection
    {
        $this->expirePendingAssignments(
            EventOfficer::query()->where('event_id', $event->id),
        );

        return EventOfficer::query()
            ->where('event_id', $event->id)
            ->with([
                'user:id,name,email',
                'latestInvitation.inviter:id,name',
                'invitations.inviter:id,name',
                'history.actor:id,name',
            ])
            ->orderBy('id')
            ->get();
    }

    /**
     * @return Collection<int, EventOfficer>
     */
    public function mine(User $user): Collection
    {
        $this->expirePendingAssignments(
            EventOfficer::query()->where('user_id', $user->id),
        );

        return EventOfficer::query()
            ->where('user_id', $user->id)
            ->whereHas('latestInvitation')
            ->with([
                'event:id,title,organization_id,event_start,event_end',
                'event.organization:id,name',
                'latestInvitation.inviter:id,name',
                'invitations',
            ])
            ->orderByDesc('id')
            ->get();
    }

    /**
     * @return Collection<int, Event>
     */
    public function eventsForStaff(User $user): Collection
    {
        return $user->staffEvents()
            ->with('organization:id,name')
            ->orderBy('event_start')
            ->get();
    }

    public function revokeForCancelledEvent(Event $event, User $actor): void
    {
        $assignments = EventOfficer::query()
            ->where('event_id', $event->id)
            ->whereIn('status', [
                EventOfficer::STATUS_PENDING,
                EventOfficer::STATUS_ACCEPTED,
            ])
            ->pluck('id');

        foreach ($assignments as $assignmentId) {
            $assignment = EventOfficer::query()
                ->whereKey($assignmentId)
                ->lockForUpdate()
                ->first();

            if ($assignment === null) {
                continue;
            }

            $current = $assignment->latestInvitation()->lockForUpdate()->first();

            if ($current === null || $current->status !== $assignment->status) {
                abort(409, 'Status assignment dan undangan terkini tidak sinkron.');
            }

            $this->transition(
                $assignment,
                $current,
                StaffInvitation::STATUS_REVOKED,
                $actor,
                'EVENT_CANCELLED',
                'Assignment dihentikan karena event dibatalkan.',
            );
        }
    }

    private function expirePendingAssignments(Builder $query): void
    {
        $assignmentIds = $query
            ->where('status', EventOfficer::STATUS_PENDING)
            ->where('expires_at', '<=', now())
            ->pluck('id');

        foreach ($assignmentIds as $assignmentId) {
            DB::transaction(function () use ($assignmentId) {
                $assignment = EventOfficer::query()
                    ->whereKey($assignmentId)
                    ->lockForUpdate()
                    ->first();

                if ($assignment === null || $assignment->status !== EventOfficer::STATUS_PENDING) {
                    return;
                }

                $current = $assignment->latestInvitation()->lockForUpdate()->first();

                if ($current === null || $current->status !== $assignment->status) {
                    abort(409, 'Status assignment dan undangan terkini tidak sinkron.');
                }

                if ($current->status !== StaffInvitation::STATUS_PENDING || $current->expires_at->isFuture()) {
                    return;
                }

                $this->transition(
                    $assignment,
                    $current,
                    StaffInvitation::STATUS_EXPIRED,
                    null,
                    'EXPIRED',
                    'Undangan berakhir setelah masa berlaku tujuh hari.',
                );
            }, 3);
        }
    }

    private function transition(
        EventOfficer $assignment,
        StaffInvitation $invitation,
        string $status,
        ?User $actor,
        string $action,
        ?string $reason,
    ): void {
        $fromStatus = $invitation->status;
        $respondedAt = now();

        $invitation->update([
            'status' => $status,
            'responded_at' => $respondedAt,
            'response_reason' => $reason,
        ]);
        $assignment->update(['status' => $status]);

        $this->recordHistory(
            $assignment,
            $invitation,
            $actor,
            $action,
            $fromStatus,
            $status,
            $reason,
        );
    }

    private function recordHistory(
        EventOfficer $assignment,
        ?StaffInvitation $invitation,
        ?User $actor,
        string $action,
        ?string $fromStatus,
        string $toStatus,
        ?string $reason,
    ): void {
        StaffAssignmentHistory::query()->create([
            'event_officer_id' => $assignment->id,
            'staff_invitation_id' => $invitation?->id,
            'actor_user_id' => $actor?->id,
            'action' => $action,
            'from_status' => $fromStatus,
            'to_status' => $toStatus,
            'reason' => $reason,
            'occurred_at' => now(),
        ]);
    }

    private function isCioOf(User $user, Event $event): bool
    {
        return ! $user->hasRole(UserRole::SUPER_ADMIN)
            && $event->organization()->where('cio_user_id', $user->id)->exists();
    }
}
