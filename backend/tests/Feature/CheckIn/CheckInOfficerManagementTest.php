<?php

namespace Tests\Feature\CheckIn;

use App\Enums\CheckInOfficerApplicationStatus;
use App\Enums\EventStatus;
use App\Enums\UserRole;
use App\Models\Attendance;
use App\Models\CheckInOfficerApplication;
use App\Models\Event;
use App\Models\Organization;
use App\Models\OrganizationCheckInOfficer;
use App\Models\OrganizationMember;
use App\Models\StaffInvitation;
use App\Models\User;
use App\Models\UserRoleAssignment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Staff\CreatesStaffAssignments;
use Tests\TestCase;

class CheckInOfficerManagementTest extends TestCase
{
    use CreatesStaffAssignments;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withHeader('Origin', 'http://localhost:8000');
    }

    private function userWithRole(UserRole $role): User
    {
        $user = User::factory()->create();
        UserRoleAssignment::create(['user_id' => $user->id, 'role' => $role->value]);

        return $user;
    }

    private function addMember(User $user, Organization $organization): void
    {
        OrganizationMember::create([
            'organization_id' => $organization->id,
            'user_id' => $user->id,
            'role' => OrganizationMember::ROLE_MEMBER,
        ]);
    }

    private function organizationAdminOf(Organization $organization): User
    {
        $admin = $this->userWithRole(UserRole::ORGANIZATION_ADMIN);
        $this->addMember($admin, $organization);
        $organization->cio_user_id = $admin->id;
        $organization->save();

        return $admin;
    }

    private function liveEvent(Organization $organization, array $overrides = []): Event
    {
        return Event::factory()->create(array_merge([
            'organization_id' => $organization->id,
            'status' => EventStatus::PUBLISHED,
            'event_start' => now()->subHour(),
            'event_end' => now()->addHours(2),
            'ticket_price' => 0,
            'capacity' => 10,
            'reserved_count' => 0,
            'sold_count' => 0,
        ], $overrides));
    }

    private function submitApplication(User $user, Organization $organization): int
    {
        $this->addMember($user, $organization);

        return $this->actingAs($user)
            ->postJson('/api/v1/check-in/officer-applications', [
                'organization_id' => $organization->id,
            ])
            ->assertCreated()
            ->json('data.id');
    }

    public function test_only_organization_members_can_apply_and_pending_is_not_scan_authority(): void
    {
        $organization = Organization::factory()->create();
        $applicant = $this->userWithRole(UserRole::STUDENT);
        $event = $this->liveEvent($organization);
        $applicationId = $this->submitApplication($applicant, $organization);
        $event->officers()->attach($applicant->id);
        UserRoleAssignment::create([
            'user_id' => $applicant->id,
            'role' => UserRole::CHECK_IN_OFFICER->value,
        ]);
        $participant = $this->userWithRole(UserRole::STUDENT);
        $registration = $this->actingAs($participant)
            ->postJson('/api/v1/registrations', ['event_id' => $event->id])
            ->assertCreated()
            ->json('data');

        $this->assertDatabaseHas('check_in_officer_applications', [
            'id' => $applicationId,
            'status' => 'PENDING',
        ]);

        $this->actingAs($applicant)
            ->postJson('/api/v1/check-in/validate', [
                'token' => $registration['ticket_token'],
                'event_id' => $event->id,
            ])
            ->assertForbidden();
        $this->assertSame(0, Attendance::count());

        $this->actingAs($this->userWithRole(UserRole::SUPER_ADMIN))
            ->postJson("/api/v1/check-in/officer-applications/{$applicationId}/approve")
            ->assertNotFound();

        $this->assertDatabaseHas('check_in_officer_applications', [
            'id' => $applicationId,
            'status' => CheckInOfficerApplicationStatus::PENDING->value,
        ]);
        $this->assertDatabaseMissing('organization_check_in_officers', [
            'organization_id' => $organization->id,
        ]);

        $nonMember = $this->userWithRole(UserRole::STUDENT);
        $this->actingAs($nonMember)
            ->postJson('/api/v1/check-in/officer-applications', [
                'organization_id' => $organization->id,
            ])
            ->assertForbidden();
    }

    public function test_legacy_admin_staff_review_endpoints_are_disabled(): void
    {
        $organization = Organization::factory()->create();
        $applicant = $this->userWithRole(UserRole::STUDENT);
        $applicationId = $this->submitApplication($applicant, $organization);
        $admin = $this->userWithRole(UserRole::SUPER_ADMIN);

        $this->actingAs($this->userWithRole(UserRole::ORGANIZATION_ADMIN))
            ->postJson("/api/v1/check-in/officer-applications/{$applicationId}/approve")
            ->assertNotFound();

        $this->actingAs($this->userWithRole(UserRole::STUDENT))
            ->getJson('/api/v1/check-in/officer-applications')
            ->assertStatus(405);

        $this->actingAs($admin)
            ->getJson('/api/v1/check-in/officer-applications')
            ->assertStatus(405);

        $this->actingAs($admin)
            ->postJson("/api/v1/check-in/officer-applications/{$applicationId}/reject", [
                'review_note' => 'Review administratif dinonaktifkan.',
            ])
            ->assertNotFound();

        $this->actingAs($admin)
            ->deleteJson("/api/v1/check-in/officers/{$organization->id}")
            ->assertNotFound();
    }

    public function test_staff_applications_remain_pending_without_platform_review(): void
    {
        $organization = Organization::factory()->create();
        $firstApplicant = $this->userWithRole(UserRole::STUDENT);
        $secondApplicant = $this->userWithRole(UserRole::STUDENT);

        $firstApplicationId = $this->submitApplication($firstApplicant, $organization);
        $secondApplicationId = $this->submitApplication($secondApplicant, $organization);

        $this->assertDatabaseHas('check_in_officer_applications', [
            'id' => $firstApplicationId,
            'status' => CheckInOfficerApplicationStatus::PENDING->value,
        ]);
        $this->assertDatabaseHas('check_in_officer_applications', [
            'id' => $secondApplicationId,
            'status' => CheckInOfficerApplicationStatus::PENDING->value,
        ]);
        $this->assertDatabaseCount('organization_check_in_officers', 0);
        $this->assertDatabaseMissing('user_roles', [
            'user_id' => $firstApplicant->id,
            'role' => UserRole::CHECK_IN_OFFICER->value,
        ]);
        $this->assertDatabaseMissing('user_roles', [
            'user_id' => $secondApplicant->id,
            'role' => UserRole::CHECK_IN_OFFICER->value,
        ]);
    }

    public function test_platform_admin_cannot_reject_legacy_staff_applications(): void
    {
        $organization = Organization::factory()->create();
        $applicant = $this->userWithRole(UserRole::STUDENT);
        $applicationId = $this->submitApplication($applicant, $organization);
        $admin = $this->userWithRole(UserRole::SUPER_ADMIN);

        $this->actingAs($admin)
            ->postJson("/api/v1/check-in/officer-applications/{$applicationId}/reject", [
                'review_note' => 'Belum memenuhi ketentuan organisasi.',
            ])
            ->assertNotFound();

        $this->assertDatabaseHas('check_in_officer_applications', [
            'id' => $applicationId,
            'status' => CheckInOfficerApplicationStatus::PENDING->value,
        ]);
        $this->assertDatabaseMissing('user_roles', [
            'user_id' => $applicant->id,
            'role' => UserRole::CHECK_IN_OFFICER->value,
        ]);
    }

    public function test_cio_can_invite_registered_user_without_legacy_organization_approval(): void
    {
        $organization = Organization::factory()->create();
        $otherOrganization = Organization::factory()->create();
        $officer = $this->userWithRole(UserRole::STUDENT);
        $ownEvent = $this->liveEvent($organization);
        $otherEvent = $this->liveEvent($otherOrganization);
        $organizationAdmin = $this->organizationAdminOf($organization);
        $otherOrganizationAdmin = $this->organizationAdminOf($otherOrganization);

        $this->actingAs($organizationAdmin)
            ->postJson("/api/v1/events/{$ownEvent->id}/staff-invitations", [
                'candidate_email' => $officer->email,
            ])
            ->assertCreated()
            ->assertJsonPath('data.status', StaffInvitation::STATUS_PENDING);

        $this->actingAs($otherOrganizationAdmin)
            ->postJson("/api/v1/events/{$ownEvent->id}/staff-invitations", [
                'candidate_email' => $officer->email,
            ])
            ->assertForbidden();

        $this->assertDatabaseHas('event_officers', [
            'event_id' => $ownEvent->id,
            'user_id' => $officer->id,
            'status' => 'PENDING',
        ]);
        $this->assertDatabaseMissing('event_officers', ['event_id' => $otherEvent->id]);
    }

    public function test_check_in_event_list_contains_only_assigned_live_events_across_organizations(): void
    {
        $organization = Organization::factory()->create();
        $otherOrganization = Organization::factory()->create();
        $officer = $this->userWithRole(UserRole::CHECK_IN_OFFICER);

        $liveEvent = $this->liveEvent($organization);
        $futureEvent = $this->liveEvent($organization, [
            'event_start' => now()->addDay(),
            'event_end' => now()->addDays(2),
        ]);
        $foreignEvent = $this->liveEvent($otherOrganization);
        $this->createAcceptedStaffAssignment($officer, $liveEvent);
        $this->createAcceptedStaffAssignment($officer, $foreignEvent);

        $response = $this->actingAs($officer)->getJson('/api/v1/check-in/events');

        $response
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonFragment(['id' => $liveEvent->id])
            ->assertJsonFragment(['id' => $foreignEvent->id])
            ->assertJsonMissing(['id' => $futureEvent->id]);
    }

    public function test_platform_admin_cannot_revoke_event_staff_assignments(): void
    {
        $organization = Organization::factory()->create();
        $officer = $this->userWithRole(UserRole::STUDENT);
        $admin = $this->userWithRole(UserRole::SUPER_ADMIN);
        $event = $this->liveEvent($organization);
        $organizationAdmin = $this->organizationAdminOf($organization);
        $invitation = $this->createAcceptedStaffAssignment($officer, $event);
        $participant = $this->userWithRole(UserRole::STUDENT);
        $registration = $this->actingAs($participant)
            ->postJson('/api/v1/registrations', ['event_id' => $event->id])
            ->assertCreated()
            ->json('data');

        $this->actingAs($admin)
            ->deleteJson(
                "/api/v1/events/{$event->id}/staff-assignments/{$invitation->event_officer_id}",
            )
            ->assertForbidden();
        $this->assertDatabaseHas('event_officers', [
            'event_id' => $event->id,
            'user_id' => $officer->id,
            'status' => 'ACCEPTED',
        ]);
        $this->actingAs($officer)
            ->postJson('/api/v1/check-in/validate', [
                'token' => $registration['ticket_token'],
                'event_id' => $event->id,
            ])
            ->assertOk();
        $this->assertSame(1, Attendance::count());
    }

    public function test_students_cannot_access_check_in_portal_endpoints(): void
    {
        $student = $this->userWithRole(UserRole::STUDENT);
        $event = $this->liveEvent(Organization::factory()->create());

        $this->actingAs($student)
            ->getJson('/api/v1/check-in/events')
            ->assertOk()
            ->assertJsonCount(0, 'data');
        $this->actingAs($student)
            ->getJson('/api/v1/check-in/history')
            ->assertOk()
            ->assertJsonCount(0, 'data');
        $this->actingAs($student)
            ->postJson('/api/v1/check-in/validate', [
                'token' => 'not-a-token',
                'event_id' => $event->id,
            ])
            ->assertForbidden();
    }

    public function test_officer_history_is_read_only_and_contains_minimal_participant_data(): void
    {
        $organization = Organization::factory()->create();
        $officer = $this->userWithRole(UserRole::CHECK_IN_OFFICER);
        $event = $this->liveEvent($organization);
        $this->createAcceptedStaffAssignment($officer, $event);
        $student = $this->userWithRole(UserRole::STUDENT);
        $student->forceFill(['email' => 'private.student@example.test'])->save();

        $registration = $this->actingAs($student)
            ->postJson('/api/v1/registrations', ['event_id' => $event->id])
            ->assertCreated()
            ->json('data');

        $this->actingAs($officer)
            ->postJson('/api/v1/check-in/validate', [
                'token' => $registration['ticket_token'],
                'event_id' => $event->id,
            ])
            ->assertOk();

        $historyResponse = $this->actingAs($officer)->getJson('/api/v1/check-in/history');
        $historyResponse
            ->assertOk()
            ->assertJsonPath('data.0.event.id', $event->id)
            ->assertJsonPath('data.0.participant_name', $student->name)
            ->assertJsonMissing(['email' => $student->email]);
        $this->assertStringNotContainsString($student->email, $historyResponse->getContent());

        $this->actingAs($officer)
            ->putJson('/api/v1/check-in/history', ['checked_in_at' => now()->toIso8601String()])
            ->assertStatus(405);
        $this->assertSame(1, Attendance::count());
    }

    public function test_public_organization_list_flags_active_officer_and_hides_inactive_organizations(): void
    {
        $available = Organization::factory()->create(['name' => 'Organisasi Tersedia']);
        $taken = Organization::factory()->create(['name' => 'Organisasi Terisi']);
        $inactive = Organization::factory()->create([
            'name' => 'Organisasi Nonaktif',
            'status' => Organization::STATUS_INACTIVE,
        ]);

        $officer = $this->userWithRole(UserRole::CHECK_IN_OFFICER);
        $application = CheckInOfficerApplication::create([
            'organization_id' => $taken->id,
            'user_id' => $officer->id,
            'status' => 'APPROVED',
        ]);
        OrganizationCheckInOfficer::create([
            'organization_id' => $taken->id,
            'user_id' => $officer->id,
            'application_id' => $application->id,
            'approved_by' => $officer->id,
            'approved_at' => now(),
        ]);

        $response = $this->getJson('/api/v1/check-in/officer-organizations/public');

        $response->assertOk()->assertJsonCount(2, 'data');

        $organizations = collect($response->json('data'))->keyBy('id');

        $this->assertTrue($organizations[$available->id]['has_active_officer'] === false);
        $this->assertTrue($organizations[$taken->id]['has_active_officer'] === true);
        $this->assertArrayNotHasKey($inactive->id, $organizations->all());
    }

    public function test_staff_dashboard_is_limited_to_the_authenticated_user(): void
    {
        $organization = Organization::factory()->create();
        $officer = $this->userWithRole(UserRole::CHECK_IN_OFFICER);
        $event = $this->liveEvent($organization);
        $this->createAcceptedStaffAssignment($officer, $event);

        $this->actingAs($officer)
            ->getJson('/api/v1/staff/dashboard')
            ->assertOk()
            ->assertJsonPath('data.assigned_events_count', 1)
            ->assertJsonPath('data.assigned_events.0.id', $event->id);

        $this->actingAs($this->userWithRole(UserRole::STUDENT))
            ->getJson('/api/v1/staff/dashboard')
            ->assertOk()
            ->assertJsonPath('data.assigned_events_count', 0);

        $this->actingAs($this->userWithRole(UserRole::ORGANIZATION_ADMIN))
            ->getJson('/api/v1/staff/dashboard')
            ->assertOk()
            ->assertJsonPath('data.assigned_events_count', 0);
    }

    public function test_officer_without_active_assignment_cannot_use_scan_endpoints(): void
    {
        $officer = $this->userWithRole(UserRole::CHECK_IN_OFFICER);
        $event = $this->liveEvent(Organization::factory()->create());

        $this->actingAs($officer)
            ->getJson('/api/v1/check-in/events')
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $this->actingAs($officer)
            ->postJson('/api/v1/check-in/validate', ['token' => 'any-token', 'event_id' => $event->id])
            ->assertForbidden();

        $this->actingAs($officer)
            ->postJson('/api/v1/tickets/validate', ['token' => 'any-token', 'event_id' => $event->id])
            ->assertForbidden();

        $this->actingAs($officer)
            ->getJson('/api/v1/check-in/history')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_disabled_officer_cannot_scan_but_keeps_history_access(): void
    {
        $organization = Organization::factory()->create();
        $officer = $this->userWithRole(UserRole::CHECK_IN_OFFICER);
        $application = CheckInOfficerApplication::create([
            'organization_id' => $organization->id,
            'user_id' => $officer->id,
            'status' => 'DISABLED',
        ]);
        $event = $this->liveEvent($organization);

        $this->actingAs($officer)
            ->getJson('/api/v1/check-in/events')
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $this->actingAs($officer)
            ->postJson('/api/v1/check-in/validate', [
                'token' => 'any-token',
                'event_id' => $event->id,
            ])
            ->assertForbidden();

        $this->actingAs($officer)
            ->getJson('/api/v1/check-in/history')
            ->assertOk();

        $this->assertDatabaseHas('check_in_officer_applications', [
            'id' => $application->id,
            'status' => 'DISABLED',
        ]);
    }
}
