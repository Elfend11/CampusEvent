<?php

namespace Tests\Feature\Organization;

use App\Models\Organization;
use App\Models\OrganizationStatusHistory;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrganizationStatusHistoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_status_history_rows_cannot_be_updated(): void
    {
        $history = $this->history();

        $this->expectException(QueryException::class);

        $history->update(['reason' => 'Riwayat diubah.']);
    }

    public function test_status_history_rows_cannot_be_deleted(): void
    {
        $history = $this->history();

        $this->expectException(QueryException::class);

        $history->delete();
    }

    private function history(): OrganizationStatusHistory
    {
        $organization = Organization::factory()->create();
        $actor = User::factory()->create();

        return OrganizationStatusHistory::create([
            'organization_id' => $organization->id,
            'actor_id' => $actor->id,
            'old_status' => Organization::STATUS_ACTIVE,
            'new_status' => Organization::STATUS_INACTIVE,
            'reason' => 'Perubahan status untuk pengujian.',
            'changed_at' => now(),
        ]);
    }
}
