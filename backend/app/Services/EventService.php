<?php

namespace App\Services;

use App\Enums\EventStatus;
use App\Models\Event;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EventService
{
    /**
     * Create an event while serializing publication against organization status changes.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function create(Organization $organization, array $attributes): Event
    {
        return DB::transaction(function () use ($organization, $attributes) {
            $lockedOrganization = Organization::query()
                ->whereKey($organization->id)
                ->lockForUpdate()
                ->firstOrFail();
            $status = $attributes['status'] ?? EventStatus::DRAFT->value;
            $status = $status instanceof EventStatus ? $status : EventStatus::from((string) $status);

            if (
                $status === EventStatus::PUBLISHED
                && $lockedOrganization->status !== Organization::STATUS_ACTIVE
            ) {
                throw ValidationException::withMessages([
                    'status' => 'Event tidak dapat dipublikasikan karena organisasi tidak aktif.',
                ]);
            }

            return Event::create([
                ...$attributes,
                'organization_id' => $lockedOrganization->id,
                'status' => $status,
            ]);
        }, 3);
    }

    /**
     * Update event attributes while preserving the inventory invariant.
     *
     * Capacity changes are serialized against registration/payment inventory
     * mutations by locking the event row. The authoritative capacity check is
     * performed against the freshly locked counters, not the values read by
     * the form request before the transaction started.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function update(Event $event, array $attributes): Event
    {
        return DB::transaction(function () use ($event, $attributes) {
            /** @var Event $locked */
            $locked = Event::query()
                ->whereKey($event->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (array_key_exists('capacity', $attributes)) {
                $minimum = $locked->reserved_count + $locked->sold_count;

                if ((int) $attributes['capacity'] < $minimum) {
                    throw ValidationException::withMessages([
                        'capacity' => "Kapasitas tidak boleh lebih kecil dari jumlah reservasi dan tiket terjual ({$minimum}).",
                    ]);
                }
            }

            $locked->update($attributes);

            return $locked;
        }, 3);
    }

    /**
     * Change event status under the same event-row lock used by registration.
     */
    public function updateStatus(Event $event, EventStatus $target, User $actor): Event
    {
        return DB::transaction(function () use ($event, $target, $actor) {
            /** @var Event $locked */
            $locked = Event::query()
                ->whereKey($event->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== $target) {
                if (! $locked->status->canTransitionTo($target)) {
                    throw ValidationException::withMessages([
                        'status' => "Status event tidak dapat diubah dari {$locked->status->value} ke {$target->value}.",
                    ]);
                }

                if ($target === EventStatus::PUBLISHED) {
                    $organization = Organization::query()
                        ->whereKey($locked->organization_id)
                        ->lockForUpdate()
                        ->firstOrFail();

                    if ($organization->status !== Organization::STATUS_ACTIVE) {
                        throw ValidationException::withMessages([
                            'status' => 'Event tidak dapat dipublikasikan karena organisasi tidak aktif.',
                        ]);
                    }
                }

                $locked->update(['status' => $target]);

                if ($target === EventStatus::CANCELLED) {
                    app(StaffInvitationService::class)
                        ->revokeForCancelledEvent($locked, $actor);
                }
            }

            return $locked;
        }, 3);
    }
}
