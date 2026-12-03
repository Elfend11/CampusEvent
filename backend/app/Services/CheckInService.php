<?php

namespace App\Services;

use App\Enums\CheckInOfficerApplicationStatus;
use App\Enums\EventStatus;
use App\Enums\PaymentStatus;
use App\Enums\RegistrationStatus;
use App\Enums\TicketStatus;
use App\Enums\UserRole;
use App\Models\Attendance;
use App\Models\Event;
use App\Models\Organization;
use App\Models\OrganizationCheckInOfficer;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CheckInService
{
    public function __construct(private readonly TicketService $tickets) {}

    /**
     * Validate a ticket token and record attendance exactly once.
     *
     * @return array{ticket: Ticket|null, error: string|null, status: int}
     */
    public function checkIn(User $officer, string $token, ?int $eventId = null): array
    {
        return DB::transaction(function () use ($officer, $token, $eventId) {
            /** @var Ticket|null $ticket */
            $ticket = Ticket::query()
                ->where('token_hash', $this->tickets->hashToken($token))
                ->lockForUpdate()
                ->first();

            if ($ticket === null) {
                return ['ticket' => null, 'error' => 'Tiket tidak ditemukan.', 'status' => 404];
            }

            $ticket->load([
                'registration.event.organization',
                'registration.user',
                'registration.payment',
                'attendance',
            ]);

            $error = $this->ticketError($officer, $ticket, $eventId, true);

            if ($error !== null) {
                return [
                    'ticket' => $error['status'] === 403 ? null : $ticket,
                    ...$error,
                ];
            }

            Attendance::create([
                'ticket_id' => $ticket->id,
                'officer_id' => $officer->id,
                'checked_in_at' => now(),
            ]);

            $ticket->update(['status' => TicketStatus::USED]);

            return [
                'ticket' => $ticket->fresh([
                    'registration.event.organization',
                    'registration.user',
                    'attendance',
                ]),
                'error' => null,
                'status' => 200,
            ];
        }, 3);
    }

    /**
     * Check a token without recording attendance.
     *
     * @return array{ticket: Ticket|null, error: string|null, status: int}
     */
    public function validateToken(User $officer, string $token, ?int $eventId = null): array
    {
        $ticket = $this->tickets->findByToken($token);

        if ($ticket === null) {
            return ['ticket' => null, 'error' => 'Tiket tidak ditemukan.', 'status' => 404];
        }

        $ticket->load(['registration.event.organization', 'registration.user', 'registration.payment']);
        $error = $this->ticketError($officer, $ticket, $eventId);

        if ($error !== null) {
            return [
                'ticket' => $error['status'] === 403 ? null : $ticket,
                ...$error,
            ];
        }

        return ['ticket' => $ticket, 'error' => null, 'status' => 200];
    }

    public function canCheckInEvent(User $officer, Event $event, bool $lockAssignment = false): bool
    {
        if (
            ! $officer->hasRole(UserRole::CHECK_IN_OFFICER)
            || $officer->hasAnyRole([UserRole::SUPER_ADMIN, UserRole::ORGANIZATION_ADMIN])
        ) {
            return false;
        }

        $assignment = OrganizationCheckInOfficer::query()
            ->where('organization_id', $event->organization_id)
            ->where('user_id', $officer->id);

        if ($lockAssignment) {
            $assignment->lockForUpdate();
        }

        $activeAssignment = $assignment->with('application')->first();

        return $event->eventOfficers()->where('user_id', $officer->id)->exists()
            && $activeAssignment?->application?->status === CheckInOfficerApplicationStatus::APPROVED;
    }

    public function isEventOpen(Event $event): bool
    {
        $event->loadMissing('organization');

        return in_array($event->status, [EventStatus::PUBLISHED, EventStatus::CLOSED], true)
            && $event->organization?->status === Organization::STATUS_ACTIVE
            && $event->event_start !== null
            && $event->event_end !== null
            && $event->event_start->lessThanOrEqualTo(now('Asia/Makassar'))
            && $event->event_end->greaterThanOrEqualTo(now('Asia/Makassar'));
    }

    /**
     * @return array{error: string, status: int}|null
     */
    private function ticketError(
        User $officer,
        Ticket $ticket,
        ?int $eventId,
        bool $lockAssignment = false,
    ): ?array {
        $event = $ticket->registration->event;

        if (! $this->canCheckInEvent($officer, $event, $lockAssignment)) {
            return ['error' => 'Anda tidak ditugaskan pada event ini.', 'status' => 403];
        }

        if ($eventId !== null && $event->id !== $eventId) {
            return ['error' => 'Tiket bukan untuk event ini.', 'status' => 422];
        }

        if (! $this->isEventOpen($event)) {
            return ['error' => 'Check-in hanya tersedia selama event berlangsung.', 'status' => 409];
        }

        if ($ticket->status === TicketStatus::USED || $ticket->attendance()->exists()) {
            return ['error' => 'Tiket sudah digunakan untuk check-in.', 'status' => 409];
        }

        if ($ticket->status !== TicketStatus::ACTIVE) {
            return ['error' => 'Tiket tidak aktif.', 'status' => 409];
        }

        $registration = $ticket->registration;

        if ($registration->status !== RegistrationStatus::CONFIRMED) {
            return ['error' => 'Registrasi belum terkonfirmasi.', 'status' => 409];
        }

        if (! $event->isFree() && $registration->payment?->status !== PaymentStatus::PAID) {
            return ['error' => 'Pembayaran tiket belum terkonfirmasi.', 'status' => 409];
        }

        return null;
    }
}
