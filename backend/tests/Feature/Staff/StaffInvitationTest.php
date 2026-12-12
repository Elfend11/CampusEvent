<?php

namespace Tests\Feature\Staff;

use App\Enums\EventStatus;
use App\Enums\UserRole;
use App\Models\Event;
use App\Models\EventOfficer;
use App\Models\Organization;
use App\Models\StaffAssignmentHistory;
use App\Models\StaffInvitation;
use App\Models\User;
use App\Models\UserRoleAssignment;
use App\Notifications\StaffInvitationReceived;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StaffInvitationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withHeader('Origin', 'http://localhost:8000');
    }

    private function user(UserRole $role = UserRole::STUDENT): User
    {
        $user = User::factory()->create();
        UserRoleAssignment::create(['user_id' => $user->id, 'role' => $role->value]);

        return $user;
    }

    private function eventFor(User $cio, array $attributes = []): Event
    {
        $organization = Organization::factory()->create([
            'cio_user_id' => $cio->id,
        ]);

        return Event::factory()->create([
            'organization_id' => $organization->id,
            ...$attributes,
        ]);
    }

    private function invite(User $cio, Event $event, User $candidate): StaffInvitation
    {
        $response = $this->actingAs($cio)
            ->postJson("/api/v1/events/{$event->id}/staff-invitations", [
                'candidate_email' => $candidate->email,
            ])
            ->assertCreated();

        return StaffInvitation::query()->findOrFail($response->json('data.id'));
    }

    private function accept(User $candidate, StaffInvitation $invitation): void
    {
        $this->actingAs($candidate)
            ->postJson("/api/v1/staff-invitations/{$invitation->id}/accept")
            ->assertOk();
    }

    public function test_cio_invites_registered_user_and_persists_application_notification(): void
    {
        $cio = $this->user();
        $candidate = $this->user();
        $event = $this->eventFor($cio);

        $invitation = $this->invite($cio, $event, $candidate);

        $this->assertSame(StaffInvitation::STATUS_PENDING, $invitation->status);
        $this->assertSame(1, $invitation->invitation_number);
        $this->assertTrue($invitation->expires_at->between(
            now()->addDays(7)->subSeconds(2),
            now()->addDays(7)->addSeconds(2),
        ));
        $this->assertSame(EventOfficer::STATUS_PENDING, $invitation->assignment->status);
        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $candidate->id,
            'type' => StaffInvitationReceived::class,
        ]);
        $this->assertDatabaseHas('staff_assignment_history', [
            'event_officer_id' => $invitation->event_officer_id,
            'staff_invitation_id' => $invitation->id,
            'actor_user_id' => $cio->id,
            'action' => 'INVITED',
            'to_status' => StaffInvitation::STATUS_PENDING,
        ]);
        $this->assertDatabaseMissing('event_officers', [
            'id' => $invitation->event_officer_id,
            'status' => EventOfficer::STATUS_ACCEPTED,
        ]);
    }

    public function test_only_owning_cio_can_invite_existing_accounts_and_unknown_accounts_are_rejected(): void
    {
        $cio = $this->user();
        $otherCio = $this->user();
        $candidate = $this->user();
        $event = $this->eventFor($cio);
        $foreignEvent = $this->eventFor($otherCio);

        $this->actingAs($otherCio)
            ->postJson("/api/v1/events/{$event->id}/staff-invitations", [
                'candidate_email' => $candidate->email,
            ])
            ->assertForbidden();

        $this->actingAs($cio)
            ->postJson("/api/v1/events/{$foreignEvent->id}/staff-invitations", [
                'candidate_email' => $candidate->email,
            ])
            ->assertForbidden();

        $this->actingAs($cio)
            ->postJson("/api/v1/events/{$event->id}/staff-invitations", [
                'candidate_email' => 'not-registered@example.test',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('candidate_email');

        $this->assertDatabaseCount('event_officers', 0);
    }

    public function test_candidate_must_accept_or_reject_and_legacy_role_does_not_grant_staff_access(): void
    {
        $cio = $this->user();
        $acceptedCandidate = $this->user();
        $rejectingCandidate = $this->user();
        $legacyOfficer = $this->user(UserRole::CHECK_IN_OFFICER);
        $event = $this->eventFor($cio, ['status' => EventStatus::DRAFT]);

        $accepted = $this->invite($cio, $event, $acceptedCandidate);
        $rejected = $this->invite($cio, $event, $rejectingCandidate);
        $unrelatedUser = $this->user();

        $this->actingAs($unrelatedUser)
            ->postJson("/api/v1/staff-invitations/{$accepted->id}/accept")
            ->assertForbidden();
        $this->actingAs($unrelatedUser)
            ->getJson('/api/v1/staff-invitations/mine')
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $this->actingAs($legacyOfficer)
            ->postJson("/api/v1/staff-invitations/{$accepted->id}/accept")
            ->assertForbidden();

        $this->actingAs($acceptedCandidate)
            ->getJson("/api/v1/events/{$event->id}")
            ->assertForbidden();

        $this->accept($acceptedCandidate, $accepted);

        $this->actingAs($acceptedCandidate)
            ->getJson("/api/v1/events/{$event->id}")
            ->assertOk();
        $this->assertSame([$event->id], $acceptedCandidate->fresh()->staffEvents()->pluck('events.id')->all());

        $this->actingAs($rejectingCandidate)
            ->postJson("/api/v1/staff-invitations/{$rejected->id}/reject", [
                'reason' => 'Tidak tersedia pada tanggal event.',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', StaffInvitation::STATUS_REJECTED);
        $this->assertDatabaseHas('event_officers', [
            'id' => $rejected->event_officer_id,
            'status' => EventOfficer::STATUS_REJECTED,
        ]);
        $this->assertSame(0, $legacyOfficer->fresh()->staffEvents()->count());
    }

    public function test_invitation_expires_after_seven_days_and_acceptance_records_expiry(): void
    {
        $cio = $this->user();
        $candidate = $this->user();
        $event = $this->eventFor($cio);
        $invitation = $this->invite($cio, $event, $candidate);

        $this->travel(7)->days();

        $this->actingAs($candidate)
            ->postJson("/api/v1/staff-invitations/{$invitation->id}/accept")
            ->assertStatus(409);

        $this->assertDatabaseHas('staff_invitations', [
            'id' => $invitation->id,
            'status' => StaffInvitation::STATUS_EXPIRED,
        ]);
        $this->assertDatabaseHas('event_officers', [
            'id' => $invitation->event_officer_id,
            'status' => EventOfficer::STATUS_EXPIRED,
        ]);
        $this->assertDatabaseHas('staff_assignment_history', [
            'staff_invitation_id' => $invitation->id,
            'action' => 'EXPIRED',
            'actor_user_id' => null,
        ]);
    }

    public function test_terminal_invitation_can_be_resent_as_a_new_numbered_cycle(): void
    {
        $cio = $this->user();
        $candidate = $this->user();
        $event = $this->eventFor($cio);
        $first = $this->invite($cio, $event, $candidate);

        $this->actingAs($candidate)
            ->postJson("/api/v1/staff-invitations/{$first->id}/reject")
            ->assertOk();

        $second = $this->invite($cio, $event, $candidate);

        $this->assertSame(2, $second->invitation_number);
        $this->assertSame(StaffInvitation::STATUS_REJECTED, $first->fresh()->status);
        $this->assertSame(StaffInvitation::STATUS_PENDING, $second->status);
        $this->assertSame($second->id, $second->assignment->latestInvitation->id);

        $this->actingAs($candidate)
            ->postJson("/api/v1/staff-invitations/{$first->id}/accept")
            ->assertStatus(409);

        $this->assertDatabaseHas('staff_assignment_history', [
            'event_officer_id' => $first->event_officer_id,
            'action' => 'REINVITED',
            'from_status' => StaffInvitation::STATUS_REJECTED,
            'to_status' => StaffInvitation::STATUS_PENDING,
        ]);
    }

    public function test_second_invite_is_rejected_while_the_latest_invitation_is_pending(): void
    {
        $cio = $this->user();
        $candidate = $this->user();
        $event = $this->eventFor($cio);
        $first = $this->invite($cio, $event, $candidate);

        $this->actingAs($cio)
            ->postJson("/api/v1/events/{$event->id}/staff-invitations", [
                'candidate_email' => $candidate->email,
            ])
            ->assertStatus(409);

        $this->assertDatabaseCount('staff_invitations', 1);
        $this->assertSame(1, $first->assignment->invitations()->count());
    }

    public function test_one_user_can_hold_independent_event_assignments_and_only_cio_can_revoke(): void
    {
        $firstCio = $this->user();
        $secondCio = $this->user();
        $candidate = $this->user();
        $firstEvent = $this->eventFor($firstCio, ['status' => EventStatus::DRAFT]);
        $secondEvent = $this->eventFor($secondCio, ['status' => EventStatus::DRAFT]);
        $firstInvitation = $this->invite($firstCio, $firstEvent, $candidate);
        $secondInvitation = $this->invite($secondCio, $secondEvent, $candidate);
        $this->accept($candidate, $firstInvitation);
        $this->accept($candidate, $secondInvitation);

        $firstAssignment = EventOfficer::query()->findOrFail($firstInvitation->event_officer_id);

        $this->actingAs($candidate)
            ->deleteJson("/api/v1/events/{$firstEvent->id}/staff-assignments/{$firstAssignment->id}")
            ->assertForbidden();

        $this->actingAs($firstCio)
            ->deleteJson("/api/v1/events/{$firstEvent->id}/staff-assignments/{$firstAssignment->id}")
            ->assertNoContent();

        $this->assertSame(EventOfficer::STATUS_REVOKED, $firstAssignment->fresh()->status);
        $this->assertSame([$secondEvent->id], $candidate->fresh()->staffEvents()->pluck('events.id')->all());
        $this->assertDatabaseHas('staff_invitations', [
            'id' => $firstInvitation->id,
            'status' => StaffInvitation::STATUS_REVOKED,
        ]);
        $this->assertDatabaseHas('staff_assignment_history', [
            'staff_invitation_id' => $firstInvitation->id,
            'action' => 'REVOKED',
            'actor_user_id' => $firstCio->id,
        ]);
    }

    public function test_staff_and_platform_admin_cannot_manage_foreign_event_or_read_admin_only_data(): void
    {
        $cio = $this->user();
        $otherCio = $this->user();
        $candidate = $this->user();
        $admin = $this->user(UserRole::SUPER_ADMIN);
        $event = $this->eventFor($cio, ['status' => EventStatus::DRAFT]);
        $otherEvent = $this->eventFor($otherCio, ['status' => EventStatus::DRAFT]);
        $invitation = $this->invite($cio, $event, $candidate);
        $this->accept($candidate, $invitation);

        $this->actingAs($candidate)
            ->getJson("/api/v1/events/{$otherEvent->id}")
            ->assertForbidden();
        $this->actingAs($candidate)
            ->getJson("/api/v1/events/{$otherEvent->id}/staff")
            ->assertForbidden();
        $this->actingAs($admin)
            ->getJson("/api/v1/events/{$event->id}/staff")
            ->assertForbidden();
        $this->actingAs($admin)
            ->getJson("/api/v1/reports/events/{$event->id}")
            ->assertForbidden();
        $this->actingAs($admin)
            ->postJson("/api/v1/events/{$event->id}/staff-invitations", [
                'candidate_email' => $candidate->email,
            ])
            ->assertForbidden();
        $this->actingAs($admin)
            ->getJson('/api/v1/check-in/events')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_expired_invitation_is_materialized_before_cio_reinvite(): void
    {
        $cio = $this->user();
        $candidate = $this->user();
        $event = $this->eventFor($cio);
        $first = $this->invite($cio, $event, $candidate);

        $this->travel(8)->days();
        $this->actingAs($cio)->getJson("/api/v1/events/{$event->id}/staff")->assertOk();

        $second = $this->invite($cio, $event, $candidate);

        $this->assertSame(StaffInvitation::STATUS_EXPIRED, $first->fresh()->status);
        $this->assertSame(2, $second->invitation_number);
        $this->assertSame(StaffInvitation::STATUS_PENDING, $second->status);
    }

    public function test_cancelled_event_revokes_current_staff_assignment_and_keeps_audit(): void
    {
        $cio = $this->user();
        $candidate = $this->user();
        $event = $this->eventFor($cio);
        $invitation = $this->invite($cio, $event, $candidate);
        $this->accept($candidate, $invitation);

        $this->actingAs($cio)
            ->patchJson("/api/v1/events/{$event->id}/status", [
                'status' => EventStatus::CANCELLED->value,
            ])
            ->assertOk();

        $this->assertDatabaseHas('staff_invitations', [
            'id' => $invitation->id,
            'status' => StaffInvitation::STATUS_REVOKED,
        ]);
        $this->assertDatabaseHas('staff_assignment_history', [
            'staff_invitation_id' => $invitation->id,
            'action' => 'EVENT_CANCELLED',
            'actor_user_id' => $cio->id,
        ]);
        $this->assertSame(0, $candidate->fresh()->staffEvents()->count());
    }

    public function test_history_and_terminal_invitation_rows_are_protected_from_mutation(): void
    {
        $cio = $this->user();
        $candidate = $this->user();
        $event = $this->eventFor($cio);
        $invitation = $this->invite($cio, $event, $candidate);
        $this->accept($candidate, $invitation);

        $history = StaffAssignmentHistory::query()
            ->where('staff_invitation_id', $invitation->id)
            ->firstOrFail();

        try {
            $history->delete();
            $this->fail('Staff assignment history must not be deleted.');
        } catch (QueryException) {
            $this->assertDatabaseHas('staff_assignment_history', ['id' => $history->id]);
        }

        try {
            $invitation->fresh()->delete();
            $this->fail('Staff invitation history must not be deleted.');
        } catch (QueryException) {
            $this->assertDatabaseHas('staff_invitations', ['id' => $invitation->id]);
        }
    }

    public function test_invitation_number_unique_constraint_rejects_a_duplicate_cycle_number(): void
    {
        $cio = $this->user();
        $candidate = $this->user();
        $event = $this->eventFor($cio);
        $invitation = $this->invite($cio, $event, $candidate);
        $assignment = $invitation->assignment;

        $insert = [
            'event_officer_id' => $assignment->id,
            'invited_by' => $cio->id,
            'invitation_number' => 2,
            'status' => StaffInvitation::STATUS_PENDING,
            'expires_at' => now()->addDays(7),
            'created_at' => now(),
            'updated_at' => now(),
        ];

        DB::table('staff_invitations')->insert($insert);

        try {
            DB::table('staff_invitations')->insert($insert);
            $this->fail('Duplicate invitation numbers must be rejected.');
        } catch (QueryException) {
            $this->assertSame(
                1,
                DB::table('staff_invitations')
                    ->where('event_officer_id', $assignment->id)
                    ->where('invitation_number', 2)
                    ->count(),
            );
        }
    }
}
