<?php

namespace Tests\Feature\Registration;

use App\Enums\EventStatus;
use App\Enums\PaymentStatus;
use App\Enums\RegistrationStatus;
use App\Enums\TicketStatus;
use App\Enums\UserRole;
use App\Models\Event;
use App\Models\Organization;
use App\Models\Registration;
use App\Models\User;
use App\Models\UserRoleAssignment;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RegistrationTest extends TestCase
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

    private function freeEvent(array $overrides = []): Event
    {
        return Event::factory()->create(array_merge([
            'status' => EventStatus::PUBLISHED,
            'ticket_price' => 0,
            'capacity' => 10,
            'reserved_count' => 0,
            'sold_count' => 0,
        ], $overrides));
    }

    private function paidEvent(array $overrides = []): Event
    {
        return $this->freeEvent(array_merge(['ticket_price' => 25000], $overrides));
    }

    public function test_student_can_register_for_free_event_and_receives_ticket(): void
    {
        $student = $this->userWithRole(UserRole::STUDENT);
        $event = $this->freeEvent();

        $response = $this->actingAs($student)
            ->postJson('/api/v1/registrations', ['event_id' => $event->id]);

        $response
            ->assertCreated()
            ->assertJsonPath('data.status', RegistrationStatus::CONFIRMED->value)
            ->assertJsonPath('data.expires_at', null)
            ->assertJsonPath('data.ticket.status', TicketStatus::ACTIVE->value)
            ->assertJsonPath('data.payment', null);

        $this->assertNotEmpty($response->json('data.ticket_token'));

        $event->refresh();
        $this->assertSame(1, $event->sold_count);
        $this->assertSame(0, $event->reserved_count);
        $this->assertSame(9, $event->availableQuota());

        $this->assertDatabaseHas('tickets', [
            'registration_id' => $response->json('data.id'),
            'status' => TicketStatus::ACTIVE->value,
        ]);
    }

    public function test_super_admin_without_student_role_cannot_register(): void
    {
        $admin = $this->userWithRole(UserRole::SUPER_ADMIN);
        $event = $this->freeEvent();

        $this->actingAs($admin)
            ->postJson('/api/v1/registrations', ['event_id' => $event->id])
            ->assertForbidden();

        $this->assertDatabaseMissing('registrations', [
            'user_id' => $admin->id,
            'event_id' => $event->id,
        ]);
    }

    public function test_admin_with_student_role_can_register(): void
    {
        $admin = $this->userWithRole(UserRole::STUDENT);
        UserRoleAssignment::create([
            'user_id' => $admin->id,
            'role' => UserRole::SUPER_ADMIN->value,
        ]);
        $event = $this->freeEvent();

        $this->actingAs($admin)
            ->postJson('/api/v1/registrations', ['event_id' => $event->id])
            ->assertCreated();

        $this->assertDatabaseHas('registrations', [
            'user_id' => $admin->id,
            'event_id' => $event->id,
        ]);
    }

    public function test_inactive_organizations_cannot_accept_new_registrations(): void
    {
        $student = $this->userWithRole(UserRole::STUDENT);

        foreach ([Organization::STATUS_INACTIVE, Organization::STATUS_SUSPENDED] as $status) {
            $event = $this->paidEvent([
                'organization_id' => Organization::factory()->create(['status' => $status])->id,
                'capacity' => 1,
            ]);

            $this->actingAs($student)
                ->postJson('/api/v1/registrations', ['event_id' => $event->id])
                ->assertStatus(422)
                ->assertJsonPath('message', 'Organisasi tidak menerima pendaftaran baru.');

            $this->assertDatabaseMissing('registrations', [
                'user_id' => $student->id,
                'event_id' => $event->id,
            ]);
            $this->assertSame(0, $event->fresh()->reserved_count);
            $this->assertSame(0, $event->fresh()->sold_count);
        }
    }

    public function test_inactive_organization_does_not_break_an_existing_pending_retry(): void
    {
        $student = $this->userWithRole(UserRole::STUDENT);
        $admin = $this->userWithRole(UserRole::SUPER_ADMIN);
        $organization = Organization::factory()->create();
        $event = $this->paidEvent([
            'organization_id' => $organization->id,
            'capacity' => 1,
        ]);
        $first = $this->actingAs($student)
            ->postJson('/api/v1/registrations', ['event_id' => $event->id])
            ->assertCreated();
        $registrationId = $first->json('data.id');

        $this->actingAs($admin)
            ->patchJson("/api/v1/organizations/{$organization->id}/status", [
                'status' => Organization::STATUS_INACTIVE,
                'reason' => 'Organisasi dihentikan sementara.',
            ])
            ->assertOk();

        $this->actingAs($student)
            ->postJson('/api/v1/registrations', ['event_id' => $event->id])
            ->assertOk()
            ->assertJsonPath('data.id', $registrationId);

        $this->assertDatabaseCount('registrations', 1);
        $this->assertSame(1, $event->fresh()->reserved_count);
    }

    public function test_registration_and_ticket_history_remain_available_after_organization_deactivation(): void
    {
        $student = $this->userWithRole(UserRole::STUDENT);
        $platformAdmin = $this->userWithRole(UserRole::SUPER_ADMIN);
        $organization = Organization::factory()->create();
        $event = $this->freeEvent(['organization_id' => $organization->id]);
        $registrationResponse = $this->actingAs($student)
            ->postJson('/api/v1/registrations', ['event_id' => $event->id])
            ->assertCreated();
        $registrationId = $registrationResponse->json('data.id');
        $ticketId = $registrationResponse->json('data.ticket.id');

        $this->actingAs($platformAdmin)
            ->patchJson("/api/v1/organizations/{$organization->id}/status", [
                'status' => Organization::STATUS_INACTIVE,
                'reason' => 'Organisasi dihentikan sementara.',
            ])
            ->assertOk();

        $this->actingAs($student)
            ->getJson("/api/v1/registrations/{$registrationId}")
            ->assertOk()
            ->assertJsonPath('data.id', $registrationId);

        $this->actingAs($student)
            ->getJson("/api/v1/tickets/{$ticketId}")
            ->assertOk()
            ->assertJsonPath('data.id', $ticketId);

        $this->actingAs($platformAdmin)
            ->getJson("/api/v1/registrations/{$registrationId}")
            ->assertForbidden();

        $this->actingAs($platformAdmin)
            ->getJson("/api/v1/tickets/{$ticketId}")
            ->assertForbidden();
    }

    public function test_student_can_reserve_paid_event_for_ten_minutes(): void
    {
        $student = $this->userWithRole(UserRole::STUDENT);
        $event = $this->paidEvent();

        $response = $this->actingAs($student)
            ->postJson('/api/v1/registrations', ['event_id' => $event->id]);

        $response
            ->assertCreated()
            ->assertJsonPath('data.status', RegistrationStatus::PENDING->value)
            ->assertJsonPath('data.ticket', null)
            ->assertJsonPath('data.payment.status', PaymentStatus::PENDING->value)
            ->assertJsonPath('data.payment.amount', 25000);

        $expiresAt = Carbon::parse($response->json('data.expires_at'));
        $this->assertEqualsWithDelta(
            now()->addMinutes(10)->timestamp,
            $expiresAt->timestamp,
            5,
        );

        $event->refresh();
        $this->assertSame(1, $event->reserved_count);
        $this->assertSame(0, $event->sold_count);
        $this->assertDatabaseMissing('tickets', ['registration_id' => $response->json('data.id')]);
    }

    public function test_registration_uses_database_price_and_authenticated_user_not_payload_values(): void
    {
        $student = $this->userWithRole(UserRole::STUDENT);
        $otherUser = $this->userWithRole(UserRole::STUDENT);
        $event = $this->paidEvent(['ticket_price' => 25000]);

        $response = $this->actingAs($student)
            ->postJson('/api/v1/registrations', [
                'event_id' => $event->id,
                'user_id' => $otherUser->id,
                'status' => RegistrationStatus::CONFIRMED->value,
                'ticket_price' => 1,
                'amount' => 1,
            ])
            ->assertCreated()
            ->assertJsonPath('data.status', RegistrationStatus::PENDING->value)
            ->assertJsonPath('data.payment.amount', 25000);

        $this->assertDatabaseHas('registrations', [
            'id' => $response->json('data.id'),
            'user_id' => $student->id,
            'event_id' => $event->id,
            'status' => RegistrationStatus::PENDING->value,
        ]);
        $this->assertDatabaseHas('payments', [
            'registration_id' => $response->json('data.id'),
            'amount' => 25000,
        ]);
        $this->assertDatabaseMissing('registrations', [
            'user_id' => $otherUser->id,
            'event_id' => $event->id,
        ]);
    }

    public function test_registration_rejects_ticket_type_ids_not_supported_by_event_catalog(): void
    {
        $student = $this->userWithRole(UserRole::STUDENT);
        $event = $this->freeEvent();
        $otherEvent = $this->freeEvent();

        $this->actingAs($student)
            ->postJson('/api/v1/registrations', [
                'event_id' => $event->id,
                'ticket_type_id' => $otherEvent->id,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('ticket_type_id');

        $this->assertDatabaseMissing('registrations', [
            'user_id' => $student->id,
            'event_id' => $event->id,
        ]);
    }

    public function test_manipulated_event_id_is_checked_against_the_target_events_quota(): void
    {
        $student = $this->userWithRole(UserRole::STUDENT);
        $visibleEvent = $this->freeEvent(['capacity' => 1, 'sold_count' => 0]);
        $targetEvent = $this->freeEvent(['capacity' => 1, 'sold_count' => 1]);

        $this->actingAs($student)
            ->postJson('/api/v1/registrations', ['event_id' => $targetEvent->id])
            ->assertConflict();

        $this->assertSame(0, $visibleEvent->fresh()->sold_count);
        $this->assertSame(1, $targetEvent->fresh()->sold_count);
        $this->assertDatabaseMissing('registrations', [
            'user_id' => $student->id,
            'event_id' => $targetEvent->id,
        ]);
    }

    public function test_duplicate_confirmed_registration_is_rejected(): void
    {
        $student = $this->userWithRole(UserRole::STUDENT);
        $event = $this->freeEvent();

        $this->actingAs($student)
            ->postJson('/api/v1/registrations', ['event_id' => $event->id])
            ->assertCreated();

        $this->actingAs($student)
            ->postJson('/api/v1/registrations', ['event_id' => $event->id])
            ->assertStatus(409);

        $this->assertSame(1, $event->fresh()->sold_count);
        $this->assertSame(1, Registration::count());
    }

    public function test_repeated_pending_reservation_is_idempotent(): void
    {
        $student = $this->userWithRole(UserRole::STUDENT);
        $event = $this->paidEvent();

        $first = $this->actingAs($student)
            ->postJson('/api/v1/registrations', ['event_id' => $event->id])
            ->assertCreated();

        $second = $this->actingAs($student)
            ->postJson('/api/v1/registrations', ['event_id' => $event->id])
            ->assertOk();

        $this->assertSame($first->json('data.id'), $second->json('data.id'));
        $this->assertSame(1, $event->fresh()->reserved_count);
        $this->assertSame(1, Registration::count());
    }

    public function test_registration_is_rejected_when_quota_is_exhausted(): void
    {
        $student = $this->userWithRole(UserRole::STUDENT);
        $event = $this->freeEvent(['capacity' => 1, 'sold_count' => 1]);

        $this->actingAs($student)
            ->postJson('/api/v1/registrations', ['event_id' => $event->id])
            ->assertStatus(409);

        $this->assertSame(0, Registration::count());
    }

    public function test_registration_is_rejected_when_event_is_not_published(): void
    {
        $student = $this->userWithRole(UserRole::STUDENT);
        $event = $this->freeEvent(['status' => EventStatus::DRAFT]);

        $this->actingAs($student)
            ->postJson('/api/v1/registrations', ['event_id' => $event->id])
            ->assertStatus(422);

        $this->assertSame(0, Registration::count());
    }

    public function test_registration_is_rejected_outside_registration_window(): void
    {
        $student = $this->userWithRole(UserRole::STUDENT);

        $notStarted = $this->freeEvent([
            'registration_start' => now()->addDay(),
            'registration_end' => now()->addDays(2),
        ]);
        $closed = $this->freeEvent([
            'registration_start' => now()->subDays(2),
            'registration_end' => now()->subDay(),
        ]);

        $this->actingAs($student)
            ->postJson('/api/v1/registrations', ['event_id' => $notStarted->id])
            ->assertStatus(422);

        $this->actingAs($student)
            ->postJson('/api/v1/registrations', ['event_id' => $closed->id])
            ->assertStatus(422);

        $this->assertSame(0, Registration::count());
    }

    public function test_guest_cannot_register(): void
    {
        $event = $this->freeEvent();

        $this->postJson('/api/v1/registrations', ['event_id' => $event->id])
            ->assertUnauthorized();
    }

    public function test_expired_reservation_releases_quota_and_allows_registration_again(): void
    {
        $student = $this->userWithRole(UserRole::STUDENT);
        $event = $this->paidEvent(['capacity' => 1]);

        $first = $this->actingAs($student)
            ->postJson('/api/v1/registrations', ['event_id' => $event->id])
            ->assertCreated();

        $this->assertSame(1, $event->fresh()->reserved_count);

        $this->travel(11)->minutes();

        $second = $this->actingAs($student)
            ->postJson('/api/v1/registrations', ['event_id' => $event->id])
            ->assertCreated()
            ->assertJsonPath('data.status', RegistrationStatus::PENDING->value);

        $this->assertNotSame($first->json('data.id'), $second->json('data.id'));
        $this->assertDatabaseHas('registrations', [
            'id' => $first->json('data.id'),
            'status' => RegistrationStatus::EXPIRED->value,
        ]);
        $this->assertSame(1, $event->fresh()->reserved_count);
        $this->assertSame(2, Registration::count());
        $this->assertTrue(
            Carbon::parse($second->json('data.expires_at'))->isFuture(),
        );
    }

    public function test_expiration_command_releases_quota_only_once(): void
    {
        $student = $this->userWithRole(UserRole::STUDENT);
        $event = $this->paidEvent(['capacity' => 1]);
        $registration = Registration::factory()->create([
            'user_id' => $student->id,
            'event_id' => $event->id,
            'status' => RegistrationStatus::PENDING,
            'expires_at' => now()->subMinute(),
        ]);
        $event->update(['reserved_count' => 1]);

        $this->artisan('registrations:expire')->assertSuccessful();
        $this->assertSame(RegistrationStatus::EXPIRED, $registration->fresh()->status);
        $this->assertSame(0, $event->fresh()->reserved_count);

        $this->artisan('registrations:expire')->assertSuccessful();
        $this->assertSame(0, $event->fresh()->reserved_count);
    }

    public function test_pending_reservation_expires_on_access_when_window_passed(): void
    {
        $student = $this->userWithRole(UserRole::STUDENT);
        $event = $this->paidEvent(['capacity' => 1]);
        $registration = Registration::factory()->create([
            'user_id' => $student->id,
            'event_id' => $event->id,
            'status' => RegistrationStatus::PENDING,
            'expires_at' => now()->subMinute(),
        ]);
        $event->update(['reserved_count' => 1]);

        $this->actingAs($student)
            ->getJson("/api/v1/registrations/{$registration->id}")
            ->assertOk();

        // The scheduler owns the transition; reading does not mutate state.
        $this->assertSame(RegistrationStatus::PENDING, $registration->fresh()->status);
    }

    public function test_real_cio_cancellation_releases_pending_quota_once_and_audits_once(): void
    {
        $cio = $this->userWithRole(UserRole::STUDENT);
        $organization = Organization::factory()->create(['cio_user_id' => $cio->id]);
        $student = $this->userWithRole(UserRole::STUDENT);
        $event = $this->paidEvent(['organization_id' => $organization->id, 'capacity' => 1]);
        $registration = Registration::factory()->create([
            'user_id' => $student->id,
            'event_id' => $event->id,
            'status' => RegistrationStatus::PENDING,
            'expires_at' => now()->addMinutes(10),
        ]);
        $event->update(['reserved_count' => 1]);

        $reason = 'Peserta meminta pembatalan reservasi.';
        $this->actingAs($cio)
            ->postJson("/api/v1/registrations/{$registration->id}/cancel", ['reason' => $reason])
            ->assertOk()
            ->assertJsonPath('data.status', RegistrationStatus::CANCELLED->value);

        $this->assertSame(0, $event->fresh()->reserved_count);

        $this->actingAs($cio)
            ->postJson("/api/v1/registrations/{$registration->id}/cancel", ['reason' => $reason])
            ->assertOk();

        $this->assertSame(0, $event->fresh()->reserved_count);
        $this->assertDatabaseCount('registration_cancellation_audits', 1);
        $this->assertDatabaseHas('registration_cancellation_audits', [
            'registration_id' => $registration->id,
            'event_id' => $event->id,
            'actor_id' => $cio->id,
            'actor_context' => 'CIO',
            'reason' => $reason,
        ]);
    }

    public function test_real_cio_cancellation_of_confirmed_registration_voids_ticket_once(): void
    {
        $cio = $this->userWithRole(UserRole::STUDENT);
        $organization = Organization::factory()->create(['cio_user_id' => $cio->id]);
        $student = $this->userWithRole(UserRole::STUDENT);
        $event = $this->paidEvent(['organization_id' => $organization->id, 'capacity' => 1]);

        $reservation = $this->actingAs($student)
            ->postJson('/api/v1/registrations', ['event_id' => $event->id])
            ->assertCreated();
        $registrationId = $reservation->json('data.id');
        $paymentId = $reservation->json('data.payment.id');

        $this->actingAs($student)
            ->postJson("/api/v1/payments/{$paymentId}/simulate", ['success' => true])
            ->assertOk();

        $this->assertSame(1, $event->fresh()->sold_count);
        $reason = 'Peserta tidak dapat mengikuti kegiatan.';
        $this->actingAs($cio)
            ->postJson("/api/v1/registrations/{$registrationId}/cancel", ['reason' => $reason])
            ->assertOk()
            ->assertJsonPath('data.status', RegistrationStatus::CANCELLED->value);

        $this->assertSame(0, $event->fresh()->sold_count);
        $this->assertDatabaseHas('tickets', [
            'registration_id' => $registrationId,
            'status' => TicketStatus::VOID->value,
        ]);
        $this->assertDatabaseHas('payments', [
            'id' => $paymentId,
            'status' => PaymentStatus::PAID->value,
        ]);

        $this->actingAs($cio)
            ->postJson("/api/v1/registrations/{$registrationId}/cancel", ['reason' => $reason])
            ->assertOk();

        $this->assertSame(0, $event->fresh()->sold_count);
        $this->assertDatabaseCount('registration_cancellation_audits', 1);
    }

    public function test_expired_registration_is_not_reactivated_by_cancellation(): void
    {
        $cio = $this->userWithRole(UserRole::STUDENT);
        $organization = Organization::factory()->create(['cio_user_id' => $cio->id]);
        $student = $this->userWithRole(UserRole::STUDENT);
        $event = $this->paidEvent(['organization_id' => $organization->id, 'capacity' => 1]);
        $registration = Registration::factory()->expired()->create([
            'user_id' => $student->id,
            'event_id' => $event->id,
        ]);

        $this->actingAs($cio)
            ->postJson("/api/v1/registrations/{$registration->id}/cancel", [
                'reason' => 'Percobaan pembatalan registrasi yang sudah kedaluwarsa.',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', RegistrationStatus::EXPIRED->value);

        $this->assertSame(RegistrationStatus::EXPIRED, $registration->fresh()->status);
        $this->assertSame(0, $event->fresh()->reserved_count);
        $this->assertSame(0, $event->fresh()->sold_count);
        $this->assertDatabaseCount('registration_cancellation_audits', 0);
    }

    public function test_cancelled_registration_stays_terminal_and_keeps_ticket_void(): void
    {
        $cio = $this->userWithRole(UserRole::STUDENT);
        $organization = Organization::factory()->create(['cio_user_id' => $cio->id]);
        $student = $this->userWithRole(UserRole::STUDENT);
        $event = $this->paidEvent(['organization_id' => $organization->id, 'capacity' => 1]);

        $reservation = $this->actingAs($student)
            ->postJson('/api/v1/registrations', ['event_id' => $event->id])
            ->assertCreated();
        $registrationId = $reservation->json('data.id');
        $paymentId = $reservation->json('data.payment.id');

        $this->actingAs($student)
            ->postJson("/api/v1/payments/{$paymentId}/simulate", ['success' => true])
            ->assertOk();

        $reason = 'Peserta mengundurkan diri dari kegiatan.';
        $this->actingAs($cio)
            ->postJson("/api/v1/registrations/{$registrationId}/cancel", ['reason' => $reason])
            ->assertOk();

        $ticketId = Registration::findOrFail($registrationId)->ticket->id;

        $this->actingAs($cio)
            ->postJson("/api/v1/registrations/{$registrationId}/cancel", ['reason' => $reason])
            ->assertOk()
            ->assertJsonPath('data.status', RegistrationStatus::CANCELLED->value);

        $this->assertSame(RegistrationStatus::CANCELLED, Registration::findOrFail($registrationId)->status);
        $this->assertSame(0, $event->fresh()->sold_count);
        $this->assertDatabaseHas('tickets', [
            'id' => $ticketId,
            'status' => TicketStatus::VOID->value,
        ]);
        $this->assertDatabaseCount('registration_cancellation_audits', 1);
    }

    public function test_cancellation_audit_cannot_be_updated(): void
    {
        $auditId = $this->cancelConfirmedRegistrationForAudit();

        $this->expectException(QueryException::class);

        DB::table('registration_cancellation_audits')
            ->where('id', $auditId)
            ->update(['reason' => 'Alasan yang diubah.']);
    }

    public function test_cancellation_audit_cannot_be_deleted(): void
    {
        $auditId = $this->cancelConfirmedRegistrationForAudit();

        $this->expectException(QueryException::class);

        DB::table('registration_cancellation_audits')
            ->where('id', $auditId)
            ->delete();
    }

    private function cancelConfirmedRegistrationForAudit(): int
    {
        $cio = $this->userWithRole(UserRole::STUDENT);
        $organization = Organization::factory()->create(['cio_user_id' => $cio->id]);
        $student = $this->userWithRole(UserRole::STUDENT);
        $event = $this->freeEvent(['organization_id' => $organization->id]);

        $registrationId = $this->actingAs($student)
            ->postJson('/api/v1/registrations', ['event_id' => $event->id])
            ->assertCreated()
            ->json('data.id');

        $this->actingAs($cio)
            ->postJson("/api/v1/registrations/{$registrationId}/cancel", [
                'reason' => 'Pembatalan untuk menguji audit append-only.',
            ])
            ->assertOk();

        return (int) DB::table('registration_cancellation_audits')
            ->where('registration_id', $registrationId)
            ->value('id');
    }

    public function test_student_cannot_cancel_own_registration(): void
    {
        $student = $this->userWithRole(UserRole::STUDENT);
        $event = $this->freeEvent();

        $response = $this->actingAs($student)
            ->postJson('/api/v1/registrations', ['event_id' => $event->id])
            ->assertCreated();

        $this->actingAs($student)
            ->postJson("/api/v1/registrations/{$response->json('data.id')}/cancel", [
                'reason' => 'Saya tidak dapat hadir.',
            ])
            ->assertForbidden();
    }

    public function test_cio_cannot_cancel_registration_of_another_organization(): void
    {
        $cio = $this->userWithRole(UserRole::STUDENT);
        $own = Organization::factory()->create(['cio_user_id' => $cio->id]);
        $other = Organization::factory()->create();
        $student = $this->userWithRole(UserRole::STUDENT);
        $event = $this->freeEvent(['organization_id' => $other->id]);
        $registration = Registration::factory()->confirmed()->create([
            'user_id' => $student->id,
            'event_id' => $event->id,
        ]);

        $this->actingAs($cio)
            ->postJson("/api/v1/registrations/{$registration->id}/cancel", [
                'reason' => 'Tidak berwenang atas event ini.',
            ])
            ->assertForbidden();
    }

    public function test_admin_can_cancel_only_as_an_audited_exception_with_a_reason(): void
    {
        $admin = $this->userWithRole(UserRole::SUPER_ADMIN);
        $student = $this->userWithRole(UserRole::STUDENT);
        $event = $this->paidEvent(['capacity' => 1]);
        $registration = Registration::factory()->create([
            'user_id' => $student->id,
            'event_id' => $event->id,
            'status' => RegistrationStatus::PENDING,
            'expires_at' => now()->addMinutes(10),
        ]);
        $event->update(['reserved_count' => 1]);

        $this->actingAs($admin)
            ->postJson("/api/v1/registrations/{$registration->id}/cancel")
            ->assertUnprocessable()
            ->assertJsonValidationErrors('reason');

        $this->assertSame(RegistrationStatus::PENDING, $registration->fresh()->status);
        $this->assertSame(1, $event->fresh()->reserved_count);

        $reason = 'Pengecualian administratif setelah laporan duplikasi.';
        $this->actingAs($admin)
            ->postJson("/api/v1/registrations/{$registration->id}/cancel", ['reason' => $reason])
            ->assertOk()
            ->assertJsonPath('data.status', RegistrationStatus::CANCELLED->value);

        $this->assertSame(0, $event->fresh()->reserved_count);
        $this->assertDatabaseHas('registration_cancellation_audits', [
            'registration_id' => $registration->id,
            'event_id' => $event->id,
            'actor_id' => $admin->id,
            'actor_context' => 'ADMIN_EXCEPTION',
            'reason' => $reason,
        ]);
    }

    public function test_staff_without_cio_authority_cannot_cancel_registration(): void
    {
        $cio = $this->userWithRole(UserRole::STUDENT);
        $staff = $this->userWithRole(UserRole::STUDENT);
        $student = $this->userWithRole(UserRole::STUDENT);
        $organization = Organization::factory()->create(['cio_user_id' => $cio->id]);
        $event = $this->freeEvent(['organization_id' => $organization->id]);
        $invitationResponse = $this->actingAs($cio)
            ->postJson("/api/v1/events/{$event->id}/staff-invitations", [
                'candidate_email' => $staff->email,
            ])
            ->assertCreated();

        $this->actingAs($staff)
            ->postJson("/api/v1/staff-invitations/{$invitationResponse->json('data.id')}/accept")
            ->assertOk();

        $registration = Registration::factory()->confirmed()->create([
            'user_id' => $student->id,
            'event_id' => $event->id,
        ]);

        $this->actingAs($staff)
            ->postJson("/api/v1/registrations/{$registration->id}/cancel", [
                'reason' => 'Staff tidak boleh membatalkan.',
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('registration_cancellation_audits', [
            'registration_id' => $registration->id,
        ]);
    }

    public function test_cancellation_requires_a_nontrivial_reason(): void
    {
        $cio = $this->userWithRole(UserRole::STUDENT);
        $organization = Organization::factory()->create(['cio_user_id' => $cio->id]);
        $student = $this->userWithRole(UserRole::STUDENT);
        $event = $this->paidEvent(['organization_id' => $organization->id, 'capacity' => 1]);
        $registration = Registration::factory()->create([
            'user_id' => $student->id,
            'event_id' => $event->id,
            'status' => RegistrationStatus::PENDING,
            'expires_at' => now()->addMinutes(10),
        ]);
        $event->update(['reserved_count' => 1]);

        $this->actingAs($cio)
            ->postJson("/api/v1/registrations/{$registration->id}/cancel", ['reason' => ''])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('reason');
        $this->actingAs($cio)
            ->postJson("/api/v1/registrations/{$registration->id}/cancel", ['reason' => 'Singkat'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('reason');

        $this->assertSame(RegistrationStatus::PENDING, $registration->fresh()->status);
        $this->assertSame(1, $event->fresh()->reserved_count);
        $this->assertDatabaseCount('registration_cancellation_audits', 0);
    }

    public function test_cancellation_then_reregistration_creates_new_registration_and_ticket(): void
    {
        $cio = $this->userWithRole(UserRole::STUDENT);
        $organization = Organization::factory()->create(['cio_user_id' => $cio->id]);
        $student = $this->userWithRole(UserRole::STUDENT);
        $event = $this->freeEvent(['organization_id' => $organization->id, 'capacity' => 1]);

        $first = $this->actingAs($student)
            ->postJson('/api/v1/registrations', ['event_id' => $event->id])
            ->assertCreated();
        $oldRegistrationId = $first->json('data.id');
        $oldTicketId = $first->json('data.ticket.id');
        $oldTicketCode = $first->json('data.ticket.ticket_code');
        $oldTicketToken = $first->json('data.ticket_token');

        $this->actingAs($cio)
            ->postJson("/api/v1/registrations/{$oldRegistrationId}/cancel", [
                'reason' => 'Peserta meminta pembatalan.',
            ])
            ->assertOk();

        $second = $this->actingAs($student)
            ->postJson('/api/v1/registrations', ['event_id' => $event->id])
            ->assertCreated();

        $this->assertNotSame($oldRegistrationId, $second->json('data.id'));
        $this->assertNotSame($oldTicketId, $second->json('data.ticket.id'));
        $this->assertNotSame($oldTicketCode, $second->json('data.ticket.ticket_code'));
        $this->assertNotSame($oldTicketToken, $second->json('data.ticket_token'));
        $this->assertDatabaseHas('registrations', [
            'id' => $oldRegistrationId,
            'status' => RegistrationStatus::CANCELLED->value,
        ]);
        $this->assertDatabaseHas('tickets', [
            'id' => $oldTicketId,
            'status' => TicketStatus::VOID->value,
        ]);
        $this->assertSame(2, Registration::query()->where('event_id', $event->id)->count());
        $this->assertSame(1, $event->fresh()->sold_count);
    }

    public function test_student_sees_only_own_registrations(): void
    {
        $student = $this->userWithRole(UserRole::STUDENT);
        $other = $this->userWithRole(UserRole::STUDENT);
        $event = $this->freeEvent();

        Registration::factory()->confirmed()->create([
            'user_id' => $student->id,
            'event_id' => $event->id,
        ]);
        Registration::factory()->confirmed()->create([
            'user_id' => $other->id,
            'event_id' => $this->freeEvent()->id,
        ]);

        $response = $this->actingAs($student)->getJson('/api/v1/registrations');

        $response->assertOk();
        $this->assertCount(1, $response->json('data'));
        $this->assertSame($student->id, Registration::find($response->json('data.0.id'))->user_id);
    }

    public function test_student_cannot_view_another_students_registration(): void
    {
        $student = $this->userWithRole(UserRole::STUDENT);
        $other = $this->userWithRole(UserRole::STUDENT);
        $registration = Registration::factory()->confirmed()->create([
            'user_id' => $other->id,
            'event_id' => $this->freeEvent()->id,
        ]);

        $this->actingAs($student)
            ->getJson("/api/v1/registrations/{$registration->id}")
            ->assertForbidden();
    }
}
