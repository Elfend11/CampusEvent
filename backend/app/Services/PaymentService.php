<?php

namespace App\Services;

use App\Enums\PaymentStatus;
use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\Payment;
use App\Models\Registration;
use App\Models\Ticket;
use Illuminate\Support\Facades\DB;

class PaymentService
{
    public function __construct(private readonly TicketService $tickets) {}

    /**
     * Create the single payment record for a paid registration when missing.
     */
    public function ensureExists(Registration $registration, Event $event): Payment
    {
        return Payment::firstOrCreate(
            ['registration_id' => $registration->id],
            [
                'amount' => $event->ticket_price,
                'status' => PaymentStatus::PENDING,
                'paid_at' => null,
            ],
        );
    }

    /**
     * Reset the existing payment record for a new reservation cycle.
     */
    public function resetToPending(Registration $registration, Event $event): Payment
    {
        return Payment::updateOrCreate(
            ['registration_id' => $registration->id],
            [
                'amount' => $event->ticket_price,
                'status' => PaymentStatus::PENDING,
                'paid_at' => null,
            ],
        );
    }

    /**
     * Simulate a payment attempt.
     *
     * A failed simulation keeps the reservation active so the same payment
     * record can be retried. Expired or inactive reservations never issue
     * a ticket.
     *
     * @return array{
     *     payment: Payment,
     *     registration: Registration,
     *     ticket_token: string|null,
     *     error: string|null,
     *     status: int
     * }
     */
    public function simulate(Payment $payment, bool $successful = true): array
    {
        return DB::transaction(function () use ($payment, $successful) {
            // Global lock order: events -> registrations -> payments. The
            // immutable foreign keys are read before locking so every critical
            // flow (registration, payment, expiration, cancellation) acquires
            // the event inventory lock first.
            $registrationId = $payment->registration_id;
            $eventId = Registration::query()
                ->whereKey($registrationId)
                ->value('event_id');

            /** @var Event $event */
            $event = Event::query()
                ->whereKey($eventId ?? 0)
                ->lockForUpdate()
                ->firstOrFail();

            /** @var Registration $registration */
            $registration = Registration::query()
                ->whereKey($registrationId)
                ->lockForUpdate()
                ->firstOrFail();

            /** @var Payment $lockedPayment */
            $lockedPayment = Payment::query()
                ->whereKey($payment->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedPayment->status === PaymentStatus::PAID) {
                // Locking read: a previous transaction may have committed the
                // ticket after this transaction's REPEATABLE READ snapshot was
                // established, so a plain exists() check could miss it.
                $ticket = $registration->ticket()->lockForUpdate()->first();

                if ($ticket === null) {
                    return $this->result(
                        $lockedPayment,
                        $registration,
                        $event,
                        null,
                        'Pembayaran sudah lunas tetapi tiket tidak ditemukan.',
                        409,
                    );
                }

                return $this->result($lockedPayment, $registration, $event, $ticket);
            }

            if ($registration->status !== RegistrationStatus::PENDING) {
                return $this->result(
                    $lockedPayment,
                    $registration,
                    $event,
                    null,
                    'Reservasi tidak aktif dan tidak dapat dibayar.',
                    409,
                );
            }

            if ($registration->expires_at === null || $registration->expires_at->isPast()) {
                $registration->update(['status' => RegistrationStatus::EXPIRED]);
                $this->releaseReservedQuota($event);
                $lockedPayment->update(['status' => PaymentStatus::FAILED]);

                return $this->result(
                    $lockedPayment,
                    $registration,
                    $event,
                    null,
                    'Reservasi sudah kedaluwarsa.',
                    409,
                );
            }

            if (! $successful) {
                $lockedPayment->update([
                    'status' => PaymentStatus::FAILED,
                    'paid_at' => null,
                ]);

                return $this->result($lockedPayment, $registration, $event);
            }

            if ($lockedPayment->status === PaymentStatus::FAILED) {
                $lockedPayment->update(['status' => PaymentStatus::PENDING]);
            }

            $lockedPayment->update([
                'amount' => $event->ticket_price,
                'status' => PaymentStatus::PAID,
                'paid_at' => now(),
            ]);

            $registration->update([
                'status' => RegistrationStatus::CONFIRMED,
                'expires_at' => null,
            ]);

            $this->releaseReservedQuota($event);
            $event->increment('sold_count');

            [$ticket, $ticketToken] = $this->tickets->issue($registration);

            return $this->result($lockedPayment, $registration, $event, $ticket, null, 200, $ticketToken);
        }, 3);
    }

    /**
     * @return array{
     *     payment: Payment,
     *     registration: Registration,
     *     ticket_token: string|null,
     *     error: string|null,
     *     status: int
     * }
     */
    private function result(
        Payment $payment,
        Registration $registration,
        Event $event,
        ?Ticket $ticket = null,
        ?string $error = null,
        int $status = 200,
        ?string $ticketToken = null,
    ): array {
        $event->loadMissing('organization');

        // Build the response from the rows locked/updated by this transaction
        // instead of calling fresh(), which would use a possibly stale
        // REPEATABLE READ snapshot for concurrent idempotent requests.
        //
        // Payment and registration are serialized in both directions, so use a
        // shallow copy for the nested payment->registration branch to avoid an
        // infinite resource recursion.
        $registrationForPayment = clone $registration;
        $registrationForPayment->setRelation('event', $event);
        $registrationForPayment->setRelation('ticket', $ticket);
        $registrationForPayment->unsetRelation('payment');

        $paymentForResource = clone $payment;
        $paymentForResource->setRelation('registration', $registrationForPayment);

        $registration->setRelation('event', $event);
        $registration->setRelation('payment', $payment);
        $registration->setRelation('ticket', $ticket);

        return [
            'payment' => $paymentForResource,
            'registration' => $registration,
            'ticket_token' => $ticketToken,
            'error' => $error,
            'status' => $status,
        ];
    }

    private function releaseReservedQuota(Event $event): void
    {
        if ($event->reserved_count > 0) {
            $event->decrement('reserved_count');
        }
    }
}
