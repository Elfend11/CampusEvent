<?php

namespace Tests\Feature\Event;

use App\Models\Event;
use App\Services\EventService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class EventInventoryIntegrityTest extends TestCase
{
    use RefreshDatabase;

    public function test_capacity_update_is_checked_against_fresh_locked_counters(): void
    {
        $event = Event::factory()->create([
            'capacity' => 10,
            'reserved_count' => 0,
            'sold_count' => 0,
        ]);

        // Simulate a request that read the event before another transaction
        // reserved quota. The in-memory model is deliberately stale.
        $staleEvent = Event::findOrFail($event->id);

        DB::table('events')->where('id', $event->id)->update([
            'reserved_count' => 4,
            'sold_count' => 3,
        ]);

        $this->assertSame(0, $staleEvent->reserved_count);

        try {
            app(EventService::class)->update($staleEvent, ['capacity' => 6]);
            $this->fail('Capacity update should have been rejected.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('capacity', $exception->errors());
        }

        $event->refresh();
        $this->assertSame(10, $event->capacity);
        $this->assertSame(7, $event->reserved_count + $event->sold_count);
    }

    public function test_capacity_can_be_reduced_to_the_exact_inventory_total(): void
    {
        $event = Event::factory()->create([
            'capacity' => 10,
            'reserved_count' => 4,
            'sold_count' => 3,
        ]);

        $updated = app(EventService::class)->update($event, ['capacity' => 7]);

        $this->assertSame(7, $updated->capacity);
        $this->assertSame(7, $updated->reserved_count + $updated->sold_count);
    }

    public function test_database_rejects_inventory_overflow_outside_the_application(): void
    {
        $event = Event::factory()->create([
            'capacity' => 5,
            'reserved_count' => 0,
            'sold_count' => 0,
        ]);

        $this->expectException(QueryException::class);

        DB::table('events')->where('id', $event->id)->update(['sold_count' => 6]);
    }

    public function test_database_rejects_zero_capacity(): void
    {
        $event = Event::factory()->create([
            'capacity' => 5,
            'reserved_count' => 0,
            'sold_count' => 0,
        ]);

        $this->expectException(QueryException::class);

        DB::table('events')->where('id', $event->id)->update(['capacity' => 0]);
    }

    public function test_database_rejects_negative_inventory_counters(): void
    {
        $event = Event::factory()->create([
            'capacity' => 5,
            'reserved_count' => 0,
            'sold_count' => 0,
        ]);

        $this->expectException(QueryException::class);

        DB::table('events')->where('id', $event->id)->update(['reserved_count' => -1]);
    }
}
