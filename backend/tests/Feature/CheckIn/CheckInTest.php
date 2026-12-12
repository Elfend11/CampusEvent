<?php

namespace Tests\Feature\CheckIn;

use App\Enums\EventStatus;
use App\Enums\PaymentStatus;
use App\Enums\RegistrationStatus;
use App\Enums\TicketStatus;
use App\Enums\UserRole;
use App\Models\Attendance;
use App\Models\Event;
use App\Models\Organization;
use App\Models\Payment;
use App\Models\Registration;
use App\Models\Ticket;
use App\Models\User;
use App\Models\UserRoleAssignment;
use App\Services\TicketService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\Feature\Staff\CreatesStaffAssignments;
use Tests\TestCase;

class CheckInTest extends TestCase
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

    private function freeEvent(array $overrides = []): Event
    {
        return Event::factory()->create(array_merge([
            'status' => EventStatus::PUBLISHED,
            'event_start' => now()->subHour(),
            'event_end' => now()->addHours(2),
            'ticket_price' => 0,
            'capacity' => 10,
            'reserved_count' => 0,
            'sold_count' => 0,
        ], $overrides));
    }

    /**
     * @return array{0: Event, 1: array<string, mixed>, 2: string}
     */
    private function issueFreeTicket(User $student, ?Event $event = null): array
    {
        $event ??= $this->freeEvent();

        $response = $this->actingAs($student)
            ->postJson('/api/v1/registrations', ['event_id' => $event->id])
            ->assertCreated();

        return [$event, $response->json('data'), $response->json('data.ticket_token')];
    }

    private function verifyOfficer(User $officer, Event $event, bool $assignToEvent = true): void
    {
        if ($assignToEvent) {
            $this->createAcceptedStaffAssignment($officer, $event);
        }
    }

    public function test_assigned_officer_can_check_in_valid_ticket(): void
    {
        $student = $this->userWithRole(UserRole::STUDENT);
        $officer = $this->userWithRole(UserRole::CHECK_IN_OFFICER);
        [$event, $registration, $token] = $this->issueFreeTicket($student);
        $this->verifyOfficer($officer, $event);

        $response = $this->actingAs($officer)
            ->postJson('/api/v1/check-in/validate', [
                'token' => $token,
                'event_id' => $event->id,
            ]);

        $response
            ->assertOk()
            ->assertJsonPath('valid', true)
            ->assertJsonPath('data.status', TicketStatus::USED->value)
            ->assertJsonPath('data.event.id', $event->id)
            ->assertJsonPath('data.owner.name', $student->name)
            ->assertJsonMissingPath('data.owner.email');

        $this->assertNotNull($response->json('data.attendance.checked_in_at'));

        $this->assertDatabaseHas('attendances', [
            'ticket_id' => $registration['ticket']['id'],
            'officer_id' => $officer->id,
        ]);
        $this->assertSame(TicketStatus::USED, Ticket::find($registration['ticket']['id'])->status);
        $this->assertSame(1, Attendance::count());
    }

    public function test_check_in_rejects_unknown_token(): void
    {
        $officer = $this->userWithRole(UserRole::CHECK_IN_OFFICER);
        $event = $this->freeEvent();
        $this->verifyOfficer($officer, $event);

        $this->actingAs($officer)
            ->postJson('/api/v1/check-in/validate', [
                'token' => 'token-palsu',
                'event_id' => $event->id,
            ])
            ->assertNotFound();
    }

    public function test_officer_not_assigned_to_event_cannot_check_in_ticket(): void
    {
        $student = $this->userWithRole(UserRole::STUDENT);
        $officer = $this->userWithRole(UserRole::CHECK_IN_OFFICER);
        [$event, , $token] = $this->issueFreeTicket($student);
        $this->verifyOfficer($officer, $event, false);

        $this->actingAs($officer)
            ->postJson('/api/v1/check-in/validate', [
                'token' => $token,
                'event_id' => $event->id,
            ])
            ->assertForbidden();

        $this->assertSame(0, Attendance::count());
    }

    public function test_check_in_rejects_ticket_for_different_event(): void
    {
        $student = $this->userWithRole(UserRole::STUDENT);
        $officer = $this->userWithRole(UserRole::CHECK_IN_OFFICER);
        [$event, , $token] = $this->issueFreeTicket($student);
        $this->verifyOfficer($officer, $event);
        $otherEvent = $this->freeEvent();
        $this->createAcceptedStaffAssignment($officer, $otherEvent);

        $this->actingAs($officer)
            ->postJson('/api/v1/check-in/validate', [
                'token' => $token,
                'event_id' => $otherEvent->id,
            ])
            ->assertStatus(422);

        $this->assertSame(0, Attendance::count());
    }

    public function test_officer_cannot_check_in_for_another_organization(): void
    {
        $student = $this->userWithRole(UserRole::STUDENT);
        $officer = $this->userWithRole(UserRole::CHECK_IN_OFFICER);
        $otherOrganizationEvent = $this->freeEvent();
        [, , $token] = $this->issueFreeTicket($student, $otherOrganizationEvent);
        $ownOrganizationEvent = $this->freeEvent();
        $this->verifyOfficer($officer, $ownOrganizationEvent);
        $otherOrganizationEvent->officers()->attach($officer->id);

        $this->actingAs($officer)
            ->postJson('/api/v1/check-in/validate', [
                'token' => $token,
                'event_id' => $otherOrganizationEvent->id,
            ])
            ->assertForbidden()
            ->assertJsonPath('data', null);

        $this->assertSame(0, Attendance::count());
    }

    public function test_second_check_in_is_rejected_and_attendance_recorded_once(): void
    {
        $student = $this->userWithRole(UserRole::STUDENT);
        $officer = $this->userWithRole(UserRole::CHECK_IN_OFFICER);
        [$event, $registration, $token] = $this->issueFreeTicket($student);
        $this->verifyOfficer($officer, $event);

        $this->actingAs($officer)
            ->postJson('/api/v1/check-in/validate', [
                'token' => $token,
                'event_id' => $event->id,
            ])
            ->assertOk();

        $this->actingAs($officer)
            ->postJson('/api/v1/check-in/validate', [
                'token' => $token,
                'event_id' => $event->id,
            ])
            ->assertStatus(409)
            ->assertJsonPath('data.status', TicketStatus::USED->value);

        $this->assertSame(1, Attendance::count());
        $this->assertSame(
            1,
            Attendance::where('ticket_id', $registration['ticket']['id'])->count(),
        );
    }

    public function test_void_ticket_cannot_be_checked_in(): void
    {
        $student = $this->userWithRole(UserRole::STUDENT);
        $officer = $this->userWithRole(UserRole::CHECK_IN_OFFICER);
        [$event, $registration, $token] = $this->issueFreeTicket($student);
        $this->verifyOfficer($officer, $event);

        Ticket::find($registration['ticket']['id'])->update(['status' => TicketStatus::VOID]);

        $this->actingAs($officer)
            ->postJson('/api/v1/check-in/validate', [
                'token' => $token,
                'event_id' => $event->id,
            ])
            ->assertStatus(409);

        $this->assertSame(0, Attendance::count());
    }

    public function test_student_cannot_use_check_in_endpoint(): void
    {
        $student = $this->userWithRole(UserRole::STUDENT);
        [$event, , $token] = $this->issueFreeTicket($student);

        $this->actingAs($student)
            ->postJson('/api/v1/check-in/validate', [
                'token' => $token,
                'event_id' => $event->id,
            ])
            ->assertForbidden();
    }

    public function test_guest_cannot_use_check_in_endpoint(): void
    {
        $student = $this->userWithRole(UserRole::STUDENT);
        [, , $token] = $this->issueFreeTicket($student);

        Auth::forgetGuards();

        $this->postJson('/api/v1/check-in/validate', ['token' => $token])
            ->assertUnauthorized();
    }

    public function test_check_in_event_list_only_contains_events_assigned_to_the_active_officer(): void
    {
        $officer = $this->userWithRole(UserRole::CHECK_IN_OFFICER);
        $assignedEvent = $this->freeEvent();
        $unassignedEvent = $this->freeEvent([
            'organization_id' => $assignedEvent->organization_id,
        ]);
        $otherOrganizationEvent = $this->freeEvent();
        $this->verifyOfficer($officer, $assignedEvent);
        $this->createAcceptedStaffAssignment($officer, $otherOrganizationEvent);

        $this->actingAs($officer)
            ->getJson('/api/v1/check-in/events')
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_assigned_staff_can_check_in_for_inactive_and_suspended_organizations(): void
    {
        $admin = $this->userWithRole(UserRole::SUPER_ADMIN);

        foreach ([Organization::STATUS_INACTIVE, Organization::STATUS_SUSPENDED] as $status) {
            $student = $this->userWithRole(UserRole::STUDENT);
            $officer = $this->userWithRole(UserRole::CHECK_IN_OFFICER);
            $event = $this->freeEvent();
            [, , $token] = $this->issueFreeTicket($student, $event);
            $this->verifyOfficer($officer, $event);

            $this->actingAs($admin)
                ->patchJson("/api/v1/organizations/{$event->organization_id}/status", [
                    'status' => $status,
                    'reason' => 'Event lama tetap menjalankan check-in.',
                ])
                ->assertOk();

            $this->actingAs($officer)
                ->getJson('/api/v1/check-in/events')
                ->assertOk()
                ->assertJsonFragment(['id' => $event->id]);

            $this->actingAs($officer)
                ->postJson('/api/v1/check-in/validate', [
                    'token' => $token,
                    'event_id' => $event->id,
                ])
                ->assertOk()
                ->assertJsonPath('valid', true);
        }
    }

    public function test_admin_roles_cannot_access_check_in_even_with_an_officer_assignment(): void
    {
        $student = $this->userWithRole(UserRole::STUDENT);

        foreach ([UserRole::SUPER_ADMIN, UserRole::ORGANIZATION_ADMIN] as $adminRole) {
            $event = $this->freeEvent();
            [, , $token] = $this->issueFreeTicket($student, $event);
            $admin = $this->userWithRole($adminRole);
            UserRoleAssignment::create([
                'user_id' => $admin->id,
                'role' => UserRole::CHECK_IN_OFFICER->value,
            ]);

            $this->actingAs($admin)
                ->getJson('/api/v1/check-in/events')
                ->assertOk()
                ->assertJsonCount(0, 'data');

            $this->actingAs($admin)
                ->postJson('/api/v1/check-in/validate', [
                    'token' => $token,
                    'event_id' => $event->id,
                ])
                ->assertForbidden();

            $this->actingAs($admin)
                ->postJson('/api/v1/tickets/validate', [
                    'token' => $token,
                    'event_id' => $event->id,
                ])
                ->assertForbidden();
        }

        $this->assertSame(0, Attendance::count());
    }

    public function test_check_in_is_rejected_outside_event_window(): void
    {
        $student = $this->userWithRole(UserRole::STUDENT);
        $officer = $this->userWithRole(UserRole::CHECK_IN_OFFICER);
        $event = $this->freeEvent([
            'event_start' => now()->subDays(2),
            'event_end' => now()->subDay(),
        ]);
        [, , $token] = $this->issueFreeTicket($student, $event);
        $this->verifyOfficer($officer, $event);

        $this->actingAs($officer)
            ->postJson('/api/v1/check-in/validate', [
                'token' => $token,
                'event_id' => $event->id,
            ])
            ->assertStatus(409)
            ->assertJsonPath('message', 'Check-in hanya tersedia selama event berlangsung.');

        $this->assertSame(0, Attendance::count());
    }

    public function test_unverified_officer_cannot_check_in_even_if_assigned(): void
    {
        $student = $this->userWithRole(UserRole::STUDENT);
        $officer = $this->userWithRole(UserRole::CHECK_IN_OFFICER);
        [$event, , $token] = $this->issueFreeTicket($student);

        $this->actingAs($officer)
            ->postJson('/api/v1/check-in/validate', [
                'token' => $token,
                'event_id' => $event->id,
            ])
            ->assertForbidden();

        $this->assertSame(0, Attendance::count());
    }

    public function test_paid_ticket_requires_confirmed_payment_before_check_in(): void
    {
        $student = $this->userWithRole(UserRole::STUDENT);
        $officer = $this->userWithRole(UserRole::CHECK_IN_OFFICER);
        $event = $this->freeEvent(['ticket_price' => 5000]);
        $registration = Registration::factory()->create([
            'user_id' => $student->id,
            'event_id' => $event->id,
            'status' => RegistrationStatus::CONFIRMED,
            'expires_at' => null,
        ]);
        Payment::create([
            'registration_id' => $registration->id,
            'amount' => 5000,
            'status' => PaymentStatus::PENDING,
        ]);
        [, $token] = app(TicketService::class)->issue($registration);
        $this->verifyOfficer($officer, $event);

        $this->actingAs($officer)
            ->postJson('/api/v1/check-in/validate', [
                'token' => $token,
                'event_id' => $event->id,
            ])
            ->assertStatus(409)
            ->assertJsonPath('message', 'Pembayaran tiket belum terkonfirmasi.');

        $this->assertSame(0, Attendance::count());
    }
}
