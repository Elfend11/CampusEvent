<?php

namespace Tests\Feature\Database;

use App\Models\Event;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class EventInventoryAuditTest extends TestCase
{
    use RefreshDatabase;

    public function test_inventory_audit_records_cannot_be_updated(): void
    {
        $audit = $this->createAuditRecord();

        $this->expectException(QueryException::class);

        DB::table('event_inventory_audits')
            ->where('operation_id', $audit['operation_id'])
            ->update(['reason' => 'Changed']);
    }

    public function test_inventory_audit_records_cannot_be_deleted(): void
    {
        $audit = $this->createAuditRecord();

        $this->expectException(QueryException::class);

        DB::table('event_inventory_audits')
            ->where('operation_id', $audit['operation_id'])
            ->delete();
    }

    /**
     * @return array<string, mixed>
     */
    private function createAuditRecord(): array
    {
        $event = Event::factory()->create();
        $audit = [
            'event_id' => $event->id,
            'operation_id' => (string) str()->uuid(),
            'previous_reserved_count' => 0,
            'previous_sold_count' => 1,
            'new_reserved_count' => 0,
            'new_sold_count' => 0,
            'active_pending_count' => 0,
            'active_confirmed_count' => 0,
            'reason' => 'Reconcile event inventory counters.',
            'operator' => 'test-operator',
            'backup_reference' => 'test-backup',
            'recorded_at' => now(),
        ];

        DB::table('event_inventory_audits')->insert($audit);

        return $audit;
    }
}
