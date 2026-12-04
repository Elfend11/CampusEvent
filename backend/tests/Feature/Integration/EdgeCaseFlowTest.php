<?php

namespace Tests\Feature\Integration;

use App\Enums\EventStatus;
use App\Enums\PaymentStatus;
use App\Enums\RegistrationStatus;
use App\Enums\TicketStatus;
use App\Enums\UserRole;
use App\Models\Event;
use App\Models\CheckInOfficerApplication;
use App\Models\Organization;
use App\Models\OrganizationCheckInOfficer;
use App\Models\OrganizationMember;
use App\Models\Registration;
use App\Models\Ticket;
use App\Models\User;
use App\Models\UserRoleAssignment;
use App\Services\EventService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/**
 * Cross-flow edge cases around administrative cancellation, re-registration,
 * and event availability transitions.
 */
class EdgeCaseFlowTest extends TestCase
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

    private function organizationAdminOf(Organization $organization): User
    {
        $user = $this->userWithRole(UserRole::ORGANIZATION_ADMIN);

        OrganizationMember::create([
            'organization_id' => $organization->id,
            'user_id' => $user->id,
            'role' => OrganizationMember::ROLE_ADMIN,
        ]);

        return $user;
    }

    private function event(array $overrides = []): Event
    {
        return Event::factory()->create(array_merge([
            'status' => EventStatus::PUBLISHED,
            'ticket_price' => 0,
            'capacity' => 10,
            'reserved_count' => 0,
            'sold_count' => 0,
        ], $overrides));
    }

    public function test_cancelled_free_registration_can_regenerate_an_active_ticket(): void
    {
        $organization = Organization::factory()->create();
        $admin = $this->organizationAdminOf($organization);
        $student = $this->userWithRole(UserRole::STUDENT);
        $event = $this->event(['organization_id' => $organization->id]);

        $first = $this->actingAs($student)
            ->postJson('/api/v1/registrations', ['event_id' => $event->id])
            ->assertCreated();

        $registrationId = $first->json('data.id');
        $ticketId = $first->json('data.ticket.id');
        $firstToken = $first->json('data.ticket_token');

        $this->actingAs($admin)
            ->postJson("/api/v1/registrations/{$registrationId}/cancel")
            ->assertOk()
            ->assertJsonPath('data.status', RegistrationStatus::CANCELLED->value);

        $this->assertSame(TicketStatus::VOID, Ticket::findOrFail($ticketId)->status);
        $this->assertSame(0, $event->fresh()->sold_count);
        $this->assertSame(0, $event->fresh()->reserved_count);

        $second = $this->actingAs($student)
            ->postJson('/api/v1/registrations', ['event_id' => $event->id]);

        $second
            ->assertOk()
            ->assertJsonPath('data.id', $registrationId)
            ->assertJsonPath('data.status', RegistrationStatus::CONFIRMED->value)
            ->assertJsonPath('data.ticket.status', TicketStatus::ACTIVE->value);

        $this->assertNotEmpty($second->json('data.ticket_token'));
        $this->assertNotSame($firstToken, $second->json('data.ticket_token'));
        $this->assertSame($ticketId, $second->json('data.ticket.id'));

        $event->refresh();
        $this->assertSame(1, $event->sold_count);
        $this->assertLessThanOrEqual(
            $event->capacity,
            $event->reserved_count + $event->sold_count,
        );
    }

    public function test_cancelled_paid_reservation_can_be_reserved_and_paid_again(): void
    {
        $organization = Organization::factory()->create();
        $admin = $this->organizationAdminOf($organization);
        $student = $this->userWithRole(UserRole::STUDENT);
        $event = $this->event([
            'organization_id' => $organization->id,
            'ticket_price' => 25000,
            'capacity' => 2,
        ]);

        $first = $this->actingAs($student)
            ->postJson('/api/v1/registrations', ['event_id' => $event->id])
            ->assertCreated();

        $registrationId = $first->json('data.id');
        $paymentId = $first->json('data.payment.id');

        $this->actingAs($admin)
            ->postJson("/api/v1/registrations/{$registrationId}/cancel")
            ->assertOk();

        $this->assertSame(0, $event->fresh()->reserved_count);
        $this->assertSame(0, $event->fresh()->sold_count);

        $second = $this->actingAs($student)
            ->postJson('/api/v1/registrations', ['event_id' => $event->id])
            ->assertOk()
            ->assertJsonPath('data.id', $registrationId)
            ->assertJsonPath('data.status', RegistrationStatus::PENDING->value)
            ->assertJsonPath('data.payment.id', $paymentId)
            ->assertJsonPath('data.payment.status', PaymentStatus::PENDING->value);

        $this->assertSame(1, $event->fresh()->reserved_count);
        $this->assertSame(0, $event->fresh()->sold_count);
        $this->assertTrue($second->json('data.expires_at') !== null);

        $this->actingAs($student)
            ->postJson("/api/v1/payments/{$paymentId}/simulate", ['success' => true])
            ->assertOk()
            ->assertJsonPath('data.status', PaymentStatus::PAID->value)
            ->assertJsonPath('data.registration.status', RegistrationStatus::CONFIRMED->value)
            ->assertJsonPath('data.registration.ticket.status', TicketStatus::ACTIVE->value);

        $event->refresh();
        $this->assertSame(0, $event->reserved_count);
        $this->assertSame(1, $event->sold_count);
        $this->assertSame(1, Ticket::query()
            ->where('registration_id', $registrationId)
            ->count());
    }

    public function test_cancelled_ticket_never_checks_in_after_being_voided(): void
    {
        $organization = Organization::factory()->create();
        $admin = $this->organizationAdminOf($organization);
        $student = $this->userWithRole(UserRole::STUDENT);
        $event = $this->event([
            'organization_id' => $organization->id,
            'event_start' => now()->subHour(),
            'event_end' => now()->addHours(2),
        ]);

        $response = $this->actingAs($student)
            ->postJson('/api/v1/registrations', ['event_id' => $event->id])
            ->assertCreated();

        $token = $response->json('data.ticket_token');

        $this->actingAs($admin)
            ->postJson("/api/v1/registrations/{$response->json('data.id')}/cancel")
            ->assertOk();

        $officer = $this->userWithRole(UserRole::CHECK_IN_OFFICER);
        $adminUser = User::factory()->create();
        $application = CheckInOfficerApplication::create([
            'organization_id' => $event->organization_id,
            'user_id' => $officer->id,
            'status' => 'APPROVED',
            'reviewed_by' => $adminUser->id,
            'reviewed_at' => now(),
        ]);
        OrganizationCheckInOfficer::create([
            'organization_id' => $event->organization_id,
            'user_id' => $officer->id,
            'application_id' => $application->id,
            'approved_by' => $adminUser->id,
            'approved_at' => now(),
        ]);
        $event->officers()->attach($officer->id);

        $this->actingAs($officer)
            ->postJson('/api/v1/check-in/validate', [
                'token' => $token,
                'event_id' => $event->id,
            ])
            ->assertStatus(409)
            ->assertJsonPath('message', 'Tiket tidak aktif.');

        $this->assertDatabaseCount('attendances', 0);
    }

    public function test_terminal_event_status_blocks_new_registration(): void
    {
        $student = $this->userWithRole(UserRole::STUDENT);
        $event = $this->event();

        app(EventService::class)->updateStatus($event, EventStatus::CANCELLED);

        $this->assertSame(EventStatus::CANCELLED, $event->fresh()->status);

        $this->actingAs($student)
            ->postJson('/api/v1/registrations', ['event_id' => $event->id])
            ->assertStatus(422);

        $this->assertSame(0, Registration::count());
        $this->assertSame(0, $event->fresh()->reserved_count);
        $this->assertSame(0, $event->fresh()->sold_count);
    }

    public function test_terminal_event_status_cannot_transition_again(): void
    {
        $event = $this->event(['status' => EventStatus::PUBLISHED]);

        app(EventService::class)->updateStatus($event, EventStatus::CLOSED);

        $this->expectException(ValidationException::class);

        app(EventService::class)->updateStatus($event->fresh(), EventStatus::PUBLISHED);
    }
}
