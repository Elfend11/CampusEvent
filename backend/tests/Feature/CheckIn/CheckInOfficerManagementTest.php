<?php

namespace Tests\Feature\CheckIn;

use App\Enums\EventStatus;
use App\Enums\UserRole;
use App\Models\Attendance;
use App\Models\CheckInOfficerApplication;
use App\Models\Event;
use App\Models\Organization;
use App\Models\OrganizationCheckInOfficer;
use App\Models\OrganizationMember;
use App\Models\User;
use App\Models\UserRoleAssignment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckInOfficerManagementTest extends TestCase
{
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
            ->assertOk();

        $nonMember = $this->userWithRole(UserRole::STUDENT);
        $this->actingAs($nonMember)
            ->postJson('/api/v1/check-in/officer-applications', [
                'organization_id' => $organization->id,
            ])
            ->assertForbidden();
    }

    public function test_only_super_admin_can_review_applications(): void
    {
        $organization = Organization::factory()->create();
        $applicant = $this->userWithRole(UserRole::STUDENT);
        $applicationId = $this->submitApplication($applicant, $organization);
        $admin = $this->userWithRole(UserRole::SUPER_ADMIN);

        $this->actingAs($this->userWithRole(UserRole::ORGANIZATION_ADMIN))
            ->postJson("/api/v1/check-in/officer-applications/{$applicationId}/approve")
            ->assertForbidden();

        $this->actingAs($this->userWithRole(UserRole::STUDENT))
            ->getJson('/api/v1/check-in/officer-applications')
            ->assertForbidden();

        $this->actingAs($admin)
            ->getJson('/api/v1/check-in/officer-applications')
            ->assertOk()
            ->assertJsonPath('data.0.applicant.id', $applicant->id)
            ->assertJsonPath('data.0.organization.id', $organization->id);
    }

    public function test_organization_has_at_most_one_approved_officer(): void
    {
        $organization = Organization::factory()->create();
        $firstApplicant = $this->userWithRole(UserRole::STUDENT);
        $secondApplicant = $this->userWithRole(UserRole::STUDENT);
        $admin = $this->userWithRole(UserRole::SUPER_ADMIN);

        $firstApplicationId = $this->submitApplication($firstApplicant, $organization);
        $secondApplicationId = $this->submitApplication($secondApplicant, $organization);

        $this->actingAs($admin)
            ->postJson("/api/v1/check-in/officer-applications/{$firstApplicationId}/approve")
            ->assertOk()
            ->assertJsonPath('data.status', 'APPROVED');

        $this->actingAs($admin)
            ->postJson("/api/v1/check-in/officer-applications/{$secondApplicationId}/approve")
            ->assertStatus(409);

        $this->assertSame(1, OrganizationCheckInOfficer::where('organization_id', $organization->id)->count());
        $this->assertDatabaseHas('user_roles', [
            'user_id' => $firstApplicant->id,
            'role' => UserRole::CHECK_IN_OFFICER->value,
        ]);
        $this->assertDatabaseMissing('user_roles', [
            'user_id' => $secondApplicant->id,
            'role' => UserRole::CHECK_IN_OFFICER->value,
        ]);

        $this->actingAs($admin)
            ->getJson('/api/v1/check-in/officer-applications')
            ->assertOk()
            ->assertJsonCount(1, 'active_officers')
            ->assertJsonPath('active_officers.0.organization_id', $organization->id);
    }

    public function test_rejected_application_does_not_grant_officer_role(): void
    {
        $organization = Organization::factory()->create();
        $applicant = $this->userWithRole(UserRole::STUDENT);
        $applicationId = $this->submitApplication($applicant, $organization);
        $admin = $this->userWithRole(UserRole::SUPER_ADMIN);

        $this->actingAs($admin)
            ->postJson("/api/v1/check-in/officer-applications/{$applicationId}/reject", [
                'review_note' => 'Belum memenuhi ketentuan organisasi.',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'REJECTED')
            ->assertJsonPath('data.review_note', 'Belum memenuhi ketentuan organisasi.');

        $this->assertDatabaseMissing('user_roles', [
            'user_id' => $applicant->id,
            'role' => UserRole::CHECK_IN_OFFICER->value,
        ]);
    }

    public function test_event_assignment_requires_officer_approved_for_same_organization(): void
    {
        $organization = Organization::factory()->create();
        $otherOrganization = Organization::factory()->create();
        $officer = $this->userWithRole(UserRole::STUDENT);
        $admin = $this->userWithRole(UserRole::SUPER_ADMIN);
        $applicationId = $this->submitApplication($officer, $organization);
        $ownEvent = $this->liveEvent($organization);
        $otherEvent = $this->liveEvent($otherOrganization);

        $this->actingAs($admin)
            ->postJson("/api/v1/check-in/officer-applications/{$applicationId}/approve")
            ->assertOk();

        $this->actingAs($admin)
            ->postJson("/api/v1/events/{$ownEvent->id}/officers", ['user_id' => $officer->id])
            ->assertCreated();

        $this->actingAs($admin)
            ->postJson("/api/v1/events/{$otherEvent->id}/officers", ['user_id' => $officer->id])
            ->assertStatus(422);

        $this->assertDatabaseMissing('event_officers', [
            'event_id' => $otherEvent->id,
            'user_id' => $officer->id,
        ]);
    }

    public function test_officer_event_list_contains_only_assigned_live_events_in_their_organization(): void
    {
        $organization = Organization::factory()->create();
        $otherOrganization = Organization::factory()->create();
        $officer = $this->userWithRole(UserRole::CHECK_IN_OFFICER);
        $admin = $this->userWithRole(UserRole::SUPER_ADMIN);
        $application = CheckInOfficerApplication::create([
            'organization_id' => $organization->id,
            'user_id' => $officer->id,
            'status' => 'APPROVED',
            'reviewed_by' => $admin->id,
            'reviewed_at' => now(),
        ]);
        OrganizationCheckInOfficer::create([
            'organization_id' => $organization->id,
            'user_id' => $officer->id,
            'application_id' => $application->id,
            'approved_by' => $admin->id,
            'approved_at' => now(),
        ]);

        $liveEvent = $this->liveEvent($organization);
        $futureEvent = $this->liveEvent($organization, [
            'event_start' => now()->addDay(),
            'event_end' => now()->addDays(2),
        ]);
        $foreignEvent = $this->liveEvent($otherOrganization);
        $liveEvent->officers()->attach($officer->id);
        $futureEvent->officers()->attach($officer->id);
        $foreignEvent->officers()->attach($officer->id);

        $response = $this->actingAs($officer)->getJson('/api/v1/check-in/events');

        $response
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $liveEvent->id);
    }

    public function test_disabling_officer_revokes_event_scan_access(): void
    {
        $organization = Organization::factory()->create();
        $otherOrganization = Organization::factory()->create();
        $officer = $this->userWithRole(UserRole::STUDENT);
        $admin = $this->userWithRole(UserRole::SUPER_ADMIN);
        $applicationId = $this->submitApplication($officer, $organization);
        $otherApplicationId = $this->submitApplication($officer, $otherOrganization);
        $event = $this->liveEvent($organization);
        $otherEvent = $this->liveEvent($otherOrganization);

        $this->actingAs($admin)
            ->postJson("/api/v1/check-in/officer-applications/{$applicationId}/approve")
            ->assertOk();
        $this->actingAs($admin)
            ->postJson("/api/v1/check-in/officer-applications/{$otherApplicationId}/approve")
            ->assertOk();
        $this->actingAs($admin)
            ->postJson("/api/v1/events/{$event->id}/officers", ['user_id' => $officer->id])
            ->assertCreated();
        $this->actingAs($admin)
            ->postJson("/api/v1/events/{$otherEvent->id}/officers", ['user_id' => $officer->id])
            ->assertCreated();
        $participant = $this->userWithRole(UserRole::STUDENT);
        $registration = $this->actingAs($participant)
            ->postJson('/api/v1/registrations', ['event_id' => $event->id])
            ->assertCreated()
            ->json('data');

        $this->actingAs($admin)
            ->deleteJson("/api/v1/check-in/officers/{$organization->id}")
            ->assertOk();

        $this->assertDatabaseHas('check_in_officer_applications', [
            'id' => $applicationId,
            'status' => 'DISABLED',
        ]);
        $this->assertDatabaseHas('check_in_officer_applications', [
            'id' => $otherApplicationId,
            'status' => 'DISABLED',
        ]);
        $this->assertDatabaseMissing('organization_check_in_officers', [
            'organization_id' => $organization->id,
        ]);
        $this->assertDatabaseMissing('organization_check_in_officers', [
            'organization_id' => $otherOrganization->id,
        ]);
        $this->assertDatabaseMissing('event_officers', [
            'event_id' => $event->id,
            'user_id' => $officer->id,
        ]);
        $this->assertDatabaseMissing('event_officers', [
            'event_id' => $otherEvent->id,
            'user_id' => $officer->id,
        ]);
        $this->actingAs($officer)
            ->postJson('/api/v1/check-in/validate', [
                'token' => $registration['ticket_token'],
                'event_id' => $event->id,
            ])
            ->assertForbidden();
        $this->assertSame(0, Attendance::count());
    }

    public function test_students_cannot_access_check_in_portal_endpoints(): void
    {
        $student = $this->userWithRole(UserRole::STUDENT);

        $this->actingAs($student)
            ->getJson('/api/v1/check-in/events')
            ->assertForbidden();
        $this->actingAs($student)
            ->getJson('/api/v1/check-in/history')
            ->assertForbidden();
        $this->actingAs($student)
            ->postJson('/api/v1/check-in/validate', ['token' => 'not-a-token'])
            ->assertForbidden();
    }

    public function test_officer_history_is_read_only_and_contains_minimal_participant_data(): void
    {
        $organization = Organization::factory()->create();
        $officer = $this->userWithRole(UserRole::CHECK_IN_OFFICER);
        $admin = $this->userWithRole(UserRole::SUPER_ADMIN);
        $application = CheckInOfficerApplication::create([
            'organization_id' => $organization->id,
            'user_id' => $officer->id,
            'status' => 'APPROVED',
        ]);
        OrganizationCheckInOfficer::create([
            'organization_id' => $organization->id,
            'user_id' => $officer->id,
            'application_id' => $application->id,
            'approved_by' => $admin->id,
            'approved_at' => now(),
        ]);
        $event = $this->liveEvent($organization);
        $event->officers()->attach($officer->id);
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

    public function test_disabling_officer_preserves_historical_check_ins_and_history_access(): void
    {
        $organization = Organization::factory()->create();
        $officer = $this->userWithRole(UserRole::STUDENT);
        $admin = $this->userWithRole(UserRole::SUPER_ADMIN);
        $applicationId = $this->submitApplication($officer, $organization);
        $event = $this->liveEvent($organization);

        $this->actingAs($admin)
            ->postJson("/api/v1/check-in/officer-applications/{$applicationId}/approve")
            ->assertOk();
        $this->actingAs($admin)
            ->postJson("/api/v1/events/{$event->id}/officers", ['user_id' => $officer->id])
            ->assertCreated();

        $participant = $this->userWithRole(UserRole::STUDENT);
        $registration = $this->actingAs($participant)
            ->postJson('/api/v1/registrations', ['event_id' => $event->id])
            ->assertCreated()
            ->json('data');

        $this->actingAs($officer)
            ->postJson('/api/v1/check-in/validate', [
                'token' => $registration['ticket_token'],
                'event_id' => $event->id,
            ])
            ->assertOk();

        $attendance = Attendance::query()->firstOrFail();

        $this->actingAs($admin)
            ->deleteJson("/api/v1/check-in/officers/{$organization->id}")
            ->assertOk();

        $this->assertDatabaseHas('attendances', [
            'id' => $attendance->id,
            'ticket_id' => $attendance->ticket_id,
            'officer_id' => $officer->id,
        ]);
        $this->actingAs($officer)
            ->getJson('/api/v1/check-in/history')
            ->assertOk()
            ->assertJsonPath('data.0.id', $attendance->id);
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

    public function test_officer_dashboard_is_limited_to_the_authenticated_officer(): void
    {
        $organization = Organization::factory()->create();
        $officer = $this->userWithRole(UserRole::CHECK_IN_OFFICER);
        $application = CheckInOfficerApplication::create([
            'organization_id' => $organization->id,
            'user_id' => $officer->id,
            'status' => 'APPROVED',
        ]);
        OrganizationCheckInOfficer::create([
            'organization_id' => $organization->id,
            'user_id' => $officer->id,
            'application_id' => $application->id,
            'approved_by' => $officer->id,
            'approved_at' => now(),
        ]);
        $event = $this->liveEvent($organization);
        $event->officers()->attach($officer->id);

        $this->actingAs($officer)
            ->getJson('/api/v1/officer/dashboard')
            ->assertOk()
            ->assertJsonPath('data.status', 'APPROVED')
            ->assertJsonPath('data.active', true)
            ->assertJsonPath('data.assigned_events_count', 1)
            ->assertJsonPath('data.organizations.0.id', $organization->id)
            ->assertJsonPath('data.assigned_events.0.id', $event->id);

        $this->actingAs($this->userWithRole(UserRole::STUDENT))
            ->getJson('/api/v1/officer/dashboard')
            ->assertForbidden();

        $this->actingAs($this->userWithRole(UserRole::ORGANIZATION_ADMIN))
            ->getJson('/api/v1/officer/dashboard')
            ->assertForbidden();
    }

    public function test_officer_without_active_assignment_cannot_use_scan_endpoints(): void
    {
        $officer = $this->userWithRole(UserRole::CHECK_IN_OFFICER);

        $this->actingAs($officer)
            ->getJson('/api/v1/check-in/events')
            ->assertForbidden();

        $this->actingAs($officer)
            ->postJson('/api/v1/check-in/validate', ['token' => 'any-token'])
            ->assertForbidden();

        $this->actingAs($officer)
            ->postJson('/api/v1/tickets/validate', ['token' => 'any-token'])
            ->assertForbidden();

        $this->actingAs($officer)
            ->getJson('/api/v1/check-in/history')
            ->assertForbidden();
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
            ->assertForbidden();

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
