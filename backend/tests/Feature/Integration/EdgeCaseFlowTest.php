<?php

namespace Tests\Feature\Integration;

use App\Enums\EventStatus;
use App\Enums\PaymentStatus;
use App\Enums\RegistrationStatus;
use App\Enums\TicketStatus;
use App\Enums\UserRole;
use App\Models\Event;
use App\Models\Organization;
use App\Models\Registration;
use App\Models\Ticket;
use App\Models\User;
use App\Models\UserRoleAssignment;
use App\Services\EventService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\Feature\Staff\CreatesStaffAssignments;
use Tests\TestCase;

/**
 * Cross-flow edge cases around administrative cancellation, re-registration,
 * and event availability transitions.
 */
class EdgeCaseFlowTest extends TestCase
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
        $cio = $this->userWithRole(UserRole::STUDENT);
        $organization = Organization::factory()->create(['cio_user_id' => $cio->id]);
        $student = $this->userWithRole(UserRole::STUDENT);
        $event = $this->event(['organization_id' => $organization->id]);

        $first = $this->actingAs($student)
            ->postJson('/api/v1/registrations', ['event_id' => $event->id])
            ->assertCreated();

        $registrationId = $first->json('data.id');
        $ticketId = $first->json('data.ticket.id');
        $firstToken = $first->json('data.ticket_token');

        $this->actingAs($cio)
            ->postJson("/api/v1/registrations/{$registrationId}/cancel", [
                'reason' => 'Peserta membatalkan pendaftaran untuk menguji pendaftaran ulang.',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', RegistrationStatus::CANCELLED->value);

        $this->assertSame(TicketStatus::VOID, Ticket::findOrFail($ticketId)->status);
        $this->assertSame(0, $event->fresh()->sold_count);
        $this->assertSame(0, $event->fresh()->reserved_count);

        $second = $this->actingAs($student)
            ->postJson('/api/v1/registrations', ['event_id' => $event->id]);

        $second
            ->assertCreated()
            ->assertJsonPath('data.status', RegistrationStatus::CONFIRMED->value)
            ->assertJsonPath('data.ticket.status', TicketStatus::ACTIVE->value);

        $this->assertNotSame($registrationId, $second->json('data.id'));
        $this->assertNotSame($ticketId, $second->json('data.ticket.id'));
        $this->assertNotEmpty($second->json('data.ticket_token'));
        $this->assertNotSame($firstToken, $second->json('data.ticket_token'));

        $this->assertDatabaseHas('registrations', [
            'id' => $registrationId,
            'status' => RegistrationStatus::CANCELLED->value,
        ]);
        $this->assertDatabaseHas('tickets', [
            'id' => $ticketId,
            'status' => TicketStatus::VOID->value,
        ]);

        $event->refresh();
        $this->assertSame(1, $event->sold_count);
        $this->assertSame(2, Registration::query()->where('event_id', $event->id)->count());
        $this->assertLessThanOrEqual(
            $event->capacity,
            $event->reserved_count + $event->sold_count,
        );
    }

    public function test_cancelled_paid_reservation_can_be_reserved_and_paid_again(): void
    {
        $cio = $this->userWithRole(UserRole::STUDENT);
        $organization = Organization::factory()->create(['cio_user_id' => $cio->id]);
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

        $this->actingAs($cio)
            ->postJson("/api/v1/registrations/{$registrationId}/cancel", [
                'reason' => 'Peserta membatalkan reservasi berbayar.',
            ])
            ->assertOk();

        $this->assertSame(0, $event->fresh()->reserved_count);
        $this->assertSame(0, $event->fresh()->sold_count);
        $this->assertDatabaseHas('payments', [
            'id' => $paymentId,
            'status' => PaymentStatus::PENDING->value,
        ]);

        $second = $this->actingAs($student)
            ->postJson('/api/v1/registrations', ['event_id' => $event->id])
            ->assertCreated()
            ->assertJsonPath('data.status', RegistrationStatus::PENDING->value)
            ->assertJsonPath('data.payment.status', PaymentStatus::PENDING->value);

        $newRegistrationId = $second->json('data.id');
        $newPaymentId = $second->json('data.payment.id');

        $this->assertNotSame($registrationId, $newRegistrationId);
        $this->assertNotSame($paymentId, $newPaymentId);
        $this->assertSame(1, $event->fresh()->reserved_count);
        $this->assertSame(0, $event->fresh()->sold_count);
        $this->assertTrue($second->json('data.expires_at') !== null);

        $this->actingAs($student)
            ->postJson("/api/v1/payments/{$newPaymentId}/simulate", ['success' => true])
            ->assertOk()
            ->assertJsonPath('data.status', PaymentStatus::PAID->value)
            ->assertJsonPath('data.registration.status', RegistrationStatus::CONFIRMED->value)
            ->assertJsonPath('data.registration.ticket.status', TicketStatus::ACTIVE->value);

        $event->refresh();
        $this->assertSame(0, $event->reserved_count);
        $this->assertSame(1, $event->sold_count);
        $this->assertSame(2, Registration::query()->where('event_id', $event->id)->count());
        $this->assertSame(1, Ticket::query()
            ->where('registration_id', $newRegistrationId)
            ->count());
    }

    public function test_cancelled_ticket_never_checks_in_after_being_voided(): void
    {
        $cio = $this->userWithRole(UserRole::STUDENT);
        $organization = Organization::factory()->create(['cio_user_id' => $cio->id]);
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

        $this->actingAs($cio)
            ->postJson("/api/v1/registrations/{$response->json('data.id')}/cancel", [
                'reason' => 'Peserta membatalkan kehadiran sebelum check-in.',
            ])
            ->assertOk();

        $officer = User::factory()->create();
        $this->createAcceptedStaffAssignment($officer, $event);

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

        app(EventService::class)->updateStatus($event, EventStatus::CANCELLED, User::factory()->create());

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

        $actor = User::factory()->create();
        app(EventService::class)->updateStatus($event, EventStatus::CLOSED, $actor);

        $this->expectException(ValidationException::class);

        app(EventService::class)->updateStatus($event->fresh(), EventStatus::PUBLISHED, $actor);
    }
}
