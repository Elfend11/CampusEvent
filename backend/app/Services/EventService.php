<?php

namespace App\Services;

use App\Enums\EventStatus;
use App\Models\Event;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EventService
{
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
    public function updateStatus(Event $event, EventStatus $target): Event
    {
        return DB::transaction(function () use ($event, $target) {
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

                $locked->update(['status' => $target]);
            }

            return $locked;
        }, 3);
    }
}
